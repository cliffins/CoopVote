<?php
/** CLI-only additive schema preparation and transactional value conversion. */
declare(strict_types=1);
require_once __DIR__.'/field-crypto.php';
function field_raw_connection():PDO
{
    return new PDO('mysql:unix_socket='.DB_SETTINGS['socket'].';dbname='.DB_NAME.';charset=utf8mb4',DB_SETTINGS['user'],DB_SETTINGS['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
}
function field_schema_prepare(PDO $pdo):void
{
    if(PHP_SAPI!=='cli')throw new RuntimeException('Maintenance command only.');
    $pdo->exec('CREATE TABLE IF NOT EXISTS field_storage_state(id TINYINT PRIMARY KEY,version INT NOT NULL,proof CHAR(64) NOT NULL,verified_at DATETIME NOT NULL) ENGINE=InnoDB');
    $pdo->exec('CREATE INDEX IF NOT EXISTS cv_votes_election ON votes(election_id)');
    foreach(['fk_vote_candidate_context','fk_votes_candidate'] as $fk){
        $q=$pdo->prepare("SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='votes' AND CONSTRAINT_NAME=?");$q->execute([$fk]);if($q->fetchColumn())$pdo->exec("ALTER TABLE votes DROP FOREIGN KEY `$fk`");
    }
    foreach(FIELD_PROTECTED as $table=>$columns){
        $meta=$pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
        $indexes=$pdo->query("SHOW INDEX FROM `$table`")->fetchAll();$drop=[];
        foreach($indexes as $index)if(in_array($index['Column_name'],$columns,true)&&$index['Key_name']!=='PRIMARY')$drop[$index['Key_name']]=true;
        foreach(array_keys($drop) as $name)$pdo->exec("ALTER TABLE `$table` DROP INDEX `$name`");
        foreach($columns as $column){
            $null=$meta[$column]['Null']==='YES'?'NULL':'NOT NULL';
            // Empty non-sensitive defaults remain allowed; all nonempty values must be envelopes.
            $default=$meta[$column]['Default']===''?" DEFAULT ''":'';
            $type=in_array($column,['photo_data','profile_photo'],true)?'LONGBLOB':'LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin';
            $pdo->exec("ALTER TABLE `$table` MODIFY `$column` $type $null $default");
        }
        foreach(FIELD_LOOKUPS[$table]??[] as $column){
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN IF NOT EXISTS `{$column}_lookup` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL");
            $index='cv_lookup_'.$column;
            $exists=$pdo->query("SHOW INDEX FROM `$table` WHERE Key_name=".$pdo->quote($index))->fetch();
            if(!$exists){$unique=in_array($table,['users','members','blocked_ips','ballots'],true)?'UNIQUE':'';$pdo->exec("ALTER TABLE `$table` ADD $unique INDEX `$index` (`{$column}_lookup`)");}
        }
    }
}
function field_semantic_fingerprint(PDO $pdo,bool $encrypted=true):array
{
    $result=[];
    $tables=$pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);
    foreach($tables as $table){
        if($table==='field_storage_state')continue;
        $hashes=[];
        foreach($pdo->query("SELECT * FROM `$table`")->fetchAll() as $row){
            foreach(FIELD_PROTECTED[$table]??[] as $column){
                if($encrypted&&is_string($row[$column])&&str_starts_with($row[$column],'CVF1|'))$row[$column]=field_open($row[$column],$table.'.'.$column);
                if($row[$column]!==null)$row[$column]=(string)$row[$column];
            }
            foreach(FIELD_LOOKUPS[$table]??[] as $column)unset($row[$column.'_lookup']);
            if(!$encrypted&&isset(FIELD_REKEYED_IDENTIFIERS[$table])){$col=FIELD_REKEYED_IDENTIFIERS[$table];$row[$col]=field_lookup($row[$col],$table.'.'.$col);}
            ksort($row);$hashes[]=hash('sha256',serialize($row));
        }
        sort($hashes);$result[$table]=['rows'=>count($hashes),'sha256'=>hash('sha256',implode('',$hashes))];
    }
    return $result;
}
function field_convert(PDO $pdo):array
{
    if(PHP_SAPI!=='cli')throw new RuntimeException('Maintenance command only.');
    field_keyring();$already=(bool)$pdo->query('SELECT 1 FROM field_storage_state WHERE id=1')->fetchColumn();$before=field_semantic_fingerprint($pdo,$already);$counts=[];
    $pdo->beginTransaction();
    try{
        foreach(FIELD_PROTECTED as $table=>$columns){
            $pk=array_column($pdo->query("SHOW INDEX FROM `$table` WHERE Key_name='PRIMARY'")->fetchAll(),'Column_name');
            if(!$pk)throw new RuntimeException('Migration requires a primary key.');
            $count=0;
            foreach($pdo->query("SELECT * FROM `$table` FOR UPDATE")->fetchAll() as $row){
                $sets=[];$values=[];
                foreach($columns as $column){
                    $value=$row[$column];
                    if($already&&is_string($value)&&str_starts_with($value,'CVF1|'))$plain=field_open($value,$table.'.'.$column);
                    else {$plain=$value;$value=field_seal($value===null?null:(string)$value,$table.'.'.$column);}
                    $sets[]="`$column`=?";$values[]=$value;
                    if(in_array($column,FIELD_LOOKUPS[$table]??[],true)){$sets[]="`{$column}_lookup`=?";$values[]=field_lookup($plain===null?null:(string)$plain,$table.'.'.$column);}
                }
                if(array_key_exists('updated_at',$row))$sets[]='updated_at=updated_at';
                $where=[];foreach($pk as $column){$where[]="`$column`=?";$values[]=$row[$column];}
                $q=$pdo->prepare("UPDATE `$table` SET ".implode(',',$sets).' WHERE '.implode(' AND ',$where));$q->execute($values);$count++;
            }
            $counts[$table]=$count;
        }
        if(!$already)foreach(FIELD_REKEYED_IDENTIFIERS as $table=>$column){
            foreach($pdo->query("SELECT `$column` FROM `$table` FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN) as $value)
                $pdo->prepare("UPDATE `$table` SET `$column`=? WHERE `$column`=?")->execute([field_lookup($value,$table.'.'.$column),$value]);
        }
        $after=field_semantic_fingerprint($pdo);if($before!==$after)throw new RuntimeException('Migration changed logical records; conversion rolled back.');
        $pdo->prepare('INSERT INTO field_storage_state(id,version,proof,verified_at) VALUES(1,1,?,NOW()) ON DUPLICATE KEY UPDATE version=1,proof=VALUES(proof),verified_at=NOW()')->execute([field_policy_proof()]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    return ['logical_records_unchanged'=>true,'tables'=>$counts,'fingerprint'=>$after];
}
function field_storage_scan(PDO $pdo):array
{
    $result=[];$plain=0;$bad=0;
    foreach(FIELD_PROTECTED as $table=>$columns){
        foreach($pdo->query("SELECT * FROM `$table`")->fetchAll() as $row){
            foreach($columns as $column){
                $v=$row[$column];if($v===null||$v==='')continue;
                if(!str_starts_with($v,'CVF1|')){$plain++;continue;}
                try{$value=field_open($v,$table.'.'.$column);if(in_array($column,FIELD_LOOKUPS[$table]??[],true)&&!hash_equals(field_lookup($value,$table.'.'.$column),$row[$column.'_lookup']??''))$bad++;}
                catch(Throwable){$bad++;}
            }
        }
    }
    return ['plaintext_sensitive_values'=>$plain,'authentication_or_index_failures'=>$bad];
}
function field_schema_enforce(PDO $pdo):void
{
    foreach(FIELD_PROTECTED as $table=>$columns)foreach($columns as $column){
        $name='cv_encrypted_'.$column;
        $q=$pdo->prepare("SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME=? AND CONSTRAINT_NAME=?");$q->execute([$table,$name]);
        if(!$q->fetchColumn())$pdo->exec("ALTER TABLE `$table` ADD CONSTRAINT `$name` CHECK (`$column` IS NULL OR `$column`='' OR LEFT(`$column`,5)='CVF1|')");
    }
}
