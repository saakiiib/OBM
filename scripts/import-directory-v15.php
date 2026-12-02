<?php
// Dry run unless --apply explicitly supplied. No existing record is changed.
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$apply=in_array('--apply',$argv,true);
try{$result=$app->make(App\Services\DirectoryV15::class)->run(!$apply);echo ($apply?'Import committed; new entries pending review':'Dry run; no writes').PHP_EOL;echo json_encode($result,JSON_PRETTY_PRINT).PHP_EOL;}catch(Throwable $e){fwrite(STDERR,'Import failed; inspect Laravel log and database configuration. '.get_class($e).PHP_EOL);exit(1);}
