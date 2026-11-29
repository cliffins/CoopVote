<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli' || getenv('COOPVOTE_ENV')!=='test') exit(1);
require dirname(__DIR__,2).'/includes/auth.php';
if (DB_NAME!=='coopvote_test' || !str_starts_with(DB_SETTINGS['socket'],'/tmp/coopvote-db-tests-')) throw new RuntimeException('Disposable database required.');
$pdo=db();$action=$argv[1]??'seed';$eid=(int)($argv[2]??0);
if ($action==='seed') {
    $s=$pdo->prepare("INSERT INTO users(username,email,password_hash,role_id,status,email_verified_at,officer_permissions) VALUES(?,?,?,?,'active',NOW(),?)");
    foreach (['reviewer'=>['approve_open','approve_close','approve_release'],'readonly'=>[]] as $name=>$permissions) {
        $s->execute([$name,$name.'@example.test',password_hash('EndpointTest9!',PASSWORD_BCRYPT),1,json_encode($permissions)]);
    }
    for ($i=1;$i<=6;$i++) {
        $s->execute(['member'.$i,'member'.$i.'@example.test',password_hash('EndpointTest9!',PASSWORD_BCRYPT),3,null]);$id=$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO members(user_id,member_no,full_name,date_of_birth,address,membership_status) VALUES(?,?,?,'1990-01-01','Synthetic test address','active')")->execute([$id,'FR03-'.$i,'Sample Member '.$i]);
    }
    // Repeat the additive migration to verify safe reapplication on populated fixtures.
    require_once dirname(__DIR__,2).'/includes/sql-import.php';
    sql_import($pdo,file_get_contents(dirname(__DIR__).'/migration_17_officer_responsibilities.sql'));
    echo "Fixture and repeat migration ready\n";
} elseif ($action==='expire') {
    $pdo->prepare('UPDATE elections SET start_datetime=DATE_SUB(NOW(),INTERVAL 2 HOUR),end_datetime=DATE_SUB(NOW(),INTERVAL 1 HOUR) WHERE election_id=?')->execute([$eid]);
} elseif ($action==='change-title') {
    $pdo->prepare("UPDATE elections SET title=CONCAT(title,' updated') WHERE election_id=?")->execute([$eid]);
} elseif ($action==='inspect') {
    $q=$pdo->prepare('SELECT COUNT(*) FROM ballots WHERE election_id=? AND has_voted=1');$q->execute([$eid]);$ballots=(int)$q->fetchColumn();
    $q=$pdo->prepare('SELECT COUNT(*) FROM votes WHERE election_id=?');$q->execute([$eid]);$votes=(int)$q->fetchColumn();
    $q=$pdo->prepare('SELECT action,state,executed_at IS NOT NULL AS executed FROM election_action_requests WHERE election_id=? ORDER BY request_id');$q->execute([$eid]);
    echo json_encode(['ballots'=>$ballots,'votes'=>$votes,'requests'=>$q->fetchAll(),'auditEvents'=>(int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action LIKE 'election.%reviewed' OR action LIKE 'election.%approval_requested' OR action='officer.responsibilities_updated'")->fetchColumn()]);
} else throw new RuntimeException('Unknown fixture operation');
