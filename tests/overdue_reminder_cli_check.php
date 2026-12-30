<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$copy=realpath($argv[1]??''); $source=realpath(__DIR__.'/../final-api');
if (!$copy || $copy===$source) throw new RuntimeException('Pass disposable API copy.');
foreach (['app/common/mail.php','app/model/overdue_reminder.php','batch/remind_overdue.php'] as $relative) {
    if (hash_file('sha256',"$source/$relative")!==hash_file('sha256',"$copy/$relative")) throw new RuntimeException('Sync copy source: '.$relative);
}
require_once "$copy/app/common/db.php";
$db=db();
if ($db->query('SELECT DATABASE()')->fetchColumn()!=='final_course_t5_c04' || (int)$db->query('SELECT @@port')->fetchColumn()===3306) throw new RuntimeException('Isolated C04 DB only.');
if ((int)$db->query('SELECT COUNT(*) FROM transactions')->fetchColumn()!==0) throw new RuntimeException('Fresh schema only.');
$state=sys_get_temp_dir().'/c04-cli-'.bin2hex(random_bytes(5)); mkdir($state,0700);
$processes=[]; $checks=0;
function check(bool $ok,string $label): void { global $checks; if (!$ok) throw new RuntimeException('FAIL '.$label); echo 'PASS '.++$checks.': '.$label."\n"; }
function start(array $args): array {
    global $state,$processes;
    $cmd=[PHP_BINARY]; if (php_ini_loaded_file()) array_push($cmd,'-c',php_ini_loaded_file()); array_push($cmd,...$args);
    $out=tempnam($state,'out'); $err=tempnam($state,'err');
    $p=proc_open($cmd,[0=>['file',PHP_OS_FAMILY==='Windows'?'NUL':'/dev/null','r'],1=>['file',$out,'w'],2=>['file',$err,'w']],$pipes);
    if (!$p) throw new RuntimeException('Process unavailable');
    $processes[]=$p; return [$p,$out,$err];
}
function finish(array $p): array { [$proc,$out,$err]=$p; $exit=proc_close($proc); $r=[$exit,file_get_contents($out),file_get_contents($err)]; unlink($out); unlink($err); return $r; }
function cli(array $args=[]): array { global $copy; return finish(start(["$copy/batch/remind_overdue.php",...$args])); }
$user=$type=$device=$room=$loan=null;
try {
    [$exit,$out]=cli(['--help']); check($exit===0 && str_contains($out,'--dry-run'), 'CLI help exit0, default documented');
    [$exit]=cli(['--wrong']); check($exit===64,'Unknown argument exit64');
    [$exit,$out]=cli(); check($exit===0 && str_contains($out,'sent 0 emails') && str_contains($out,'DRY_RUN'),'Default CLI dry-run no SMTP config needed');
    putenv('NO1_REMINDER_STATE_DIR'); putenv('NO1_REMINDER_ALLOWED_RECIPIENTS');
    [$exit,$out,$err]=cli(['--send']); check($exit===1 && str_contains($err,'ERROR fatal'),'Missing live safety config fails closed exit1');
    putenv('NO1_REMINDER_STATE_DIR='.$copy.'/web');
    [$exit]=cli(['--send']); check($exit===1,'State under served API root rejected');
    putenv('NO1_REMINDER_STATE_DIR='.$state); putenv('NO1_REMINDER_ALLOWED_RECIPIENTS=seed@example.invalid');
    [$exit]=cli(['--send']); check($exit===1,'Seed invalid allowlist rejected before network');
    putenv('NO1_REMINDER_ALLOWED_RECIPIENTS=cli@example.test');
    $s=$db->prepare('INSERT INTO users(email,password,name,introduction,status) VALUES(?,?,?,?,1)'); $s->execute(['cli@example.test',password_hash('Fixture123',PASSWORD_DEFAULT),'CLI thử','']); $user=(int)$db->lastInsertId();
    $db->exec("INSERT INTO device_types(code,name,description) VALUES('ZZ','CLI fixture','')"); $type=(int)$db->lastInsertId();
    $db->exec("INSERT INTO classrooms(name,avatar,description,building) VALUES('CLI room','fixture.png','','A5')"); $room=(int)$db->lastInsertId();
    $db->exec("INSERT INTO devices(code,device_type_id,name,description) VALUES('ZZ0001',$type,'CLI device','')"); $device=(int)$db->lastInsertId();
    $db->exec("SET time_zone='+07:00'");
    $db->exec("INSERT INTO transactions(device_id,user_id,classroom_id,start_transaction_plan,end_transaction_plan,borrow_note) VALUES($device,$user,$room,NOW()-INTERVAL 4 HOUR,NOW()-INTERVAL 2 HOUR,'')"); $loan=(int)$db->lastInsertId();
    $server=start([__DIR__.'/overdue_reminder_check.php','--smtp',$state,'quit_reject']);
    $end=microtime(true)+10; while (!is_file($state.'/smtp-port')) { if (microtime(true)>$end) throw new RuntimeException('SMTP startup'); usleep(10000); }
    foreach (['HOST'=>'127.0.0.1','PORT'=>trim(file_get_contents($state.'/smtp-port')),'ENCRYPTION'=>'none','FROM_EMAIL'=>'sender@example.test','USERNAME'=>'','PASSWORD'=>'','TIMEOUT'=>'1'] as $key=>$value) putenv('NO1_MAIL_'.$key.'='.$value);
    [$exit,$out,$err]=cli(['--send']); [$serverExit]=finish($server);
    check($exit===0 && $serverExit===0 && str_contains($out,'sent 1 emails'),'Actual CLI sends via loopback and persists marker despite QUIT rejection');
    check($db->query('SELECT reminded_at FROM transactions WHERE id='.$loan)->fetchColumn()!==null,'CLI marker written in real DB');
    [$exit,$out]=cli(['--send']); check($exit===0 && str_contains($out,'sent 0 emails') && file_get_contents($state.'/smtp-data')==='1','CLI second run no second connection/email');
    $log=file_get_contents($copy.'/batch/log/remind_overdue.log');
    check(preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}  /m',$log)===1 && !str_contains($log,'@'), 'Timestamped UTC+7 logs do not contain recipient');
    check(str_contains($out,date('Y-m-d H:')),'CLI timezone matches Asia/Ho_Chi_Minh');
    $http=start(['-S','127.0.0.1:18074','-t',$copy]);
    $end=microtime(true)+10; $ready=false;
    do { $socket=@stream_socket_client('tcp://127.0.0.1:18074',$errno,$error,0.1); if ($socket) { fclose($socket); $ready=true; break; } usleep(10000); } while (microtime(true)<$end);
    check($ready,'Private HTTP worker started');
    $before=hash_file('sha256',$copy.'/batch/log/remind_overdue.log');
    foreach (['GET','POST'] as $method) {
        $ch=curl_init('http://127.0.0.1:18074/batch/remind_overdue.php'); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_NOPROXY=>'*']);
        $body=curl_exec($ch); check(curl_getinfo($ch,CURLINFO_RESPONSE_CODE)===404 && $body==='','HTTP '.$method.' denied before DB/log work'); unset($ch);
    }
    check(hash_file('sha256',$copy.'/batch/log/remind_overdue.log')===$before,'HTTP request leaves batch logs unchanged');
    proc_terminate($http[0]); finish($http);
    echo "Completed $checks CLI/HTTP checks. Loopback is not live inbox receipt.\n";
} finally {
    foreach ($processes as $p) if (is_resource($p)) { proc_terminate($p); proc_close($p); }
    if ($loan) $db->exec('DELETE FROM transactions WHERE id='.$loan);
    if ($device) $db->exec('DELETE FROM devices WHERE id='.$device);
    if ($room) $db->exec('DELETE FROM classrooms WHERE id='.$room);
    if ($type) $db->exec('DELETE FROM device_types WHERE id='.$type);
    if ($user) $db->exec('DELETE FROM users WHERE id='.$user);
    foreach (glob($state.'/*') as $file) unlink($file); rmdir($state);
    echo "CLI fixture cleanup complete.\n";
}
