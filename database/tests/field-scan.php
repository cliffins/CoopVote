<?php
require dirname(__DIR__,2).'/config/database.php';
require dirname(__DIR__,2).'/includes/field-migration.php';
if(DB_SETTINGS['environment']!=='test')exit(1);
$r=field_storage_scan(field_raw_connection());echo json_encode($r),PHP_EOL;if(array_sum($r)!==0)exit(1);
