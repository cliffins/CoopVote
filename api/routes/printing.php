<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/ballot-printing.php';
function handle_printing(array $args): never {
    if(!bp_enabled())json_error('Ballot printing has not been enabled for this installation.',503);
    require_method('POST');
    header('Cache-Control: no-store, private');header('Referrer-Policy: no-referrer');
    $action=$args[0]??'';$isAgent=str_starts_with($action,'agent-');
    if($isAgent){
        $eid=(int)input('electionId',0);
        $authorization=$_SERVER['HTTP_AUTHORIZATION']??'';
        $secret=str_starts_with($authorization,'Bearer ')?substr($authorization,7):'';
        $cfg=bp_one(db(),'SELECT * FROM ballot_print_config WHERE election_id=?',[$eid]);
        if(!$cfg||strlen($secret)!==64||!hash_equals($cfg['agent_hash'],hash('sha256',$secret)))json_error('Invalid print-agent authentication.',401);
        if((input('simulation')===true)!==($cfg['mode']==='simulation'))json_error('Agent and election simulation modes do not match.',403);
        if($cfg['mode']==='simulation' && getenv('COOPVOTE_ENV')!=='test')json_error('Simulation cannot run on a live installation.',403);
        if(($_SERVER['HTTPS']??'')!=='on' && !(getenv('COOPVOTE_ENV')==='test'&&in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true)))json_error('The print agent requires HTTPS.',403);
        // Browser cookies are never credentials for agent endpoints.
        $result=db_transaction(static function(PDO $p)use($action,$eid):array{
            if($action==='agent-claim')return bp_claim($p,$eid);
            if(!in_array($action,['agent-permit','agent-result'],true))bp_fail('Unknown printing action.',404);
            $j=bp_job($p,(string)input('jobId',''));
            if((int)$j['election_id']!==$eid)bp_fail('Printing capability belongs to another election.',403);
            if(!bp_audit_valid($p,$j))bp_fail('Printing audit verification failed.');
            $token=(string)input('token','');$generation=(int)input('attempt',0);
            return $action==='agent-permit'?bp_permit($p,$j,$token,$generation):bp_result($p,$j,$token,$generation,(string)input('outcome',''));
        });
    }else{
        $u=require_admin();$id=(int)$u['user_id'];
        if(($_SERVER['HTTP_X_REQUESTED_WITH']??'')!=='XMLHttpRequest')json_error('Same-origin application request required.',403);
        $origin=$_SERVER['HTTP_ORIGIN']??'';$expected=rtrim((string)getenv('COOPVOTE_PUBLIC_URL'),'/');
        if($origin!==''&&$origin!==$expected)json_error('Cross-origin printing requests are not allowed.',403);
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        $result=db_transaction(static function(PDO $p)use($action,$id):array{
            admin_accounts_lock($p);
            $permission=$action==='recover'?'approve_print_replacement':'print_ballots';
            if(in_array($action,['lookup','audit'],true)){
                $officer=bp_one($p,'SELECT u.user_id,u.status,r.slug role_slug FROM users u JOIN roles r ON r.role_id=u.role_id WHERE u.user_id=?',[$id]);
                if(!bp_explicit($officer,'print_ballots')&&!bp_explicit($officer,'approve_print_replacement'))bp_fail('Printing responsibility required.',403);
            }else bp_officer($p,$id,$permission);
            if($action==='lookup')return bp_lookup($p,(string)input('code',''));
            if($action==='reconciliation'){
                $count=input('physicalCount');
                if($count!==null && (!is_int($count)||$count<0))bp_fail('Enter a nonnegative physical count.',422);
                return bp_reconciliation($p,(int)input('electionId',0),$count);
            }
            if(!in_array($action,['authorize','recover','deposit','audit'],true))bp_fail('Unknown printing action.',404);
            $j=bp_job($p,(string)input('jobId',''));
            if(!bp_audit_valid($p,$j))bp_fail('Printing audit verification failed.');
            if($action==='authorize')return bp_authorize($p,$j,$id);
            if($action==='recover')return bp_recover($p,$j,$id,['accounting'=>input('accounting'),'evidenceRef'=>input('evidenceRef'),'printerIsolated'=>input('printerIsolated'),'spoolCleared'=>input('spoolCleared')]);
            if($action==='audit'){
                $q=$p->prepare('SELECT sequence_no,generation,event,actor,event_day,detail,event_mac FROM ballot_print_audit WHERE job_id=? ORDER BY sequence_no');$q->execute([$j['job_id']]);
                return ['integrityValid'=>true,'events'=>$q->fetchAll()];
            }
            if($j['state']!=='PRINTED')bp_fail('Only a confirmed physical ballot can be marked deposited.');
            if(input('witnessed')!==true)bp_fail('Confirm that private verification and ballot-box deposition were witnessed.',422);
            $p->prepare("UPDATE ballot_print_jobs SET state='DEPOSITED' WHERE job_id=?")->execute([$j['job_id']]);$j['state']='DEPOSITED';
            bp_audit($p,$j,'DEPOSITED','officer:'.$id);return bp_safe_job($j);
        });
    }
    json_out(['ok'=>true,'data'=>$result]);
}
