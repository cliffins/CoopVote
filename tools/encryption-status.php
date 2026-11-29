<?php
/** Read-only, sanitized deployment evidence. No keys, credentials, records or paths in output. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/config/database.php';
require dirname(__DIR__).'/includes/backup-crypto.php';
require dirname(__DIR__).'/includes/field-migration.php';
try {
    $pdo=db();
    $result=['checked_at'=>(new DateTimeImmutable('now',new DateTimeZone('Asia/Manila')))->format(DateTimeInterface::ATOM),
        'transport'=>DB_SETTINGS['socket']!==''?'local_unix_socket':'tcp',
        'database_encryption_enforced'=>DB_SETTINGS['encryption_required'],
        'sodium_available'=>function_exists('sodium_crypto_secretstream_xchacha20poly1305_init_push')];
    $result['application_field_encryption_enabled']=field_enabled();
    if(field_enabled()) {
        field_verify_ready($pdo);
        $result['protected_table_count']=count(FIELD_PROTECTED);
        $result['protected_field_count']=array_sum(array_map('count',FIELD_PROTECTED));
        $result['protected_storage_scan']=field_storage_scan(field_raw_connection());
    }
    try { $key=backup_key(); sodium_memzero($key); $result['private_backup_key_ready']=true; }
    catch(Throwable) { $result['private_backup_key_ready']=false; }
    foreach(['innodb_encrypt_tables','innodb_encrypt_log','encrypt_tmp_files','encrypt_binlog'] as $name) {
        $row=$pdo->query('SHOW GLOBAL VARIABLES LIKE '.$pdo->quote($name))->fetch(PDO::FETCH_NUM);
        $result[$name]=$row[1]??'unavailable';
    }
    $result['base_tables']=(int)$pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'")->fetchColumn();
    $result['explicitly_encrypted_tables']=(int)$pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE' AND REPLACE(UPPER(CREATE_OPTIONS),'`','') LIKE '%ENCRYPTED=YES%'")->fetchColumn();
    $result['key_management_plugins']=$pdo->query("SELECT PLUGIN_NAME,PLUGIN_STATUS FROM information_schema.PLUGINS WHERE PLUGIN_TYPE='ENCRYPTION'")->fetchAll(PDO::FETCH_ASSOC);
    $result['global_administration_privileges']=false;
    foreach($pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN) as $grant) {
        if(preg_match('/GRANT (?!USAGE)(.+) ON \*\.\* /',$grant)) $result['global_administration_privileges']=true;
    }
    echo json_encode($result,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
} catch(Throwable) { fwrite(STDERR,"Encryption inventory failed. Ask the hosting administrator to review database connectivity and metadata access.\n");exit(1); }
