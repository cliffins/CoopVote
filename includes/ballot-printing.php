<?php
/** Encrypted ballot queue; browser interfaces expose printing status only. */
declare(strict_types=1);
require_once __DIR__.'/vote-integrity.php';
require_once __DIR__.'/governance.php';
require_once __DIR__.'/officer-responsibilities.php';
function bp_enabled(): bool { return filter_var(deployment_value('COOPVOTE_BALLOT_PRINTING','ballot_printing',false),FILTER_VALIDATE_BOOLEAN); }
function bp_fail(string $message, int $status=409): never { throw new GovernanceError($message,$status); }
function bp_one(PDO $p,string $sql,array $args=[]): array {
    $q=$p->prepare($sql);$q->execute($args);return $q->fetch(PDO::FETCH_ASSOC)?:[];
}
function bp_explicit(array $u,string $permission): bool {
    return officer_can($u,$permission);
}
function bp_officer(PDO $p,int $id,string $permission): void {
    $u=bp_one($p,'SELECT u.user_id,u.status,r.slug role_slug FROM users u JOIN roles r ON u.role_id=r.role_id WHERE u.user_id=?',[$id]);
    if(!bp_explicit($u,$permission))bp_fail('Explicit election-officer authorization is required.',403);
}
/** Caller holds election row lock. Activation is separate and prohibited after voting starts. */
function bp_enqueue(PDO $p,int $eid,array $paper,string $receipt): bool {
    if(!bp_enabled())return false;
    $cfg=bp_one($p,'SELECT public_key FROM ballot_print_config WHERE election_id=?',[$eid]);
    if(!$cfg)return false;
    $json=json_encode($paper,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
    if(strlen($json)>16000)bp_fail('The ballot exceeds the configured printing capacity.',422);
    // Constant ciphertext size avoids exposing how many choices or long names it contains.
    $sealed=sodium_crypto_box_seal(str_pad($json,16384," "),hex2bin($cfg['public_key']));
    $id=bin2hex(random_bytes(16));$codeHash=bp_receipt_hash($receipt);
    $mac=integrity_mac('print-payload-v1',[$id,$eid,$codeHash,base64_encode($sealed)]);
    $stateMac=integrity_mac('print-state-v1',[$id,'QUEUED',1,0,'',$mac]);
    $p->prepare('INSERT INTO ballot_print_jobs(job_id,election_id,code_hash,sealed_payload,payload_mac,state_mac) VALUES(?,?,?,?,?,?)')
      ->execute([$id,$eid,$codeHash,$sealed,$mac,$stateMac]);
    // No plaintext receipt, identity, vote IDs or submission timestamp.
    // The trusted server can still correlate account-linked receipts; document this limitation.
    return true;
}
function bp_job(PDO $p,string $id): array {
    if(!preg_match('/^[a-f0-9]{32}$/D',$id))bp_fail('Printing job was not found.',404);
    $j=bp_one($p,'SELECT * FROM ballot_print_jobs WHERE job_id=? FOR UPDATE',[$id]);
    if(!$j)bp_fail('Printing job was not found.',404);return $j;
}
function bp_state_mac(array $j): string { return integrity_mac('print-state-v1',[$j['job_id'],$j['state'],(int)$j['generation'],(int)$j['audit_seq'],$j['audit_head'],$j['payload_mac']]); }
function bp_seal_state(PDO $p,array &$j): void {
    $j['state_mac']=bp_state_mac($j);
    $p->prepare('UPDATE ballot_print_jobs SET state_mac=? WHERE job_id=?')->execute([$j['state_mac'],$j['job_id']]);
}
function bp_audit(PDO $p,array &$j,string $event,string $actor,string $detail=''): void {
    $seq=(int)$j['audit_seq']+1;$day=gmdate('Y-m-d');
    $data=[$j['job_id'],$seq,(int)$j['generation'],$event,$actor,$day,$detail,$j['audit_head']];
    $mac=integrity_mac('ballot-print-audit-v1',$data);
    $p->prepare('INSERT INTO ballot_print_audit VALUES(?,?,?,?,?,?,?,?,?)')->execute([...$data,$mac]);
    $p->prepare('UPDATE ballot_print_jobs SET audit_seq=?,audit_head=? WHERE job_id=?')->execute([$seq,$mac,$j['job_id']]);
    $j['audit_seq']=$seq;$j['audit_head']=$mac;bp_seal_state($p,$j);
}
function bp_audit_valid(PDO $p,array $j): bool {
    if(!hash_equals($j['state_mac'],bp_state_mac($j)))return false;
    if(!hash_equals($j['payload_mac'],integrity_mac('print-payload-v1',[$j['job_id'],(int)$j['election_id'],$j['code_hash'],base64_encode($j['sealed_payload'])])))return false;
    $q=$p->prepare('SELECT * FROM ballot_print_audit WHERE job_id=? ORDER BY sequence_no');$q->execute([$j['job_id']]);
    $head='';$seq=0;
    foreach($q as $r){
        if((int)$r['sequence_no']!==++$seq || $r['previous_mac']!==$head)return false;
        $data=[$r['job_id'],$seq,(int)$r['generation'],$r['event'],$r['actor'],$r['event_day'],$r['detail'],$head];
        $head=integrity_mac('ballot-print-audit-v1',$data);
        if(!hash_equals($head,$r['event_mac']))return false;
    }
    return $seq===(int)$j['audit_seq']&&hash_equals($head,$j['audit_head']);
}
function bp_safe_job(array $j): array {
    return ['jobId'=>$j['job_id'],'electionId'=>(int)$j['election_id'],'status'=>$j['state'],'attempt'=>(int)$j['generation']];
}
function bp_receipt_hash(string $code):string {
 $code=strtoupper(trim($code));
 if(!preg_match('/^CV-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{8}$/D',$code))bp_fail('No eligible printing job was found for this receipt.',404);
 return integrity_mac('printing-receipt-lookup-v2',[$code]);
}
function bp_lookup(PDO $p,string $code):array {
 $j=bp_one($p,'SELECT job_id,election_id,state,generation FROM ballot_print_jobs WHERE code_hash=?',[bp_receipt_hash($code)]);
 if(!$j)bp_fail('No eligible printing job was found for this receipt.',404);
 $verified=bp_job($p,$j['job_id']);if(!bp_audit_valid($p,$verified))bp_fail('Printing audit verification failed.');return bp_safe_job($verified);
}
function bp_authorize(PDO $p,array &$j,int $officer): array {
    if($j['state']!=='QUEUED')bp_fail('This ballot already has a printing attempt. Do not retry.');
    $p->prepare("INSERT INTO ballot_print_attempts(job_id,generation,state) VALUES(?,?,'AUTHORIZED')")->execute([$j['job_id'],$j['generation']]);
    $p->prepare("UPDATE ballot_print_jobs SET state='AUTHORIZED' WHERE job_id=?")->execute([$j['job_id']]);$j['state']='AUTHORIZED';
    bp_audit($p,$j,'AUTHORIZED','officer:'.$officer);return bp_safe_job($j);
}
function bp_claim(PDO $p,int $eid): array {
    // Random job IDs, not submission order. Polling returns no payload until permit is spent.
    $j=bp_one($p,"SELECT * FROM ballot_print_jobs WHERE election_id=? AND state='AUTHORIZED' ORDER BY job_id LIMIT 1 FOR UPDATE",[$eid]);
    if(!$j)return ['job'=>null];
    if(!bp_audit_valid($p,$j))bp_fail('Printing audit verification failed.');
    $token=bin2hex(random_bytes(32));
    $p->prepare("UPDATE ballot_print_attempts SET state='CLAIMED',token_hash=?,expires_at=? WHERE job_id=? AND generation=?")
      ->execute([hash('sha256',$token),time()+120,$j['job_id'],$j['generation']]);
    $p->prepare("UPDATE ballot_print_jobs SET state='CLAIMED' WHERE job_id=?")->execute([$j['job_id']]);$j['state']='CLAIMED';
    bp_audit($p,$j,'CLAIMED','agent');return ['job'=>bp_safe_job($j),'token'=>$token];
}
function bp_attempt(PDO $p,array $j,string $token,int $generation): array {
    $a=bp_one($p,'SELECT * FROM ballot_print_attempts WHERE job_id=? AND generation=? FOR UPDATE',[$j['job_id'],$generation]);
    if($generation!==(int)$j['generation'] || !$a || !is_string($a['token_hash']) || !hash_equals($a['token_hash'],hash('sha256',$token)))bp_fail('Invalid or retired printing capability.',403);
    return $a;
}
function bp_permit(PDO $p,array &$j,string $token,int $generation): array {
    $a=bp_attempt($p,$j,$token,$generation);
    if($j['state']!=='CLAIMED'||$a['state']!=='CLAIMED')bp_fail('Printing capability has already been spent. Inspect the printer; do not retry.');
    // Persist UNCERTAIN before sending data; a lost HTTP response is not safe to replay.
    $p->prepare("UPDATE ballot_print_jobs SET state='OUTCOME_UNCERTAIN' WHERE job_id=?")->execute([$j['job_id']]);
    $p->prepare("UPDATE ballot_print_attempts SET state='OUTCOME_UNCERTAIN' WHERE job_id=? AND generation=?")->execute([$j['job_id'],$generation]);$j['state']='OUTCOME_UNCERTAIN';
    $expired=(int)$a['expires_at']<time();
    if(!$expired)$p->prepare('UPDATE ballot_print_attempts SET payload_released=1 WHERE job_id=? AND generation=?')->execute([$j['job_id'],$generation]);
    bp_audit($p,$j,$expired?'CAPABILITY_EXPIRED':'DISPATCH_SPENT','agent');
    if($expired)return ['ok'=>false,'status'=>'OUTCOME_UNCERTAIN']; // commit, never release ciphertext
    return ['ok'=>true,'sealedPayload'=>base64_encode($j['sealed_payload'])];
}
function bp_result(PDO $p,array &$j,string $token,int $generation,string $outcome): array {
    $a=bp_attempt($p,$j,$token,$generation);
    if($outcome==='physical_complete' && !(int)$a['payload_released'])bp_fail('This attempt did not receive a ballot payload.');
    if(!in_array($outcome,['physical_complete','uncertain'],true))bp_fail('Unsupported printer outcome.',422);
    if($j['state']==='PRINTED'&&$outcome==='physical_complete')return bp_safe_job($j);
    if($j['state']!=='OUTCOME_UNCERTAIN')bp_fail('This attempt cannot accept a result.');
    // Only a validated device adapter may assert physical completion. Generic CUPS cannot.
    if($outcome==='physical_complete'){
        $p->prepare("UPDATE ballot_print_jobs SET state='PRINTED' WHERE job_id=?")->execute([$j['job_id']]);
        $p->prepare("UPDATE ballot_print_attempts SET state='PRINTED' WHERE job_id=? AND generation=?")->execute([$j['job_id'],$generation]);$j['state']='PRINTED';
        bp_audit($p,$j,'PHYSICAL_COMPLETE','agent');
    }
    return bp_safe_job($j);
}
function bp_recover(PDO $p,array &$j,int $officer,array $input): array {
    if(!in_array($j['state'],['CLAIMED','OUTCOME_UNCERTAIN','PRINTED'],true))bp_fail('This ballot is not eligible for replacement.');
    $kind=$input['accounting']??'';$ref=$input['evidenceRef']??'';
    if(!in_array($kind,['NO_OUTPUT_CONFIRMED','ORIGINAL_RECOVERED_VOID'],true)||!is_string($ref)||!preg_match('/^[A-Za-z0-9_-]{4,80}$/D',$ref)
      ||($input['printerIsolated']??false)!==true||($input['spoolCleared']??false)!==true)bp_fail('Document physical inspection, isolate the printer, clear its spool, and supply an evidence reference.',422);
    if($j['state']==='PRINTED'&&$kind!=='ORIGINAL_RECOVERED_VOID')bp_fail('A completed original must be recovered and voided.');
    $rows=$p->prepare('SELECT * FROM ballot_print_recovery WHERE job_id=? AND generation=?');$rows->execute([$j['job_id'],$j['generation']]);$prior=$rows->fetchAll();
    $attempt=bp_one($p,'SELECT recovery_accounting,recovery_evidence_ref FROM ballot_print_attempts WHERE job_id=? AND generation=? FOR UPDATE',[$j['job_id'],$j['generation']]);
    if($prior&&($attempt['recovery_accounting']!==$kind||$attempt['recovery_evidence_ref']!==$ref))bp_fail('Both officers must approve the same physical accounting record.');
    foreach($prior as $r){
        if((int)$r['officer_id']===$officer)bp_fail('A second distinct authorized officer must approve.');
        $approval=bp_one($p,"SELECT detail FROM ballot_print_audit WHERE job_id=? AND generation=? AND event='RECOVERY_APPROVED' AND actor=? ORDER BY sequence_no DESC LIMIT 1",[$j['job_id'],$j['generation'],'officer:'.$r['officer_id']]);
        if(($approval['detail']??'')!==$kind.':'.$ref)bp_fail('Recovery accounting does not match its signed approval record.');
        bp_officer($p,(int)$r['officer_id'],'approve_print_replacement');
    }
    if(!$prior)$p->prepare('UPDATE ballot_print_attempts SET recovery_accounting=?,recovery_evidence_ref=? WHERE job_id=? AND generation=?')->execute([$kind,$ref,$j['job_id'],$j['generation']]);
    $p->prepare('INSERT INTO ballot_print_recovery(job_id,generation,officer_id) VALUES(?,?,?)')->execute([$j['job_id'],$j['generation'],$officer]);
    bp_audit($p,$j,'RECOVERY_APPROVED','officer:'.$officer,$kind.':'.$ref);
    if(count($prior)>=1){
        $p->prepare("UPDATE ballot_print_attempts SET state='VOID',token_hash=NULL,expires_at=NULL WHERE job_id=? AND generation=?")->execute([$j['job_id'],$j['generation']]);
        bp_audit($p,$j,'ORIGINAL_ACCOUNTED','officer:'.$officer,$kind.':'.$ref);
        $p->prepare("UPDATE ballot_print_jobs SET state='QUEUED',generation=generation+1 WHERE job_id=?")->execute([$j['job_id']]);
        $j['state']='QUEUED';$j['generation']=(int)$j['generation']+1;bp_seal_state($p,$j);
    }
    return bp_safe_job($j);
}
function bp_reconciliation(PDO $p,int $eid,?int $physical): array {
    // Single read snapshot is supplied by caller's transaction.
    $q=$p->prepare('SELECT COUNT(*) FROM ballots WHERE election_id=? AND has_voted=1');$q->execute([$eid]);$electronic=(int)$q->fetchColumn();
    $q=$p->prepare('SELECT state,COUNT(*) n FROM ballot_print_jobs WHERE election_id=? GROUP BY state');$q->execute([$eid]);$states=[];foreach($q as $r)$states[$r['state']]=(int)$r['n'];
    $q=$p->prepare("SELECT COUNT(*) FROM ballot_print_attempts a JOIN ballot_print_jobs j ON j.job_id=a.job_id WHERE j.election_id=? AND a.state='VOID'");$q->execute([$eid]);$void=(int)$q->fetchColumn();
    $jobs=array_sum($states);$deposited=$states['DEPOSITED']??0;
    $integrity=true;$q=$p->prepare('SELECT * FROM ballot_print_jobs WHERE election_id=?');$q->execute([$eid]);
    foreach($q->fetchAll() as $j)if(!bp_audit_valid($p,$j)){$integrity=false;break;}
    return ['electionId'=>$eid,'electronicVotes'=>$electronic,'jobs'=>$jobs,'states'=>$states,'accountedVoidAttempts'=>$void,
      'observedPhysicalBallots'=>$physical,'missingJobs'=>$electronic-$jobs,'unresolved'=>$jobs-$deposited,
      'integrityValid'=>$integrity,'countsMatch'=>$integrity&&$physical!==null&&$physical===$deposited&&$deposited===$jobs&&$jobs===$electronic,
      'certified'=>false,'policy'=>'Committee approval and signed custody/reconciliation records required; this report cannot certify an election.'];
}

/** Owner-only receipt view: caller supplies a receipt already selected for the signed-in voter.
 * No caller-supplied receipt, queue identifier, identity or selection is returned.
 * Call within a read transaction so job state and audit share one consistent snapshot.
 */
function bp_receipt_status(PDO $p,int $electionId,?string $receipt):array {
    $unavailable=['status'=>'NOT_AVAILABLE','label'=>'Not available','message'=>'No printable ballot was recorded for this vote. Contact an authorized election officer.'];
    if(!$receipt)return $unavailable;
    try{$hash=bp_receipt_hash($receipt);}catch(GovernanceError $e){return $unavailable;}
    $j=bp_one($p,'SELECT * FROM ballot_print_jobs WHERE election_id=? AND code_hash=?',[$electionId,$hash]);
    if(!$j)return $unavailable;
    if(!bp_audit_valid($p,$j))return ['status'=>'REVIEW_REQUIRED','label'=>'Officer review required','message'=>'Printing status could not be verified. Contact an authorized election officer.'];
    if(!bp_enabled()&&!in_array($j['state'],['PRINTED','DEPOSITED'],true))return ['status'=>'DISABLED','label'=>'Printing paused','message'=>'Contact an authorized election officer. Your electronic vote remains recorded.'];
    $labels=[
        'QUEUED'=>['Not yet printed','Present this existing receipt code to the authorized administrator.'],
        'AUTHORIZED'=>['Waiting for the printer','Printing has been authorized. Please wait at the supervised printing station.'],
        'CLAIMED'=>['Printing in progress','Please wait for the authorized administrator to confirm the printer outcome.'],
        'OUTCOME_UNCERTAIN'=>['Printer inspection required','Do not request another normal print. An authorized officer must inspect the printer.'],
        'PRINTED'=>['Printed','Privately verify the printed selections, then deposit the ballot into the physical ballot box.'],
        'DEPOSITED'=>['Deposited','Ballot-box deposition has been recorded. Normal printing is disabled.'],
    ];
    if(!isset($labels[$j['state']]))return ['status'=>'REVIEW_REQUIRED','label'=>'Officer review required','message'=>'Contact an authorized election officer.'];
    [$label,$message]=$labels[$j['state']];return ['status'=>$j['state'],'label'=>$label,'message'=>$message];
}
