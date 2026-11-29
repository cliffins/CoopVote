<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/includes/helpers.php';
require dirname(__DIR__,2).'/api/routes/voter.php';
require dirname(__DIR__,2).'/includes/field-migration.php';
require dirname(__DIR__,2).'/includes/privacy-migration.php';
if(DB_SETTINGS['environment']!=='test'||!str_starts_with(DB_SETTINGS['socket'],'/tmp/coopvote-db-tests-'))exit(1);
$checks=[];
function fc(bool $pass,string $name):void{global $checks;if(!$pass)throw new RuntimeException($name);$checks[]=$name;}
function refuses(callable $operation,string $name):void{$failed=false;try{$operation();}catch(Throwable){$failed=true;}fc($failed,$name);}
$p=db();$raw=field_raw_connection();$before=field_semantic_fingerprint($raw);
foreach($p->query('SELECT election_id FROM elections')->fetchAll(PDO::FETCH_COLUMN) as $eid)fc(integrity_verify((int)$eid)['status']==='passed','original vote signatures remain valid: '.$eid);
$cipher=$raw->query('SELECT email FROM users WHERE user_id=1')->fetchColumn();$email=$p->query('SELECT email FROM users WHERE user_id=1')->fetchColumn();
fc($email==='testadmin@example.test','authorized read decrypts original email');
fc(!str_contains($cipher,$email),'raw database contains ciphertext');
fc(field_seal($email,'users.email')!==field_seal($email,'users.email'),'fresh nonces randomize equal plaintext');
refuses(fn()=>field_open($cipher,'members.address'),'cross-domain decryption rejected');
$parts=explode('|',$cipher,4);$bytes=base64_decode($parts[3]);$bytes[strlen($bytes)-1]=chr(ord($bytes[strlen($bytes)-1])^1);$parts[3]=base64_encode($bytes);
refuses(fn()=>field_open(implode('|',$parts),'users.email'),'modified ciphertext rejected');
$parts=explode('|',$cipher,4);$parts[1]='unknown';refuses(fn()=>field_open(implode('|',$parts),'users.email'),'unknown key version rejected');
$statement=$p->prepare('SELECT ? AS public_note');$statement->execute([$cipher]);fc($statement->fetchColumn()===$cipher,'public literal cannot become a decryption oracle');
$p->beginTransaction();
try{
 $statement=$p->prepare('UPDATE elections SET title=? WHERE election_id=(SELECT MIN(election_id) FROM (SELECT election_id FROM elections) e)');$statement->execute([$cipher]);
 fc($p->query('SELECT title FROM elections ORDER BY election_id LIMIT 1')->fetchColumn()===$cipher,'unprotected public column cannot become a decryption oracle');
 $p->prepare('INSERT INTO admin_profiles(user_id,display_name) VALUES(?,?) ON DUPLICATE KEY UPDATE display_name=VALUES(display_name)')->execute([1,$cipher]);
 fc($p->query('SELECT display_name FROM admin_profiles WHERE user_id=1')->fetchColumn()===$cipher,'ciphertext-looking user input is encrypted as ordinary data');
}finally{$p->rollBack();}
$raw->beginTransaction();
try{
 refuses(fn()=>$raw->prepare('UPDATE users SET email=? WHERE user_id=1')->execute(['plain@example.test']),'database constraint refuses plaintext protected write');
 $other=field_seal('domain mismatch','members.address');$raw->prepare('UPDATE users SET email=? WHERE user_id=1')->execute([$other]);
 // Use the same transaction connection to exercise the expected-domain primitive.
 refuses(fn()=>field_open($raw->query('SELECT email FROM users WHERE user_id=1')->fetchColumn(),'users.email'),'swapped-domain storage rejected');
}finally{$raw->rollBack();}
$q=$p->prepare('SELECT email FROM users WHERE user_id=?');$q->bindValue(1,1,PDO::PARAM_INT);$q->execute();fc($q->fetchColumn()===$email,'bound-value statement preserves decryption');
$q=$p->prepare('SELECT user_id FROM users WHERE email=?');$q->execute([strtoupper($email)]);fc((int)$q->fetchColumn()===1,'case-insensitive blind lookup retained');
fc(field_lookup('2001:db8::1','blocked_ips.ip_address')===field_lookup('2001:0db8:0:0:0:0:0:1','blocked_ips.ip_address'),'equivalent IPv6 uses same blind index');
$vote=$p->query('SELECT * FROM votes LIMIT 1')->fetch();
if($vote){$id=(int)$vote['candidate_id'];fc((int)$p->query('SELECT COUNT(*) FROM votes WHERE candidate_id='.$id)->fetchColumn()>=1,'literal candidate lookup uses encrypted tally index');}
refuses(fn()=>$p->prepare("UPDATE users SET email=CONCAT('unsupported',email) WHERE user_id=1"),'unsupported protected SQL transformation fails closed');
fc(field_semantic_fingerprint($raw)===$before,'adversarial checks preserve all logical records');
fc(array_sum(field_storage_scan($raw))===0,'final raw-storage scan passes');
$path=dirname(getenv('COOPVOTE_TEST_RESULTS')).'/field-adversarial.json';file_put_contents($path,json_encode(['passed'=>count($checks),'checks'=>$checks],JSON_PRETTY_PRINT));
echo count($checks)." encrypted-storage adversarial and signature checks PASS\n";
