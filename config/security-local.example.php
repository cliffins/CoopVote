<?php
/** Copy to security-local.php and adapt private paths to your hosting. */
return [
 'environment'=>'production',
 'db_socket'=>'/run/mysqld/mysqld.sock',
 // Native database encryption is separate from application field encryption.
 'db_encryption_required'=>false,
 'field_encryption'=>true,
 'field_key_file'=>dirname(__DIR__,2).'/private/fields.json',
 'field_session_path'=>dirname(__DIR__,2).'/private/sessions',
 'backup_key_file'=>dirname(__DIR__,2).'/private/backup.key',
 'backup_directory'=>dirname(__DIR__,2).'/private/backups',
];
