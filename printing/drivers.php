<?php
/** Driver adapters do not accept a filename, user identity, receipt, copy count or print preview. */
declare(strict_types=1);
function bp_device_allowed(string $name,string $uri): bool {
    if(preg_match('/pdf|xps|onenote|fax|file|document.writer|virtual/i',$name))return false;
    // A physical endpoint must be independently inventoried and approved by the operator.
    // URI allowlist blocks file://, cups-pdf:, mail, shell and ordinary unencrypted network output.
    if(!preg_match('~^(usb|ipps)://~i',$uri))return false;
    $parts=parse_url($uri);return $parts!==false && !isset($parts['user']) && !isset($parts['pass']) && !preg_match('/[\x00-\x20\x7f]/',$uri);
}
function bp_command(array $command,?string $input=null): array {
    $p=proc_open($command,[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
    if(!is_resource($p))throw new RuntimeException('Printer driver command could not be started.');
    if($input!==null)fwrite($pipes[0],$input);fclose($pipes[0]);
    $out=stream_get_contents($pipes[1]);fclose($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[2]);
    return [proc_close($p),$out];
}
function bp_driver_validate(array $cfg): void {
    $device=$cfg['device']??[];
    if(($device['approvedPhysical']??false)!==true||($device['spoolAccessRestricted']??false)!==true)throw new RuntimeException('An authorized operator must approve a physical device and restrict spool retrieval/restart access first.');
    if(!bp_device_allowed($device['name']??'',$device['uri']??''))throw new RuntimeException('Only an approved physical USB or encrypted IPPS endpoint is permitted. Virtual/file printers are prohibited.');
    if(($cfg['mode']??'')==='cups'){
        if(PHP_OS_FAMILY!=='Linux'||!is_executable('/usr/bin/lp')||!is_executable('/usr/bin/lpstat')||!preg_match('/^[A-Za-z0-9_-]{1,80}$/D',$device['name']))throw new RuntimeException('A Linux CUPS driver and fixed queue are required.');
        [$status,$out]=bp_command(['/usr/bin/lpstat','-v',$device['name']]);
        $uri=trim(substr($out,strpos($out,':')+1));
        if($status!==0||$uri!==$device['uri'])throw new RuntimeException('The OS queue no longer matches its approved physical endpoint.');
    }elseif(($cfg['mode']??'')==='windows'){
        if(PHP_OS_FAMILY!=='Windows')throw new RuntimeException('The Windows spooler adapter requires Windows.');
        [$status,$out]=bp_command(['powershell.exe','-NoProfile','-NonInteractive','-File',__DIR__.'/windows-driver.ps1','-Action','Inspect','-PrinterName',$device['name']]);
        $actual=json_decode($out,true);
        if($status!==0||!is_array($actual)||($actual['uri']??'')!==$device['uri']||($actual['driver']??'')!==($device['driver']??''))throw new RuntimeException('Windows printer endpoint or approved driver changed.');
    }else throw new RuntimeException('Unconfigured driver adapter.');
}
function bp_driver_submit(array $cfg,string $paper): string {
    bp_driver_validate($cfg);
    if($cfg['mode']==='cups'){
        bp_command(['/usr/bin/lp','-d',$cfg['device']['name'],'-n','1','-t','Anonymous ballot','-o','job-sheets=none','-o','copies=1','-o','number-up=1','-'],$paper);
    }else{
        bp_command(['powershell.exe','-NoProfile','-NonInteractive','-File',__DIR__.'/windows-driver.ps1','-Action','Print','-PrinterName',$cfg['device']['name']],$paper);
    }
    // Neither a successful spool call nor driver acceptance proves physical output.
    return 'uncertain';
}
