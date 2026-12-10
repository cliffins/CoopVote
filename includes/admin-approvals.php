<?php
/** Snapshot-based election review: distinct active admins approve before opening. */
/** Snapshot-based election review: distinct active admins approve before opening. */
declare(strict_types=1);
require_once __DIR__ . '/governance.php';
require_once __DIR__ . '/precincts.php';
function governance_lock(PDO $pdo): void { admin_accounts_lock($pdo); }
function governance_admin_count(PDO $pdo): int
{
    return (int)$pdo->query("SELECT COUNT(*) FROM users u JOIN roles r ON r.role_id=u.role_id WHERE r.slug='admin' AND u.status='active'")->fetchColumn();
}
function governance_election(PDO $pdo, int $eid): array
{
    $s=$pdo->prepare('SELECT * FROM elections WHERE election_id=? FOR UPDATE');$s->execute([$eid]);
    return $s->fetch() ?: governance_fail('Election not found.',404);
}
function governance_fingerprint(PDO $pdo, int $eid, ?string $end=null): string
{
    $s=$pdo->prepare('SELECT title,description,start_datetime,end_datetime,status FROM elections WHERE election_id=?');$s->execute([$eid]);$e=$s->fetch();
    $s=$pdo->prepare('SELECT position_id,position_name,max_vote FROM positions WHERE election_id=? ORDER BY position_id');$s->execute([$eid]);$p=$s->fetchAll();
    $s=$pdo->prepare('SELECT candidate_id,member_id,position_id,platform,bio,is_active FROM candidates WHERE election_id=? ORDER BY candidate_id');$s->execute([$eid]);
    return hash('sha256',json_encode([$e,$p,$s->fetchAll(),$end],JSON_THROW_ON_ERROR));
}
function governance_request(PDO $pdo, int $eid): ?array
{
    $s=$pdo->prepare("SELECT * FROM election_approval_requests WHERE election_id=? AND state='pending' ORDER BY request_id DESC LIMIT 1");$s->execute([$eid]);$r=$s->fetch();
    if (!$r) return null;
    $s=$pdo->prepare("SELECT d.admin_id,d.decision,d.note,d.decided_at,COALESCE(p.display_name,u.username) AS name,u.user_id FROM election_admin_decisions d JOIN users u ON u.user_id=d.admin_id JOIN roles role ON role.role_id=u.role_id LEFT JOIN admin_profiles p ON p.user_id=u.user_id WHERE d.request_id=? AND role.slug='admin' AND u.status='active'");
    $s->execute([$r['request_id']]);$r['decisions']=array_values(array_filter($s->fetchAll(),static fn($d)=>in_array('approve_open',officer_permissions($d),true)));
    foreach ($r['decisions'] as &$decision) unset($decision['user_id']); unset($decision);
    $r['approvals']=count(array_filter($r['decisions'],static fn($d)=>$d['decision']==='approve'));
    $r['rejections']=count(array_filter($r['decisions'],static fn($d)=>$d['decision']==='reject'));
    $r['stale']=($r['proposed_end'] !== null && strtotime($r['proposed_end']) <= time()) || !hash_equals($r['fingerprint'],governance_fingerprint($pdo,$eid,$r['proposed_end']));return $r;
}
/** Every ballot position needs an active candidate. Write callers hold the election row lock. */
function election_candidate_coverage_error(PDO $pdo, int $eid): ?string
{
    if ($error=precinct_open_error($pdo,$eid)) return $error;
    $q = $pdo->prepare('SELECT p.position_name,
        EXISTS (SELECT 1 FROM candidates c WHERE c.election_id=p.election_id
            AND c.position_id=p.position_id AND c.is_active=1) AS has_candidate
        FROM positions p WHERE p.election_id=? ORDER BY p.sort_order,p.position_id');
    $q->execute([$eid]);
    $positions = $q->fetchAll(PDO::FETCH_ASSOC);
    if (!$positions) return 'Add at least one position and an active candidate for each position before starting this election.';
    $missing = array_column(array_filter($positions, static fn($p) => !(bool)$p['has_candidate']), 'position_name');
    return $missing ? 'Every position must have at least one active candidate. Add or activate candidates for: ' . implode(', ', $missing) . '.' : null;
}

function governance_open_error(PDO $pdo, int $eid, ?string $end=null): ?string
{
    if ($error=precinct_open_error($pdo,$eid)) return $error;
    $r=governance_request($pdo,$eid);
    if (!$r) return 'Submit this election for admin approval in Election Approvals first.';
    if ($r['stale']) return 'The election changed or its reopening deadline passed. Submit it for approval again.';
    if ($r['proposed_end']!==$end) return 'Use the reopening deadline approved by the admins.';
    if ($r['rejections']) return 'An admin rejected this request. Resolve the review and submit a new request.';
    if ($r['approvals']<(int)$r['required_approvals']) return 'This election needs '.$r['required_approvals'].' admin approvals; '.$r['approvals'].' received.';
    return null;
}
function governance_consume(PDO $pdo,int $eid): void
{
    $pdo->prepare("UPDATE election_approval_requests SET state='opened' WHERE election_id=? AND state='pending'")->execute([$eid]);
}

/** Validate calendar dates in Philippine time, independent of the caller's timezone. */
function election_end_date_error(string $start, string $end, ?int $now = null): ?string
{
    $zone = new DateTimeZone('Asia/Manila');
    try {
        $s = new DateTimeImmutable($start, $zone);
        $e = new DateTimeImmutable($end, $zone);
    } catch (Exception $error) {
        return 'Choose valid start and end dates.';
    }
    if ($e->setTimezone($zone)->format('Y-m-d') <= $s->setTimezone($zone)->format('Y-m-d'))
        return 'Choose an end date at least one calendar day after the start date (Philippine time).';
    if ($e->getTimestamp() <= ($now ?? time()))
        return 'Choose a future end date and time (Philippine time).';
    return null;
}
