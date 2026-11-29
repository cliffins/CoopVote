<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
// Optional application root is for the operator's pre-deployment check; CLI only.
$app=getenv('CV_MIGRATION_APP_ROOT')?:dirname(__DIR__,2);
require $app.'/config/database.php';
require __DIR__.'/../../includes/officer-responsibilities.php';
$mode=$argv[1]??'check';if(!in_array($mode,['check','apply','rollback'],true))throw new RuntimeException('Use check, apply or rollback.');
if($mode!=='check'&&getenv('COOPVOTE_ENV')!=='test'&&(!is_file(dirname(BASE_PATH).'/private/maintenance.flag')||getenv('COOPVOTE_MAINTENANCE_CONFIRMED')!=='YES'))throw new RuntimeException('Persistent maintenance and explicit deployment authorization are required.');
$c=DB_SETTINGS;$dsn=$c['socket']!==''?'mysql:unix_socket='.$c['socket'].';dbname='.$c['name'].';charset=utf8mb4':'mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$c['name'].';charset=utf8mb4';
$p=new PDO($dsn,$c['user'],$c['password'],database_pdo_options($c));database_verify_connection($p,$c);if(field_enabled())field_verify_ready($p);
if((int)$p->query("SELECT GET_LOCK('cv-normalize-20261128',0)")->fetchColumn()!==1)throw new RuntimeException('Another migration is active.');
const REV_TABLES=['users','officer_responsibilities','candidates','candidate_photo_chunks','ballot_print_attempts','ballot_print_recovery'];
function rev_snapshot(PDO $p):array {$s=[];foreach(REV_TABLES as $t){$rows=$p->query("SELECT * FROM `$t`")->fetchAll();usort($rows,static fn($a,$b)=>strcmp(serialize($a),serialize($b)));$s[$t]=['ddl'=>$p->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1],'rows'=>$rows];}return $s;}
function rev_digest(array $s):string{return hash('sha256',serialize($s));}
function rev_private(string $path,bool $exists):void {$dir=realpath(dirname($path));$web=realpath(BASE_PATH);if(!$dir||!str_starts_with($path,'/')||$dir===$web||str_starts_with($dir,$web.'/')||is_link($path)||($exists&&(!is_file($path)||(fileperms($path)&0077)!==0)))throw new RuntimeException('Use a private absolute path outside the web root; existing files must be mode 0600.');}
function rev_save(string $path,array $data,string $key,bool $first=false):void {
 if($first&&file_exists($path))throw new RuntimeException('Archive already exists.');
 $nonce=random_bytes(24);$bytes='CVN1'.$nonce.sodium_crypto_secretbox(serialize($data),$nonce,$key);
 $temp=$path.'.'.bin2hex(random_bytes(6)).'.tmp';$f=fopen($temp,'x');if(!$f)throw new RuntimeException('Cannot open private archive.');chmod($temp,0600);
 try{if(fwrite($f,$bytes)!==strlen($bytes)||!fflush($f)||!fsync($f))throw new RuntimeException('Archive write incomplete.');}finally{fclose($f);}
 if(!rename($temp,$path))throw new RuntimeException('Cannot commit archive.');
}
$path=$argv[2]??'';$keyPath=$argv[3]??'';
if($mode!=='check'){rev_private($path,$mode==='rollback');rev_private($keyPath,true);$key=hex2bin(trim(file_get_contents($keyPath)));if($key===false||strlen($key)!==32)throw new RuntimeException('Archive key must be 64 hexadecimal characters.');}
if($mode==='rollback'){
 $bytes=file_get_contents($path);if(substr($bytes,0,4)!=='CVN1')throw new RuntimeException('Invalid archive.');
 $plain=sodium_crypto_secretbox_open(substr($bytes,28),substr($bytes,4,24),$key);if($plain===false)throw new RuntimeException('Archive authentication failed.');
 $saved=unserialize($plain,['allowed_classes'=>false]);sodium_memzero($plain);
 if(($saved['database']??'')!==DB_NAME||($saved['version']??'')!=='20261128')throw new RuntimeException('Wrong archive database or version.');
 if(!isset($saved['after'])||!hash_equals($saved['after'],rev_digest(rev_snapshot($p))))throw new RuntimeException('Rollback refused: records/schema changed or migration was interrupted. Reconcile using the encrypted before archive in isolation; do not overwrite newer records.');
 if((int)$p->query('SELECT COUNT(*) FROM ballot_print_jobs')->fetchColumn())throw new RuntimeException('Rollback refused: new printing records exist.');
 $p->exec('ALTER TABLE users ADD COLUMN officer_permissions TEXT DEFAULT NULL AFTER auth_version');
 $q=$p->prepare('UPDATE users SET officer_permissions=?,updated_at=? WHERE user_id=?');foreach($saved['before']['users']['rows'] as $r)$q->execute([$r['officer_permissions'],$r['updated_at'],$r['user_id']]);
 $p->exec('DELETE FROM officer_responsibilities');$q=$p->prepare('INSERT INTO officer_responsibilities(user_id,permission) VALUES(?,?)');foreach($saved['before']['officer_responsibilities']['rows'] as $r)$q->execute([$r['user_id'],$r['permission']]);
 $p->exec('ALTER TABLE candidate_photo_chunks ADD COLUMN mime VARCHAR(32) NOT NULL AFTER chunk_no');$q=$p->prepare('UPDATE candidate_photo_chunks SET mime=? WHERE candidate_id=? AND chunk_no=?');foreach($saved['before']['candidate_photo_chunks']['rows'] as $r)$q->execute([$r['mime'],$r['candidate_id'],$r['chunk_no']]);
 $p->exec('ALTER TABLE candidates DROP COLUMN photo_mime');
 $p->exec("ALTER TABLE ballot_print_recovery ADD COLUMN accounting ENUM('NO_OUTPUT_CONFIRMED','ORIGINAL_RECOVERED_VOID') NOT NULL AFTER officer_id, ADD COLUMN evidence_ref VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL AFTER accounting");
 $p->exec('ALTER TABLE ballot_print_attempts DROP COLUMN recovery_accounting, DROP COLUMN recovery_evidence_ref');
 echo json_encode(['status'=>'ROLLED_BACK','utc'=>gmdate('c'),'note'=>'Restore previous application release before resuming requests.'],JSON_PRETTY_PRINT)."\n";exit;
}
$has=$p->query("SHOW COLUMNS FROM users LIKE 'officer_permissions'")->fetch();if(!$has)throw new RuntimeException('Previous schema required; migration already applied or incompatible.');
foreach(['ballot_print_jobs','ballot_print_attempts','ballot_print_recovery','ballot_print_audit'] as $t)if((int)$p->query("SELECT COUNT(*) FROM `$t`")->fetchColumn())throw new RuntimeException('Existing printing history must be accounted for under the old release; receipt mapping cannot safely be guessed.');
$before=rev_snapshot($p);$assign=[];$legacy=0;$roles=$p->query("SELECT role_id FROM roles WHERE slug='admin'")->fetchAll(PDO::FETCH_COLUMN);
$read=['view_dashboard','view_monitor','view_results','view_reports'];$oldFull=array_values(array_diff(array_keys(OFFICER_RESPONSIBILITIES),array_merge($read,['print_ballots','approve_print_replacement'])));
foreach($before['users']['rows'] as $u){if(!in_array($u['role_id'],$roles))continue;
 if($u['officer_permissions']===null){$legacy++;$list=array_merge($oldFull,$read);}else{$list=json_decode($u['officer_permissions'],true);if(!is_array($list)||!array_is_list($list))throw new RuntimeException('Invalid permission list.');foreach($list as $v)if(!is_string($v)||!isset(OFFICER_RESPONSIBILITIES[$v]))throw new RuntimeException('Unknown permission needs review.');}
 // Preserve prior full-admin reading, without granting printing or broadening limited accounts.
 if(!array_diff($oldFull,$list))$list=array_merge($list,$read);
 foreach(array_unique($list) as $v)$assign[]=[(int)$u['user_id'],$v];
}
$mime=[];foreach($before['candidate_photo_chunks']['rows'] as $r){$id=$r['candidate_id'];if(isset($mime[$id])&&$mime[$id]!==$r['mime'])throw new RuntimeException('Conflicting photo MIME metadata.');$mime[$id]=$r['mime'];}
$report=['status'=>$mode==='check'?'READY':'APPLIED','utc'=>gmdate('c'),'canonicalAssignments'=>count($assign),'legacyFullAccessAdmins'=>$legacy,'archivedRelationalAssignments'=>count($before['officer_responsibilities']['rows']),'candidatePhotos'=>count($mime),'tableDrops'=>0];
if($mode==='check'){echo json_encode($report,JSON_PRETTY_PRINT)."\n";exit;}
$saved=['version'=>'20261128','database'=>DB_NAME,'before'=>$before,'createdUtc'=>gmdate('c')];rev_save($path,$saved,$key,true);
$p->exec('ALTER TABLE candidates ADD COLUMN photo_mime VARCHAR(32) DEFAULT NULL');$q=$p->prepare('UPDATE candidates SET photo_mime=? WHERE candidate_id=?');foreach($mime as $id=>$type)$q->execute([$type,$id]);
$p->beginTransaction();$p->exec('DELETE FROM officer_responsibilities');$q=$p->prepare('INSERT INTO officer_responsibilities(user_id,permission) VALUES(?,?)');foreach($assign as $r)$q->execute($r);$p->commit();
$p->exec("ALTER TABLE ballot_print_attempts ADD COLUMN recovery_accounting ENUM('NO_OUTPUT_CONFIRMED','ORIGINAL_RECOVERED_VOID') DEFAULT NULL, ADD COLUMN recovery_evidence_ref VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL");
$p->exec('ALTER TABLE ballot_print_recovery DROP COLUMN accounting, DROP COLUMN evidence_ref');
$p->exec('ALTER TABLE candidate_photo_chunks DROP COLUMN mime');$p->exec('ALTER TABLE users DROP COLUMN officer_permissions');
$saved['after']=rev_digest(rev_snapshot($p));rev_save($path,$saved,$key);
echo json_encode($report,JSON_PRETTY_PRINT)."\n";
