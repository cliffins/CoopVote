<?php
/** CLI only. Caller supplies a public key and hashed agent secret; no private key goes to web hosting. */
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/helpers.php';
require_once __DIR__.'/../includes/ballot-printing.php';
if(count($argv)!==5)exit("Usage: php printing/configure.php ELECTION_ID PUBLIC_KEY_HEX AGENT_SECRET_SHA256 simulation|hardware\n");
[$script,$eid,$public,$hash,$mode]=$argv;
if(!ctype_digit($eid)||!preg_match('/^[a-f0-9]{64}$/D',$public)||!preg_match('/^[a-f0-9]{64}$/D',$hash)||!in_array($mode,['simulation','hardware'],true))exit("Invalid configuration.\n");
if($mode==='simulation'&&getenv('COOPVOTE_ENV')!=='test')exit("Simulation is limited to the isolated test database.\n");
db_transaction(static function(PDO $p)use($eid,$public,$hash,$mode){
    $e=bp_one($p,'SELECT status,start_datetime FROM elections WHERE election_id=? FOR UPDATE',[$eid]);
    if(!$e||$e['status']!=='draft')bp_fail('Configure printing only for a draft election.');
    $q=$p->prepare('SELECT COUNT(*) FROM ballots WHERE election_id=? AND has_voted=1');$q->execute([$eid]);
    if((int)$q->fetchColumn()!==0)bp_fail('Never attach print jobs to historical accepted ballots.');
    $q=$p->prepare('SELECT COUNT(*) FROM ballot_print_jobs WHERE election_id=?');$q->execute([$eid]);
    if((int)$q->fetchColumn()!==0)bp_fail('Keys cannot be replaced while printing jobs exist.');
    $p->prepare('INSERT INTO ballot_print_config(election_id,public_key,agent_hash,mode) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE public_key=VALUES(public_key),agent_hash=VALUES(agent_hash),mode=VALUES(mode)')->execute([(int)$eid,$public,$hash,$mode]);
});
echo "Configured draft election. Printing still requires the installation feature flag and hardware acceptance.\n";
