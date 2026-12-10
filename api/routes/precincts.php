<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/precincts.php';
require_once __DIR__.'/../../includes/admin-approvals.php';
function precinct_id_input(string $name): int {
 $id=filter_var(input($name),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)governance_fail('Choose a valid '. $name .'.');return $id;
}
function handle_precincts(array $args): never {
 $action=$args[0]??'overview';$p=db();$me=officer_require_any(['manage_elections','manage_voters']);
 if($action==='overview'){
  require_method('GET');$eid=filter_var($_GET['electionId']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
  $elections=$p->query('SELECT election_id,title,status,precinct_required FROM elections ORDER BY election_id DESC')->fetchAll();
  if(!$eid)$eid=(int)($elections[0]['election_id']??0);
  $e=array_values(array_filter($elections,static fn($e)=>(int)$e['election_id']===$eid))[0]??null;
  if($eid&&!$e)governance_fail('Election not found.',404);
  $q=$p->prepare('SELECT p.precinct_id,p.name,p.location, (SELECT COUNT(*) FROM precinct_assignments a WHERE a.precinct_id=p.precinct_id) AS assigned, (SELECT COUNT(*) FROM precinct_assignments a JOIN ballots b ON b.election_id=a.election_id AND b.user_id=a.user_id AND b.has_voted=1 WHERE a.precinct_id=p.precinct_id) AS voted FROM election_precincts p WHERE p.election_id=? ORDER BY p.name');$q->execute([$eid]);$precincts=$q->fetchAll();
  $q=$p->prepare('SELECT d.device_id,d.precinct_id,d.label,d.active FROM precinct_devices d JOIN election_precincts p ON p.precinct_id=d.precinct_id WHERE p.election_id=? ORDER BY d.device_id DESC');$q->execute([$eid]);$devices=$q->fetchAll();
  $voters=[];
  if(officer_can($me,'manage_voters')){
   $q=$p->prepare("SELECT u.user_id,m.full_name,m.member_no,a.precinct_id,COALESCE(b.has_voted,0) AS has_voted FROM users u JOIN roles r ON r.role_id=u.role_id JOIN members m ON m.user_id=u.user_id LEFT JOIN precinct_assignments a ON a.user_id=u.user_id AND a.election_id=? LEFT JOIN ballots b ON b.user_id=u.user_id AND b.election_id=? WHERE r.slug='voter' AND u.status='active' AND m.membership_status='active' ORDER BY u.user_id");$q->execute([$eid,$eid]);$voters=$q->fetchAll();
  }
  $q=$p->prepare('SELECT COUNT(*) FROM ballots WHERE election_id=? AND has_voted=1');$q->execute([$eid]);$cast=(int)$q->fetchColumn();
  json_out(['elections'=>$elections,'selectedElectionId'=>$eid,'election'=>$e,'precincts'=>$precincts,'devices'=>$devices,'voters'=>$voters,'currentDevice'=>precinct_device($p),'editable'=>$e&&$e['status']==='draft'&&$cast===0,'readiness'=>$eid?precinct_readiness_error($p,$eid):'Create a draft election first.']);
 }
 require_method('POST');require_json_request();
 $permission=$action==='assign'?'manage_voters':'manage_elections';officer_require($permission);
 if(!in_array($action,['save','delete','assign','register','revoke','policy'],true))governance_fail('Unknown precinct action.',404);
 $eid=precinct_id_input('electionId');$token=null;
 $result=db_transaction(static function(PDO $p)use($eid,$action,$permission,&$token):array{
  governance_lock($p);$actor=officer_require($permission,$p);$e=governance_election($p,$eid);
  $q=$p->prepare('SELECT COUNT(*) FROM ballots WHERE election_id=? AND has_voted=1');$q->execute([$eid]);$cast=(int)$q->fetchColumn();
  if(!in_array($action,['register','revoke'],true)&&($e['status']!=='draft'||$cast))governance_fail('Precinct settings and voter assignments can only change in a draft election before any votes are recorded.',409);
  if(in_array($action,['register','revoke'],true)&&!in_array($e['status'],['draft','published'],true))governance_fail('Device management is available for draft or published elections only.',409);
  $pid=($action==='policy'||($action==='save'&&input('precinctId')===null))?0:precinct_id_input('precinctId');
  if($pid){$q=$p->prepare('SELECT precinct_id FROM election_precincts WHERE precinct_id=? AND election_id=?');$q->execute([$pid,$eid]);if(!$q->fetchColumn())governance_fail('Precinct does not belong to this election.',404);}
  // New precinct uses action save with precinctId omitted.
  if($action==='save'){
   $name=trim(input_str('name'));$location=trim(input_str('location'));if($name===''||mb_strlen($name)>80||$location===''||mb_strlen($location)>160)governance_fail('Enter a precinct name (up to 80 characters) and location (up to 160).');
   if($pid)$p->prepare('UPDATE election_precincts SET name=?,location=? WHERE precinct_id=?')->execute([$name,$location,$pid]);
   else $p->prepare('INSERT INTO election_precincts(election_id,name,location) VALUES(?,?,?)')->execute([$eid,$name,$location]);
  }elseif($action==='delete'){
   $q=$p->prepare('SELECT (SELECT COUNT(*) FROM precinct_assignments WHERE precinct_id=?)+(SELECT COUNT(*) FROM precinct_devices WHERE precinct_id=?)');$q->execute([$pid,$pid]);if((int)$q->fetchColumn())governance_fail('Only an unused precinct can be deleted. Reassign its voters first; registered-device records are retained.',409);
   $p->prepare('DELETE FROM election_precincts WHERE precinct_id=?')->execute([$pid]);
  }elseif($action==='assign'){
   $ids=input('userIds');if(!is_array($ids)||!array_is_list($ids)||!count($ids)||count($ids)>100)governance_fail('Select between 1 and 100 voters.');
   foreach($ids as $uid){if(!is_int($uid)||$uid<1)governance_fail('Choose valid voters.');$q=$p->prepare("SELECT u.user_id FROM users u JOIN roles r ON r.role_id=u.role_id JOIN members m ON m.user_id=u.user_id WHERE u.user_id=? AND u.status='active' AND r.slug='voter' AND m.membership_status='active'");$q->execute([$uid]);if(!$q->fetchColumn())governance_fail('One or more selected voters are no longer eligible.');
    $p->prepare('INSERT INTO precinct_assignments(election_id,user_id,precinct_id) VALUES(?,?,?) ON DUPLICATE KEY UPDATE precinct_id=VALUES(precinct_id)')->execute([$eid,$uid,$pid]);}
  }elseif($action==='register'){
   $label=trim(input_str('label'));if($label===''||mb_strlen($label)>80)governance_fail('Enter a device label, up to 80 characters.');
   if((DB_SETTINGS['environment']??'')!=='test'&&(empty($_SERVER['HTTPS'])||strtolower((string)$_SERVER['HTTPS'])==='off'))governance_fail('Register voting browsers over HTTPS only.',409);
   $hash=precinct_token_hash();if($hash){$old=precinct_device($p);if($old&&((int)$old['election_id']!==$eid||(int)$old['precinct_id']!==$pid))governance_fail('This browser is already registered elsewhere. Revoke that registration first.',409);$p->prepare('UPDATE precinct_devices SET active=0 WHERE token_hash=?')->execute([$hash]);}
   $token=bin2hex(random_bytes(32));$p->prepare('INSERT INTO precinct_devices(precinct_id,label,token_hash) VALUES(?,?,?)')->execute([$pid,$label,hash('sha256',$token)]);
  }elseif($action==='revoke'){
   $id=precinct_id_input('deviceId');$q=$p->prepare('UPDATE precinct_devices SET active=0 WHERE device_id=? AND precinct_id=?');$q->execute([$id,$pid]);if(!$q->rowCount())governance_fail('Active device not found.',404);
  }elseif($action==='policy'){
   $enabled=input('enabled');if(!is_bool($enabled))governance_fail('Choose a valid precinct voting setting.');
   if($enabled&&($error=precinct_readiness_error($p,$eid)))governance_fail($error,409);
   $p->prepare('UPDATE elections SET precinct_required=? WHERE election_id=?')->execute([(int)$enabled,$eid]);
  }
  if(!in_array($action,['register','revoke'],true))$p->prepare("UPDATE election_approval_requests SET state='superseded' WHERE election_id=? AND state='pending'")->execute([$eid]);
  audit((int)$actor['user_id'],'precinct.'.$action,'election',$eid,'Precinct setup updated: '.$action.'. No candidate selections included.');
  return ['ok'=>true];
 });
 if($token!==null)setcookie(precinct_cookie_name(),$token,['expires'=>time()+60*60*24*30,'path'=>'/','secure'=>(DB_SETTINGS['environment']??'')!=='test','httponly'=>true,'samesite'=>'Strict']);
 json_out($result);
}
