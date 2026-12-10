<?php
/** Owner-authorized browser copy. Separate from the one-time officer print queue. */
declare(strict_types=1);
require_once __DIR__.'/field-crypto.php';
function voter_copy_domain(int $uid,int $eid,string $receipt): string {
    return 'voter-ballot-copy-v1:'.hash('sha256',json_encode([$uid,$eid,$receipt],JSON_THROW_ON_ERROR));
}
function voter_copy_seal(int $uid,int $eid,string $receipt,array $choices): string {
    $json=json_encode(['choices'=>$choices],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
    if(strlen($json)>16000)throw new RuntimeException('Ballot copy exceeds supported capacity.');
    return field_seal(str_pad($json,16384,' '),voter_copy_domain($uid,$eid,$receipt));
}
/** Never resolve by receipt alone or accept a caller-supplied owner. */
function voter_copy_read(PDO $pdo,int $uid,int $ballotId): ?array {
    $q=$pdo->prepare('SELECT election_id,receipt_code,voter_copy FROM ballots WHERE ballot_id=? AND user_id=? AND has_voted=1');
    $q->execute([$ballotId,$uid]);$row=$q->fetch();
    if(!$row)return null;
    if(empty($row['voter_copy']))return ['unavailable'=>true];
    $payload=json_decode(field_open($row['voter_copy'],voter_copy_domain($uid,(int)$row['election_id'],$row['receipt_code'])),true,512,JSON_THROW_ON_ERROR);
    if(!is_array($payload)||array_keys($payload)!==['choices']||!is_array($payload['choices'])||!array_is_list($payload['choices']))throw new RuntimeException('Invalid stored ballot copy.');
    foreach($payload['choices'] as $choice)if(!is_array($choice)||array_keys($choice)!==['position','choice']||!is_string($choice['position'])||!is_string($choice['choice']))throw new RuntimeException('Invalid stored ballot copy.');
    return ['receiptCode'=>$row['receipt_code'],'choices'=>$payload['choices']];
}
