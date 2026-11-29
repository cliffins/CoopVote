<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/config/database.php';
require dirname(__DIR__,2).'/includes/field-migration.php';
if(PHP_SAPI!=='cli'||DB_SETTINGS['environment']!=='test'||DB_NAME!=='coopvote_test'||!str_starts_with(DB_SETTINGS['socket'],'/tmp/coopvote-db-tests-'))throw new RuntimeException('Disposable test database required.');
$p=field_raw_connection();
field_schema_prepare($p);$report=field_convert($p);field_schema_enforce($p);$report['scan']=field_storage_scan($p);
echo json_encode($report,JSON_PRETTY_PRINT),PHP_EOL;
