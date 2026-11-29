<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../config/database.php';
if(($argv[1]??'')!=='remove-empty-tables')exit("Disable printing and stop the agent and web writes first. Usage: php printing/rollback.php remove-empty-tables\n");
if(getenv('COOPVOTE_BALLOT_PRINTING')==='1')exit("Disable printing first.\n");
$p=db();$tables=['ballot_print_audit','ballot_print_recovery','ballot_print_attempts','ballot_print_jobs','ballot_print_config'];
foreach($tables as $t){
    $q=$p->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');$q->execute([$t]);
    if((int)$q->fetchColumn() && (int)$p->query("SELECT COUNT(*) FROM `$t`")->fetchColumn())exit("Refusing to drop nonempty printing records. Preserve and reconcile them first.\n");
}
foreach($tables as $t)$p->exec("DROP TABLE IF EXISTS `$t`");
echo "Only empty printing tables removed.\n";
