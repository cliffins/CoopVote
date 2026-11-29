<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/sql-import.php';
if(($argv[1]??'')!=='apply')exit("Usage: php printing/migrate.php apply\nTake a database backup first. Additive DDL is not transactionally reversible.\n");
sql_import(db(),file_get_contents(__DIR__.'/../database/migration_18_ballot_printing.sql'));
echo "Additive printing tables are installed. No election was enabled or existing vote changed.\n";
