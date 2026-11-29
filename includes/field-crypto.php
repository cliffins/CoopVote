<?php
/** Application encryption for sensitive stored fields; keys never enter SQL. */
declare(strict_types=1);
require_once __DIR__.'/../config/runtime.php';

const FIELD_PROTECTED = [
 'votes'=>['candidate_id'],
 'users'=>['username','email','verify_token'],
 'members'=>['member_no','full_name','date_of_birth','contact_no','occupation','years_in_coop','address','photo_url','profile_photo','id_front_url','id_back_url'],
 'admin_profiles'=>['display_name'],
 'audit_logs'=>['description','ip_address','user_agent'],
 'login_attempts'=>['identifier','ip_address','user_agent'],
 'blocked_ips'=>['ip_address','reason'],
 'officer_email_verifications'=>['pending_email'],
 'password_reset_tokens'=>['email'],
 'election_reports'=>['snapshot','history'],
 'election_admin_decisions'=>['note'],
 'election_action_requests'=>['reason'],
 'election_action_decisions'=>['note'],
 'candidates'=>['platform','bio','photo_url','section','year_level','department','course'],
 'candidate_photo_chunks'=>['photo_data'],
 'member_profile_photo_chunks'=>['photo_data'],
 'ballots'=>['receipt_code','ip_address','user_agent'],
];
const FIELD_REKEYED_IDENTIFIERS=['password_reset_limits'=>'key_hash','security_alert_reviews'=>'alert_key'];
const FIELD_LOOKUPS = [
 'votes'=>['candidate_id'],
 'users'=>['username','email'], 'members'=>['member_no'], 'blocked_ips'=>['ip_address'],
 'login_attempts'=>['identifier','ip_address'], 'ballots'=>['receipt_code'],
];

function field_enabled(): bool
{
    return filter_var(deployment_value('COOPVOTE_FIELD_ENCRYPTION','field_encryption',false),FILTER_VALIDATE_BOOLEAN);
}
function field_keyring(): array
{
    static $ring;
    if ($ring!==null) return $ring;
    $path=deployment_value('COOPVOTE_FIELD_KEY_FILE','field_key_file','');
    $path=is_string($path)&&$path!==''?@realpath($path):false;
    $web=realpath(__DIR__.'/..');
    if (!$path || !is_readable($path) || str_starts_with($path,$web.DIRECTORY_SEPARATOR)
        || (PHP_OS_FAMILY!=='Windows' && (fileperms($path)&0077)!==0)
        || !function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_encrypt')) throw new RuntimeException('Secure storage is unavailable. Contact the administrator.');
    $data=json_decode((string)file_get_contents($path),true);
    if (!is_array($data)||($data['version']??0)!==1||!preg_match('/^[a-zA-Z0-9_-]{1,32}$/D',$data['active']??'')
        || !isset($data['keys'][$data['active']])||!preg_match('/^[a-f0-9]{64}$/D',$data['index_key']??'')) throw new RuntimeException('Secure storage key configuration is invalid.');
    foreach($data['keys'] as $id=>$hex) if(!preg_match('/^[a-zA-Z0-9_-]{1,32}$/D',(string)$id)||!is_string($hex)||!preg_match('/^[a-f0-9]{64}$/D',$hex))throw new RuntimeException('Secure storage key configuration is invalid.');
    return $ring=$data;
}
function field_seal(?string $value,string $domain): ?string
{
    if ($value===null || $value==='') return $value;
    $ring=field_keyring();$header='CVF1|'.$ring['active'].'|'.$domain.'|';
    $nonce=random_bytes(24);
    return $header.base64_encode($nonce.sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($value,$header,$nonce,hex2bin($ring['keys'][$ring['active']])));
}
function field_open(string $envelope,?string $expected=null): string
{
    $parts=explode('|',$envelope,4);
    if(count($parts)!==4||$parts[0]!=='CVF1'||($expected!==null&&$expected!==$parts[2]))throw new RuntimeException('Stored data authentication failed.');
    $ring=field_keyring();$bytes=base64_decode($parts[3],true);
    if(!isset($ring['keys'][$parts[1]])||$bytes===false||strlen($bytes)<40)throw new RuntimeException('Stored data authentication failed.');
    $plain=sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($bytes,24),implode('|',array_slice($parts,0,3)).'|',substr($bytes,0,24),hex2bin($ring['keys'][$parts[1]]));
    if($plain===false)throw new RuntimeException('Stored data authentication failed.');
    return $plain;
}
function field_lookup(?string $value,string $domain): ?string
{
    if($value===null)return null;
    // Case-insensitive exact lookup only. No plaintext substring index is stored.
    if(str_ends_with($domain,'.ip_address')) {$packed=@inet_pton($value);if($packed!==false)$value=bin2hex($packed);}
    else {$value=mb_convert_case(rtrim($value),MB_CASE_FOLD,'UTF-8');if(class_exists('Normalizer'))$value=Normalizer::normalize($value,Normalizer::FORM_C);}
    return hash_hmac('sha256',$domain."\0".$value,hex2bin(field_keyring()['index_key']));
}
/** Candidate IDs stay encrypted; keyed grouping preserves aggregate counts without exposing a mapping. */
function storage_vote_tally(PDO $pdo,?int $eid=null):array
{
    $candidate=field_enabled()?'MIN(candidate_id) AS candidate_id':'candidate_id';
    $group=field_enabled()?'candidate_id_lookup':'candidate_id';
    $q=$pdo->prepare('SELECT election_id,position_id,'.$candidate.',COUNT(*) AS n FROM votes'.($eid===null?'':' WHERE election_id=?').' GROUP BY election_id,position_id,'.$group);
    $q->execute($eid===null?[]:[$eid]);$rows=$q->fetchAll();
    usort($rows,static fn($a,$b)=>[(int)$a['election_id'],(int)$a['position_id'],(int)$a['candidate_id']]<=>[(int)$b['election_id'],(int)$b['position_id'],(int)$b['candidate_id']]);
    return $rows;
}

function field_policy_proof():string
{
    return hash_hmac('sha256','CoopVote-field-storage-v1|'.json_encode([FIELD_PROTECTED,FIELD_LOOKUPS,FIELD_REKEYED_IDENTIFIERS,field_keyring()['active'],field_keyring()['keys']],JSON_THROW_ON_ERROR),hex2bin(field_keyring()['index_key']));
}
function field_verify_ready(PDO $pdo):void
{
    try{$row=$pdo->query('SELECT version,proof FROM field_storage_state WHERE id=1')->fetch();}
    catch(PDOException){config_failure('FIELD_STORAGE_NOT_READY','Complete the verified field-encryption migration before enabling secure storage.');}
    if(!$row||(int)$row['version']!==1||!hash_equals(field_policy_proof(),$row['proof']))config_failure('FIELD_STORAGE_NOT_READY','Secure-storage policy or key verification failed.');
}
