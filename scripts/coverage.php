<?php
declare(strict_types=1);
$root=dirname(__DIR__);chdir($root);
if(!extension_loaded('xdebug')&&!extension_loaded('pcov')){
    fwrite(STDERR,"Install Xdebug or PCOV for the required coverage measurement.\n");exit(1);
}
// The child process must enable instrumentation even when Xdebug is off
// in the normal application runtime. This makes npm run coverage one command.
$coverageOptions='';
if(extension_loaded('xdebug'))putenv('XDEBUG_MODE=coverage');
else $coverageOptions=' -d pcov.enabled=1';
$dir=$root.'/build/coverage';if(!is_dir($dir))mkdir($dir,0775,true);
$clover=$dir.'/php.xml';
@unlink($clover);
$cmd=escapeshellarg(PHP_BINARY).$coverageOptions.' '.escapeshellarg($root.'/vendor/bin/phpunit').' --colors=never --coverage-text --coverage-clover '.escapeshellarg($clover);
passthru($cmd,$status);if($status!==0)exit($status);
$xml=simplexml_load_file($clover);
$m=$xml->project->metrics;
$total=(int)$m['statements'];$covered=(int)$m['coveredstatements'];
$ratio=$total?100*$covered/$total:0;
printf("PHP application line coverage: %.2f%% (%d/%d); required: 80%%\n",$ratio,$covered,$total);
exit($ratio>=80.0?0:1);
