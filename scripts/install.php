<?php
declare(strict_types=1);

/** Non-destructive installer for a fresh local academic demonstration. */
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__);chdir($root);
function stop(string $message):never { fwrite(STDERR,$message.PHP_EOL);exit(1); }
if(PHP_VERSION_ID<80200)stop('PHP 8.2 or newer is required.');
foreach(['pdo_mysql','mbstring','openssl','dom','curl','fileinfo','xml','tokenizer'] as $extension)
    if(!extension_loaded($extension))stop("Enable PHP extension: {$extension}");
if(!is_file($root.'/vendor/autoload.php'))stop('Run composer install --no-dev --prefer-dist before using this installer.');
require $root.'/vendor/autoload.php';
$envFile=$root.'/.env';
if(!is_file($envFile)&&!copy($root.'/.env.example',$envFile))stop('Could not create .env.');
try{
    $env=\Dotenv\Dotenv::parse(file_get_contents($envFile));
    if(($env['APP_ENV']??'')!=='local'||!filter_var($env['APP_DEMO']??false,FILTER_VALIDATE_BOOLEAN)||
        !in_array($env['DB_CONNECTION']??'',['mariadb','mysql'],true))stop('This installer is for the local MariaDB demo only.');
    $host=$env['DB_HOST']??'127.0.0.1';$port=(int)($env['DB_PORT']??3306);$database=$env['DB_DATABASE']??'';
    if(!in_array($host,['localhost','127.0.0.1','::1'],true)||$port<1||$port>65535||
        !preg_match('/^[A-Za-z0-9_]{1,64}$/D',$database))stop('Check the local MariaDB connection in .env.');
    $pdo=new PDO("mysql:host={$host};port={$port};charset=utf8mb4",$env['DB_USERNAME']??'root',$env['DB_PASSWORD']??'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$database}`");
    $tables=$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    if($tables!==[]) {
        // Existing unrelated data is never dropped or overwritten.
        if(!in_array('migrations',$tables,true))stop('The selected database is not empty. Use a separate database for this course project.');
        $allowed=['migrations','sessions','cache','cache_locks','jobs','job_batches','failed_jobs',
            'english_users','english_password_reset_tokens','english_kindergartens','english_kindergarten_groups','english_kindergarten_teacher','english_children','english_enrollment_requests',
            'english_visits','english_visit_deletion_requests','english_monthly_fees','english_payment_orders','english_payments','english_payment_allocations','english_api_sessions'];
        if(array_diff($tables,$allowed))stop('The selected database has unrelated tables. Use a separate course database.');
        $known=array_map(fn($p)=>basename($p,'.php'),glob($root.'/database/migrations/*.php'));
        $history=$pdo->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        if(array_diff($history,$known))stop('The selected database belongs to another application.');
    }
    unset($pdo);
    function artisan(string $args):void{
        global $root;
        passthru(escapeshellarg(PHP_BINARY).' '.escapeshellarg($root.'/artisan').' '.$args,$status);
        if($status!==0)stop('Installation stopped. Check .env, MariaDB and the message above.');
    }
    if(empty($env['DEMO_PASSWORD'])){
        $env['DEMO_PASSWORD']=bin2hex(random_bytes(12));
        $contents=file_get_contents($envFile);
        $line='DEMO_PASSWORD='.$env['DEMO_PASSWORD'];
        $contents=preg_match('/^DEMO_PASSWORD=.*$/m',$contents)?preg_replace('/^DEMO_PASSWORD=.*$/m',$line,$contents):rtrim($contents).PHP_EOL.$line.PHP_EOL;
        file_put_contents($envFile,$contents,LOCK_EX);
    }
    artisan('config:clear');
    if(empty($env['APP_KEY']))artisan('key:generate --no-interaction');
    artisan('migrate --seed --no-interaction');
    echo PHP_EOL."Installation completed. Run START_Windows.bat or php artisan serve --host=127.0.0.1 --port=8000.".PHP_EOL;
    echo "Initial demo accounts: admin@example.test | teacher@example.test | parent@example.test".PHP_EOL;
    echo "Initial demo password: ".$env['DEMO_PASSWORD'].PHP_EOL;
}catch(Throwable $e){
    stop('Could not complete installation. Start local MariaDB and check DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD in .env. ('.get_class($e).')');
}
