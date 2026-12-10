<?php
/** Precinct enforcement: a registered browser credential is not physical-location attestation. */
declare(strict_types=1);
require_once __DIR__.'/governance.php';
function precinct_cookie_name(): string { return (DB_SETTINGS['environment']??'')==='test' ? 'cv_precinct_test' : '__Host-cv_precinct'; }
function precinct_token_hash(): ?string {
 $token=$_COOKIE[precinct_cookie_name()]??null;
 return is_string($token)&&preg_match('/^[a-f0-9]{64}$/D',$token) ? hash('sha256',$token) : null;
}
function precinct_device(PDO $p): ?array {
 $hash=precinct_token_hash();if(!$hash)return null;
 $q=$p->prepare('SELECT d.device_id,d.precinct_id,d.label,p.election_id,p.name,p.location FROM precinct_devices d JOIN election_precincts p ON p.precinct_id=d.precinct_id WHERE d.token_hash=? AND d.active=1');$q->execute([$hash]);return $q->fetch()?:null;
}
/** Caller holds election row lock while accepting a vote; admin changes use same lock. */
function precinct_check(PDO $p,int $eid,int $uid): array {
 $q=$p->prepare('SELECT precinct_required FROM elections WHERE election_id=?');$q->execute([$eid]);
 if(!(bool)$q->fetchColumn())return ['required'=>false,'allowed'=>true];
 $q=$p->prepare('SELECT p.precinct_id,p.name,p.location FROM precinct_assignments a JOIN election_precincts p ON p.precinct_id=a.precinct_id AND p.election_id=a.election_id WHERE a.election_id=? AND a.user_id=?');$q->execute([$eid,$uid]);$assigned=$q->fetch();
 if(!$assigned)return ['required'=>true,'allowed'=>false,'message'=>'You do not have a precinct assignment for this election. Please contact an election officer.'];
 $device=precinct_device($p);$ok=$device&&(int)$device['election_id']===$eid&&(int)$device['precinct_id']===(int)$assigned['precinct_id'];
 return ['required'=>true,'allowed'=>(bool)$ok,'name'=>$assigned['name'],'location'=>$assigned['location'],'message'=>$ok?'You are using a registered browser for '.$assigned['name'].'.':'Please proceed to '.$assigned['name'].' ('.$assigned['location'].') and use its registered voting computer.'];
}
function precinct_assert(PDO $p,int $eid,int $uid): array {
 $state=precinct_check($p,$eid,$uid);if(!$state['allowed'])throw new GovernanceError($state['message'],403);return $state;
}
function precinct_readiness_error(PDO $p,int $eid): ?string {
 $q=$p->prepare("SELECT COUNT(*) FROM users u JOIN roles r ON r.role_id=u.role_id JOIN members m ON m.user_id=u.user_id LEFT JOIN precinct_assignments a ON a.user_id=u.user_id AND a.election_id=? WHERE r.slug='voter' AND u.status='active' AND m.membership_status='active' AND a.user_id IS NULL");$q->execute([$eid]);$missing=(int)$q->fetchColumn();
 if($missing)return 'Assign all eligible voters to a precinct first ('.$missing.' unassigned).';
 $q=$p->prepare('SELECT COUNT(*) FROM election_precincts p WHERE p.election_id=? AND EXISTS(SELECT 1 FROM precinct_assignments a WHERE a.precinct_id=p.precinct_id) AND NOT EXISTS(SELECT 1 FROM precinct_devices d WHERE d.precinct_id=p.precinct_id AND d.active=1)');$q->execute([$eid]);
 if((int)$q->fetchColumn())return 'Register at least one voting browser for each precinct with assigned voters.';
 $q=$p->prepare('SELECT COUNT(*) FROM precinct_assignments WHERE election_id=?');$q->execute([$eid]);return (int)$q->fetchColumn()?null:'Assign eligible voters before enabling precinct voting.';
}
function precinct_open_error(PDO $p,int $eid): ?string {
 $q=$p->prepare('SELECT precinct_required FROM elections WHERE election_id=?');$q->execute([$eid]);return $q->fetchColumn()?precinct_readiness_error($p,$eid):null;
}
