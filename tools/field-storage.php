<?php
/** CLI-only authenticated backup, readiness and verified field migration. */
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/includes/helpers.php';
require dirname(__DIR__).'/api/routes/voter.php';
require dirname(__DIR__).'/includes/field-migration.php';
require dirname(__DIR__).'/includes/privacy-migration.php';
require dirname(__DIR__).'/includes/database-backup.php';
$args=getopt('',['mode:','output:','database:','verified:']);
try {
    $mode=$args['mode']??'status';
    if($mode==='keygen') {
        $f=backup_private_output($args['output']??'');
        try{backup_write_all($f,json_encode(['version'=>1,'active'=>'k1','keys'=>['k1'=>bin2hex(random_bytes(32))],'index_key'=>bin2hex(random_bytes(32))],JSON_THROW_ON_ERROR).PHP_EOL);fflush($f);if(function_exists('fsync'))fsync($f);}finally{fclose($f);}
        echo "Private field keyring created. Keep a separate recovery copy.\n";exit;
    }
    $raw=field_raw_connection();
    if($mode==='status') {
        $integrity=[];
        foreach(db()->query('SELECT election_id FROM elections ORDER BY election_id')->fetchAll(PDO::FETCH_COLUMN) as $eid){
            $r=integrity_verify((int)$eid);$integrity[]=['status'=>$r['status'],'checked_votes'=>$r['checkedVotes']??null];
            if($r['status']!=='passed')throw new RuntimeException('Vote integrity verification failed.');
        }
        $schema=[];
        foreach($raw->query("SHOW FULL TABLES WHERE Table_type='BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN) as $table){
            $create=$raw->query('SHOW CREATE TABLE `'.str_replace('`','``',$table).'`')->fetch(PDO::FETCH_NUM);$schema[$table]=hash('sha256',$create[1]);
        }
        ksort($schema);
        $state=['field_encryption_enabled'=>field_enabled(),'raw_fingerprint'=>privacy_database_fingerprint($raw),'schema_sha256'=>$schema,'integrity'=>$integrity,
                'active_elections'=>(int)$raw->query("SELECT COUNT(*) FROM elections WHERE status='published' AND start_datetime<=NOW() AND end_datetime>NOW()")->fetchColumn()];
        if(field_enabled()){$state['scan']=field_storage_scan($raw);if(array_sum($state['scan'])!==0)throw new RuntimeException('Protected storage scan failed.');}
        echo json_encode($state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),PHP_EOL;exit;
    }
    if($mode==='backup') {
        $before=privacy_database_fingerprint($raw);$stream=database_backup_file();$out=backup_private_output($args['output']??'');
        try{stream_copy_to_stream($stream,$out);fflush($out);if(function_exists('fsync'))fsync($out);}finally{fclose($stream);fclose($out);}
        $check=fopen($args['output'],'rb');try{$plain=backup_decrypt_file($check,backup_key());fclose($plain);}finally{fclose($check);}
        if($before!==privacy_database_fingerprint($raw))throw new RuntimeException('Data changed during backup; take a new maintenance backup.');
        echo json_encode(['backup_sha256'=>hash_file('sha256',$args['output']),'raw_fingerprint'=>$before,'authenticated'=>true],JSON_PRETTY_PRINT),PHP_EOL;exit;
    }
    if($mode!=='migrate'||($args['database']??'')!==DB_NAME)throw new RuntimeException('Specify migrate and the exact database name.');
    $fixture=DB_SETTINGS['environment']==='test'&&DB_NAME==='coopvote_test'&&str_starts_with(DB_SETTINGS['socket'],'/tmp/coopvote-db-tests-');
    if(!$fixture) {
        if(!is_file(dirname(BASE_PATH).'/private/maintenance.flag'))throw new RuntimeException('Persistent web maintenance is required.');
        $real=realpath($args['verified']??'');$web=realpath(BASE_PATH);
        if(!$real||str_starts_with($real,$web.DIRECTORY_SEPARATOR)||(fileperms($real)&0077)!==0)throw new RuntimeException('Private verified recovery report required.');
        $v=json_decode(file_get_contents($real),true,512,JSON_THROW_ON_ERROR);
        if(($v['recovery_passed']??false)!==true||($v['rollback_passed']??false)!==true
            ||($v['original']['raw_fingerprint']??null)!==privacy_database_fingerprint($raw)
            ||($v['field_key_sha256']??'')!==hash_file('sha256',(string)deployment_value('COOPVOTE_FIELD_KEY_FILE','field_key_file','')))
            throw new RuntimeException('Fresh restored-backup evidence and matching key are required.');
    }
    if(field_enabled())throw new RuntimeException('Migrate before enabling the encrypted application.');
    field_keyring();privacy_verify_integrity($raw);$before=field_semantic_fingerprint($raw,false);
    $signatures=$raw->query('SELECT * FROM vote_integrity ORDER BY vote_id')->fetchAll();
    field_schema_prepare($raw);$result=field_convert($raw);field_schema_enforce($raw);
    if($before!==field_semantic_fingerprint($raw))throw new RuntimeException('Logical records changed. Keep maintenance enabled and restore the verified backup.');
    if($signatures!==$raw->query('SELECT * FROM vote_integrity ORDER BY vote_id')->fetchAll())throw new RuntimeException('Original signatures changed. Keep maintenance enabled.');
    $result['original_vote_signatures_unchanged']=true;$result['scan']=field_storage_scan($raw);
    if(array_sum($result['scan'])!==0)throw new RuntimeException('Storage scan failed. Keep maintenance enabled.');
    echo json_encode($result,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'Field storage maintenance failed: '.$e->getMessage().PHP_EOL);exit(1);}
