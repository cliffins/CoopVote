<?php
/** Closing and publication reviews, serialized with election transitions. */
declare(strict_types=1);
require_once __DIR__.'/admin-approvals.php';
function action_state_error(array $e,string $action): ?string
{
    if ($action==='close' && election_status($e)!=='Active') return 'Only an active election can be submitted for early closing.';
    if ($action==='release' && ($e['status']!=='published' || election_status($e)!=='Closed' || !empty($e['results_released_at']))) return 'Only a closed election with unpublished results can be submitted for publication.';
    return null;
}
function action_fingerprint(PDO $pdo,array $e,string $action): string
{
    $data=[$action,$e['election_id'],$e['title'],$e['start_datetime'],$e['end_datetime'],$e['status'],$e['results_released_at']];
    if ($action==='release') {
        $report=election_report_data($e);unset($report['generatedAt'],$report['integrity']['checkedAt']);
        $data[]=$report;
    }
    // Incoming valid ballots do not invalidate an early-close request.
    return hash('sha256',json_encode($data,JSON_THROW_ON_ERROR));
}
function action_request_view(PDO $pdo,array $r,array $e): array
{
    $q=$pdo->prepare('SELECT d.*,COALESCE(p.display_name,u.username) AS name,u.user_id,u.status,r.slug AS role_slug FROM election_action_decisions d JOIN users u ON u.user_id=d.admin_id JOIN roles r ON r.role_id=u.role_id LEFT JOIN admin_profiles p ON p.user_id=u.user_id WHERE d.request_id=? ORDER BY d.decided_at,d.admin_id');$q->execute([$r['request_id']]);
    $r['decisions']=array_map(static function($d) use($r){$d['eligible']=officer_can($d,'approve_'.$r['action']);unset($d['user_id'],$d['status'],$d['role_slug']);return $d;},$q->fetchAll());
    $r['approvals']=count(array_filter($r['decisions'],static fn($d)=>$d['eligible']&&$d['decision']==='approve'));
    $r['rejections']=count(array_filter($r['decisions'],static fn($d)=>$d['decision']==='reject'));
    $r['stale']=$r['state']==='pending' && (action_state_error($e,$r['action'])!==null || !hash_equals($r['fingerprint'],action_fingerprint($pdo,$e,$r['action'])));
    return $r;
}
function action_request(PDO $pdo,array $e,string $action): ?array
{
    $q=$pdo->prepare("SELECT a.*,COALESCE(p.display_name,u.username) AS requester FROM election_action_requests a JOIN users u ON u.user_id=a.requested_by LEFT JOIN admin_profiles p ON p.user_id=u.user_id WHERE election_id=? AND action=? AND state='pending' ORDER BY request_id DESC LIMIT 1");$q->execute([$e['election_id'],$action]);$r=$q->fetch();
    return $r?action_request_view($pdo,$r,$e):null;
}
function action_approval_error(PDO $pdo,array $e,string $action): ?string
{
    $r=action_request($pdo,$e,$action);
    if (!$r) return 'Request '.$action.' approval in Election Approvals first.';
    if ($r['stale']) return 'This approval request is outdated. Submit a new request.';
    if ($r['rejections']) return 'This request was rejected. Resolve the issue and submit it again.';
    if ($r['approvals']<(int)$r['required_approvals']) return 'The required authorized officer approvals are not complete.';
    return null;
}
function action_consume(PDO $pdo,int $eid,string $action,int $actor): void
{
    $pdo->prepare("UPDATE election_action_requests SET state='executed',executed_at=NOW(),executed_by=? WHERE election_id=? AND action=? AND state='pending'")->execute([$actor,$eid,$action]);
}
function management_action_approval(PDO $pdo,int $eid,string $action,string $operation,int $actor): never
{
    if (!in_array($action,['close','release'],true) || !in_array($operation,['submit','decide'],true)) governance_fail('Unknown approval action.',404);
    require_method('POST');require_json_request();
    db_transaction(static function(PDO $pdo) use($eid,$action,$operation,$actor): void {
        governance_lock($pdo);officer_require('approve_'.$action,$pdo);$e=governance_election($pdo,$eid);
        if ($error=action_state_error($e,$action)) governance_fail($error,409);
        if ($action==='release') {
            if (vt_votes_cast($eid)<PRIVACY_MIN_PARTICIPANTS) governance_fail('Results require at least five participants before publication review.',409);
            if (integrity_verify($eid)['status']!=='passed') governance_fail('Vote integrity must pass before publication review.',409);
        }
        $r=action_request($pdo,$e,$action);
        if ($operation==='submit') {
            $reason=input_str('reason');if ($reason==='' || mb_strlen($reason)>1000) governance_fail('Enter a reason of at most 1000 characters.');
            if ($r && !$r['stale'] && !$r['rejections']) governance_fail('A current request already exists. Review it before submitting another.',409);
            $n=(int)$pdo->query('SELECT required_approvals FROM governance_config WHERE id=1')->fetchColumn();
            if (officer_eligible_count($pdo,'approve_'.$action)<$n) governance_fail('Not enough active officers are assigned to this approval action.',409);
            $pdo->prepare("UPDATE election_action_requests SET state='superseded' WHERE election_id=? AND action=? AND state='pending'")->execute([$eid,$action]);
            $pdo->prepare('INSERT INTO election_action_requests(election_id,action,fingerprint,required_approvals,requested_by,reason) VALUES(?,?,?,?,?,?)')->execute([$eid,$action,action_fingerprint($pdo,$e,$action),$n,$actor,$reason]);
            audit($actor,'election.'.$action.'_approval_requested','election',$eid,$reason);
        } else {
            $id=filter_var(input('requestId'),FILTER_VALIDATE_INT);$decision=input_str('decision');$note=input_str('note');
            if (!$r || (int)$r['request_id']!==$id || $r['stale'] || $r['rejections']) governance_fail('This request changed or was rejected. Reload the review.',409);
            if (!in_array($decision,['approve','reject'],true) || mb_strlen($note)>1000 || ($decision==='reject'&&$note==='')) governance_fail('Choose a valid decision and provide a reason for rejection.');
            $pdo->prepare('INSERT INTO election_action_decisions(request_id,admin_id,decision,note) VALUES(?,?,?,?)')->execute([$id,$actor,$decision,$note]);
            audit($actor,'election.'.$action.'_reviewed','election',$eid,$decision.($note!==''?': '.$note:''));
        }
    });
    json_out(['ok'=>true]);
}
