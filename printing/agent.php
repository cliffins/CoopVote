<?php
/** Run locally beside the printer, never under the web server. No browser/PDF route. */
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/drivers.php';
function agent_die(string $message): never { fwrite(STDERR,$message."\n");exit(1); }
function agent_private(string $path,bool $directory=false): void {
    if(is_link($path)||($directory?!is_dir($path):!is_file($path)))agent_die('Private agent path is missing or is a symlink.');
    if(PHP_OS_FAMILY==='Windows'){
        [$code,$out]=bp_command(['powershell.exe','-NoProfile','-NonInteractive','-File',__DIR__.'/windows-access.ps1','-Path',$path]);
        if($code!==0)agent_die('Private Windows ACL validation failed.');
    }elseif((fileperms($path)&0077)!==0)agent_die('Private files require mode 0600; directories require 0700.');
}
function agent_http(array $cfg,string $action,array $data): array {
    $url=$cfg['url'];$parts=parse_url($url);
    if(!$parts || isset($parts['user']) || isset($parts['query']) || isset($parts['fragment']) || !str_ends_with($parts['path']??'','/api/index.php'))agent_die('Invalid API URL.');
    if(($parts['scheme']??'')!=='https' && !(($cfg['mode']??'')==='simulation'&&($parts['host']??'')==='127.0.0.1'))agent_die('Verified HTTPS is required.');
    $h=curl_init($url.'?r=printing/'.$action);
    curl_setopt_array($h,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
      CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>30,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
      CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$cfg['agentSecret']],
      CURLOPT_POSTFIELDS=>json_encode(['electionId'=>$cfg['electionId'],'simulation'=>$cfg['mode']==='simulation']+$data,JSON_THROW_ON_ERROR)]);
    $body=curl_exec($h);$status=curl_getinfo($h,CURLINFO_RESPONSE_CODE);curl_close($h);
    if($body===false || $status!==200)agent_die('Agent request did not complete. Inspect server state; do not retry an uncertain dispatch.');
    $r=json_decode($body,true);if(!is_array($r)||!($r['ok']??false)||!is_array($r['data']??null))agent_die('Invalid server response.');return $r['data'];
}
function agent_paper(array $p): string {
    if(array_keys($p)!==['election','electionDate','choices']||!is_array($p['choices'])||count($p['choices'])>100)agent_die('Invalid ballot payload.');
    $clean=static function($s):string {
        if(!is_string($s)||strlen($s)>500||preg_match('/[\x00-\x1f\x7f]/',$s))agent_die('Unsafe ballot text.');return $s;
    };
    $text="OFFICIAL BALLOT\n".$clean($p['election'])."\nElection date: ".$clean($p['electionDate'])."\n\n";
    foreach($p['choices'] as $c){
        if(!is_array($c)||array_keys($c)!==['position','choice'])agent_die('Invalid ballot choice.');
        $text.=$clean($c['position']).": ".$clean($c['choice'])."\n";
    }
    return $text."\nPrivately verify, then deposit in the ballot box.\n";
}
if(($argv[1]??'')==='init'){
    $path=$argv[2]??'';
    if(!preg_match('~^(?:/|[A-Za-z]:[\\\\/])~',$path)||!is_dir(dirname($path)))agent_die('Use an absolute private file path in an existing private directory.');
    agent_private(dirname($path),true);
    $f=@fopen($path,'x');if(!$f)agent_die('Refusing to overwrite agent configuration.');chmod($path,0600);
    $pair=sodium_crypto_box_keypair();$secret=bin2hex(random_bytes(32));
    fwrite($f,json_encode(['url'=>'https://example.invalid/api/index.php','electionId'=>0,'mode'=>'simulation','device'=>['name'=>'','uri'=>'','driver'=>'','approvedPhysical'=>false,'spoolAccessRestricted'=>false],'ledger'=>dirname($path).'/ledger','agentSecret'=>$secret,'keypair'=>base64_encode($pair)],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));fflush($f);fsync($f);fclose($f);
    echo json_encode(['publicKey'=>bin2hex(sodium_crypto_box_publickey($pair)),'agentSecretSha256'=>hash('sha256',$secret)],JSON_THROW_ON_ERROR)."\n";exit;
}
if(($argv[1]??'')!=='once')agent_die('Usage: php agent.php init /private/config.json OR php agent.php once /private/config.json');
$path=$argv[2]??'';agent_private($path);$cfg=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
if(!in_array($cfg['mode']??'',['simulation','cups','windows'],true))agent_die('Select simulation, cups, or windows. Driver adapters require OS and physical-printer acceptance.');
$ledger=$cfg['ledger']??'';
if(!is_string($ledger)||!preg_match('~^(?:/|[A-Za-z]:[\\\\/])~',$ledger)||is_link($ledger))agent_die('A private absolute ledger directory is required.');
if(!is_dir($ledger)&&!mkdir($ledger,0700,true))agent_die('Cannot create private ledger.');
agent_private($ledger,true);
$lock=fopen($ledger.'/agent.lock','c');chmod($ledger.'/agent.lock',0600);
if(!flock($lock,LOCK_EX|LOCK_NB))agent_die('Another agent process is active.');
if($cfg['mode']!=='simulation')bp_driver_validate($cfg);
$r=agent_http($cfg,'agent-claim',[]);if(($r['job']??null)===null){echo "No authorized job.\n";exit;}
$j=$r['job'];
if(!preg_match('/^[a-f0-9]{32}$/D',$j['jobId']??'')||!is_int($j['attempt']??null))agent_die('Invalid printing job.');
$marker=$ledger.'/'.$j['jobId'].'-'.$j['attempt'].'.spent';
$f=@fopen($marker,'x');if(!$f)agent_die('This attempt already has a local spent marker. No automatic retry.');chmod($marker,0600);
// Persist before fetching payload or touching the printer. Never delete this marker to retry.
fwrite($f,"OUTCOME_UNCERTAIN\n");fflush($f);if(!fsync($f))agent_die('Durable local recording failed.');fclose($f);
$data=['jobId'=>$j['jobId'],'attempt'=>$j['attempt'],'token'=>$r['token']];
$permit=agent_http($cfg,'agent-permit',$data);
if(!($permit['ok']??false))agent_die('Capability expired; physical inspection and recovery are required.');
$key=base64_decode($cfg['keypair']??'',true);$sealed=base64_decode($permit['sealedPayload']??'',true);
if($key===false||strlen($key)!==SODIUM_CRYPTO_BOX_KEYPAIRBYTES||$sealed===false||strlen($sealed)!==16384+SODIUM_CRYPTO_BOX_SEALBYTES)agent_die('Invalid encrypted payload or key.');
$plain=sodium_crypto_box_seal_open($sealed,$key);if($plain===false)agent_die('Payload decryption failed; do not retry.');
$paper=agent_paper(json_decode(rtrim($plain),true,512,JSON_THROW_ON_ERROR));sodium_memzero($plain);sodium_memzero($key);
$outcome='uncertain';
if($cfg['mode']==='simulation'){
    // No physical claim: server election configuration MUST also be simulation.
    $outcome='physical_complete';
}else{
    $outcome=bp_driver_submit($cfg,$paper);
}
sodium_memzero($paper);
agent_http($cfg,'agent-result',$data+['outcome'=>$outcome,'simulation'=>$cfg['mode']==='simulation']);
echo $cfg['mode']==='simulation'?"SIMULATION ONLY: one synthetic job completed; no paper printed.\n":"OUTCOME_UNCERTAIN: the generic OS driver cannot prove physical completion. Isolate and inspect; never automatically retry.\n";
