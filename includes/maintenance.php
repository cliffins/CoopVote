<?php
/** Request lock plus persistent operator flag protects a migration even after interruption. */
declare(strict_types=1);
if(PHP_SAPI!=='cli') {
    $directory=dirname(__DIR__,2).'/private';
    if(is_dir($directory)) {
        $flag=$directory.'/maintenance.flag';
        $unavailable=static function():never {
            http_response_code(503);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('Retry-After: 120');
            echo '{"ok":false,"error":"CoopVote is temporarily undergoing maintenance. Please try again shortly.","code":"MAINTENANCE"}';exit;
        };
        if(is_file($flag))$unavailable();
        $mask=umask(0077);try{$lock=@fopen($directory.'/request.lock','c');}finally{umask($mask);}
        if(!$lock||!flock($lock,LOCK_SH|LOCK_NB))$unavailable();
        if(is_file($flag))$unavailable();
        register_shutdown_function(static function()use($lock):void{flock($lock,LOCK_UN);fclose($lock);});
    }
}
