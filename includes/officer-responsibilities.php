<?php
/** Administrator responsibilities. Normalized assignments are authoritative; missing assignments deny access. */
declare(strict_types=1);
const OFFICER_RESPONSIBILITIES = [
    'view_dashboard' => 'View dashboard and aggregate activity',
    'view_monitor' => 'Monitor voter participation',
    'view_results' => 'View election results',
    'view_reports' => 'Generate and export election reports',
    'manage_officers' => 'Manage officers and approval requirements',
    'manage_voters' => 'Manage voter records',
    'manage_candidates' => 'Manage candidate records',
    'manage_elections' => 'Manage election setup and positions',
    'approve_open' => 'Request, approve and execute opening or reopening',
    'approve_close' => 'Request, approve and execute early closing',
    'approve_release' => 'Request, approve and publish results',
    'manage_security' => 'Manage security and database backups',
    'print_ballots' => 'Authorize anonymous ballot printing and reconcile paper ballots',
    'approve_print_replacement' => 'Approve inspected replacement ballots with another officer',
    'manage_settings' => 'Manage cooperative settings',
];
function officer_permissions(array $user): array
{
    if (($user['role_slug'] ?? 'admin') !== 'admin') return [];
    $id=(int)($user['user_id']??$user['id']??0);
    if($id<1)return [];
    $q=db()->prepare('SELECT permission FROM officer_responsibilities WHERE user_id=? ORDER BY permission');$q->execute([$id]);
    return array_values(array_intersect(array_keys(OFFICER_RESPONSIBILITIES),$q->fetchAll(PDO::FETCH_COLUMN)));
}
function officer_can(array $user, string $permission): bool
{
    return ($user['status'] ?? '') === 'active' && ($user['role_slug'] ?? '') === 'admin'
        && in_array($permission, officer_permissions($user), true);
}
function officer_require(string $permission, ?PDO $pdo = null): array
{
    $u = require_admin();
    // Re-read under the governance lock for decisions, assignment changes and execution.
    if ($pdo) {
        $q=$pdo->prepare('SELECT u.*, r.slug AS role_slug FROM users u JOIN roles r ON r.role_id=u.role_id WHERE u.user_id=?');
        $q->execute([$u['user_id']]); $u=$q->fetch() ?: [];
    }
    if (!officer_can($u, $permission)) throw new GovernanceError('Your assigned responsibilities do not allow this action.',403);
    return $u;
}
function officer_permission_input(): ?array
{
    $items=input('responsibilities');
    if ($items===null) return null;
    if (!is_array($items) || !array_is_list($items)) governance_fail('Choose valid officer responsibilities.');
    foreach ($items as $item) if (!is_string($item) || !isset(OFFICER_RESPONSIBILITIES[$item])) governance_fail('Choose valid officer responsibilities.');
    return array_values(array_unique($items));
}
function officer_eligible_count(PDO $pdo,string $permission): int
{
    $rows=$pdo->query("SELECT u.*,r.slug AS role_slug FROM users u JOIN roles r ON r.role_id=u.role_id WHERE r.slug='admin' AND u.status='active'")->fetchAll();
    return count(array_filter($rows,static fn($u)=>officer_can($u,$permission)));
}
function officer_assert_capacity(PDO $pdo): void
{
    if (!officer_eligible_count($pdo,'manage_officers')) governance_fail('Keep at least one active officer who can manage officers.',409);
    $threshold=(int)$pdo->query('SELECT required_approvals FROM governance_config WHERE id=1')->fetchColumn();
    $opening=max($threshold,(int)$pdo->query("SELECT COALESCE(MAX(required_approvals),0) FROM election_approval_requests WHERE state='pending'")->fetchColumn());
    foreach (['open','close','release'] as $action) {
        $required=$action==='open'?$opening:$threshold;
        $q=$pdo->prepare("SELECT COALESCE(MAX(required_approvals),0) FROM election_action_requests WHERE action=? AND state='pending'");$q->execute([$action]);
        $required=max($required,(int)$q->fetchColumn());
        if (officer_eligible_count($pdo,'approve_'.$action)<$required) governance_fail('Keep enough authorized officers for the configured and pending '.$action.' approvals.',409);
    }
}
function officer_store_permissions(PDO $pdo,int $id,array $permissions,int $actor): void
{
    $before=officer_permissions(['user_id'=>$id]);sort($before);sort($permissions);
    officer_replace_permissions($pdo,$id,$permissions);
    officer_assert_capacity($pdo);
    if ($before!==$permissions) {
        // Historical decisions remain, but cannot revive when a permission is restored.
        $pdo->exec("UPDATE election_approval_requests SET state='superseded' WHERE state='pending'");
        $pdo->exec("UPDATE election_action_requests SET state='superseded' WHERE state='pending'");
        audit($actor,'officer.responsibilities_updated','user',$id,'Assigned responsibilities: '.(implode(', ',$permissions) ?: 'Read-only administrator'));
    }
}

/** Caller holds the governance lock and transaction. */
function officer_replace_permissions(PDO $pdo,int $id,array $permissions):void {
 foreach($permissions as $permission)if(!is_string($permission)||!isset(OFFICER_RESPONSIBILITIES[$permission]))governance_fail('Invalid responsibility.',422);
 $pdo->prepare('DELETE FROM officer_responsibilities WHERE user_id=?')->execute([$id]);
 $q=$pdo->prepare('INSERT INTO officer_responsibilities(user_id,permission) VALUES(?,?)');
 foreach(array_unique($permissions) as $permission)$q->execute([$id,$permission]);
}
require_once __DIR__.'/admin-access.php';
