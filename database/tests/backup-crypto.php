<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/includes/backup-crypto.php';
$checks=0;
function check(bool $pass,string $name):void {global $checks;if(!$pass)throw new RuntimeException($name);$checks++;}
function enc(string $p,string $key):string {$i=tmpfile();$o=tmpfile();try{backup_write_all($i,$p);rewind($i);backup_encrypt_stream($i,$o,$key);rewind($o);return stream_get_contents($o);}finally{fclose($i);fclose($o);}}
function dec(string $c,string $key):string {$i=tmpfile();backup_write_all($i,$c);rewind($i);try{$o=backup_decrypt_file($i,$key);try{return stream_get_contents($o);}finally{fclose($o);}}finally{fclose($i);}}
$key=random_bytes(32);
foreach(['',"José 日本語\0\xff",str_repeat('x',65536),random_bytes(150000)] as $plain) { $c=enc($plain,$key);check(dec($c,$key)===$plain,'round-trip');check(enc($plain,$key)!==$c,'fresh randomized encryption'); }
$c=enc(str_repeat('sensitive fixture',10000),$key);
$changed=$c;$changed[60]=chr(ord($changed[60])^1);
$firstLen=unpack('N',substr($c,34,4))[1]+4;
$secondLen=unpack('N',substr($c,34+$firstLen,4))[1]+4;
$header=substr($c,0,34);$first=substr($c,34,$firstLen);$second=substr($c,34+$firstLen,$secondLen);$rest=substr($c,34+$firstLen+$secondLen);
foreach([
 'wrong key'=>[$c,random_bytes(32)],'tampering'=>[$changed,$key],'truncation'=>[substr($c,0,-1),$key],
 'missing final'=>[substr($c,0,-21),$key],'trailing bytes'=>[$c.'x',$key],'wrong format'=>['SQL plaintext',$key],
 'oversized frame'=>[$header.pack('N',99999999),$key], 'reorder'=>[$header.$second.$first.$rest,$key],
 'duplicate'=>[$header.$first.$first.$second.$rest,$key],'missing frame'=>[$header.$second.$rest,$key]
] as $name=>[$bad,$k]) { $rejected=false;try{dec($bad,$k);}catch(RuntimeException){$rejected=true;}check($rejected,$name); }
echo "Authenticated backup cryptography: $checks checks PASS\n";
