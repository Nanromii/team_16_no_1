<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../final-api/app/model/overdue_reminder.php';

$dsn = getenv('NO1_TEST_DSN') ?: '';
if (!preg_match('/^mysql:host=127\.0\.0\.1;port=(\d+);dbname=final_course_t5_c04;charset=utf8mb4$/D', $dsn, $match)
    || (int) $match[1] === 3306) throw new RuntimeException('Use isolated final_course_t5_c04 on non-3306 loopback only.');
function connection(): PDO {
    global $dsn;
    $pdo = new PDO($dsn, getenv('NO1_TEST_USER') ?: 'root', getenv('NO1_TEST_PASS') ?: '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES => false]);
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'final_course_t5_c04'
        || (int) $pdo->query('SELECT @@port')->fetchColumn() === 3306) throw new RuntimeException('Identity mismatch');
    $pdo->exec("SET time_zone='+07:00'");
    $pdo->exec('SET timestamp=' . (new DateTimeImmutable('2026-12-28 13:00:00', new DateTimeZone('+07:00')))->getTimestamp());
    return $pdo;
}
function config(array $overrides = []): array {
    return array_replace(['host' => '127.0.0.1', 'port' => 1, 'encryption' => 'none', 'from_email' => 'sender@example.test',
        'from_name' => 'Test', 'username' => '', 'password' => '', 'timeout' => 1,
        'frontend_base_url' => 'http://127.0.0.1:5173', 'cafile' => ''], $overrides);
}
function journal(PDO $db, string $state): ReminderJournal { return new ReminderJournal($state, OverdueReminder::scope($db)); }
function executeBatch(PDO $db, string $state, ?callable $transport = null, bool $send = true, ?array $smtp = null): array {
    $logs = [];
    $app = new OverdueReminder($db, static function ($line) use (&$logs) { $logs[] = $line; }, journal($db, $state));
    $result = $app->run($send, ['one@example.test','two@example.test'], $smtp ?? config(), $transport);
    return [$result, $logs];
}
function startProcess(array $arguments, string $directory): array {
    $ini = php_ini_loaded_file();
    $command = [PHP_BINARY];
    if ($ini) array_push($command, '-c', $ini);
    array_push($command, ...$arguments);
    $out = tempnam($directory, 'stdout'); $err = tempnam($directory, 'stderr');
    $p = proc_open($command, [0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'],
        1 => ['file', $out, 'w'], 2 => ['file', $err, 'w']], $pipes);
    if (!is_resource($p)) throw new RuntimeException('Subprocess failed');
    return [$p,$out,$err];
}
function finishProcess(array $process): array {
    [$p,$out,$err] = $process;
    $exit = proc_close($p);
    $result = [$exit, file_get_contents($out), file_get_contents($err)];
    unlink($out); unlink($err);
    return $result;
}
function waitFile(string $file): void {
    $end = microtime(true) + 12;
    while (!is_file($file)) {
        if (microtime(true) > $end) throw new RuntimeException('Barrier timeout');
        usleep(10000);
    }
}
if (($argv[1] ?? '') === '--smtp') {
    $state=$argv[2]; $mode=$argv[3];
    $server=stream_socket_server('tcp://127.0.0.1:0',$errno,$error);
    if (!$server) exit(10);
    file_put_contents($state.'/smtp-port',substr(stream_socket_get_name($server,false),strrpos(stream_socket_get_name($server,false),':')+1));
    $socket=stream_socket_accept($server,10); if (!$socket) exit(11);
    stream_set_timeout($socket,5); fwrite($socket,"220 fixture\r\n"); $data=false;
    while (($line=fgets($socket))!==false) {
        if ($data) {
            if ($line===".\r\n") {
                file_put_contents($state.'/smtp-data','1',FILE_APPEND); $data=false;
                if ($mode==='reject') { fwrite($socket,"550 rejected\r\n"); break; }
                if ($mode==='lost_ack') break;
                if ($mode==='data_timeout') { usleep(1500000); break; }
                fwrite($socket,"250 queued\r\n");
            }
            continue;
        }
        if (str_starts_with($line,'EHLO') || str_starts_with($line,'MAIL FROM') || str_starts_with($line,'RCPT TO')) fwrite($socket,"250 OK\r\n");
        elseif ($line==="DATA\r\n") { fwrite($socket,"354 go\r\n"); $data=true; }
        elseif ($line==="QUIT\r\n") {
            if ($mode==='quit_reject') fwrite($socket,"500 quit rejected\r\n");
            elseif ($mode==='quit_timeout') usleep(1500000);
            break;
        }
    }
    fclose($socket); fclose($server); exit(0);
}
if (($argv[1] ?? '') === '--worker') {
    $db = connection(); $state = $argv[2]; $mode = $argv[3];
    file_put_contents($state . '/started', '1');
    [$r,$logs] = executeBatch($db, $state, static function () use ($state,$mode) {
        file_put_contents($state . '/transport', '1', FILE_APPEND);
        if ($mode === 'hold') waitFile($state . '/release');
    });
    echo json_encode([$r,$logs], JSON_THROW_ON_ERROR); exit($r['exit']);
}

$checks = 0;
function check(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException('FAIL ' . $label);
    echo 'PASS ' . ++$checks . ': ' . $label . "\n";
}
$db = connection();
$state = sys_get_temp_dir() . '/no1-c04-' . bin2hex(random_bytes(5));
mkdir($state, 0700);
$users = []; $devices = []; $loans = []; $room = null; $type = null; $workers = [];
function newUser(string $email, int $status = 1): int {
    global $db,$users;
    $s=$db->prepare('INSERT INTO users(email,password,name,introduction,status) VALUES(?,?,?,?,?)');
    $s->execute([$email,password_hash('Fixture123',PASSWORD_DEFAULT),'Tên <script>&"', '',$status]);
    return $users[]=(int)$db->lastInsertId();
}
function loan(int $user, string $due = '2026-12-28 11:00:00', ?string $marker = null, ?string $returned = null): int {
    global $db,$devices,$loans,$room,$type;
    $s=$db->prepare('INSERT INTO devices(code,device_type_id,name,description) VALUES(?,?,?,?)');
    $s->execute(['ZZ'.str_pad((string)(count($devices)+1),4,'0',STR_PAD_LEFT),$type,'Máy <img src=x> & thử','']);
    $devices[]=(int)$db->lastInsertId();
    $s=$db->prepare('INSERT INTO transactions(device_id,user_id,classroom_id,start_transaction_plan,end_transaction_plan,borrow_note,returned_date,reminded_at,updated) VALUES(?,?,?,?,?,?,?,?,?)');
    $s->execute([end($devices),$user,$room,'2026-12-01 01:00:00',$due,'',$returned,$marker,'2026-12-01 00:00:00']);
    return $loans[]=(int)$db->lastInsertId();
}
function disableLoans(): void {
    global $db,$loans;
    if ($loans) $db->exec('UPDATE transactions SET reminded_at=NOW(),updated=updated WHERE id IN ('.implode(',',$loans).')');
}
function resetFiles(string $state): void {
    foreach (['started','transport','release'] as $file) if (is_file($state.'/'.$file)) unlink($state.'/'.$file);
}
try {
    check((int)$db->query('SELECT COUNT(*) FROM transactions')->fetchColumn() === 0, 'Fresh schema only; no development/seed loans');
    $db->exec("INSERT INTO device_types(code,name,description) VALUES('ZZ','C04 fixture','')"); $type=(int)$db->lastInsertId();
    $db->exec("INSERT INTO classrooms(name,avatar,description,building) VALUES('Phòng <b>&','fixture.png','','A5')"); $room=(int)$db->lastInsertId();
    $one = newUser('one@example.test'); $two = newUser('two@example.test');
    $pending = newUser('pending@example.test',0); $locked = newUser('locked@example.test',2); $seed = newUser('seed@example.invalid');
    $first=loan($one); $second=loan($one,'2026-12-26 11:00:00'); $other=loan($two);
    $equal=loan($one,'2026-12-28 11:00:00','2026-12-27 13:00:00');
    $older=loan($one,'2026-12-28 11:00:00','2026-12-27 12:59:59');
    $recent=loan($one,'2026-12-28 11:00:00','2026-12-28 12:00:00');
    $exactDue=loan($one,'2026-12-28 13:00:00'); $future=loan($one,'2026-12-28 13:00:01');
    $returned=loan($one,'2026-12-28 11:00:00',null,'2026-12-28 12:00:00');
    $p=loan($pending); $l=loan($locked); $s=loan($seed);
    $before = $db->query('SELECT * FROM transactions ORDER BY id')->fetchAll();
    $calls=0;
    [$dry,$logs]=executeBatch($db,$state,static function () use (&$calls) { ++$calls; },false);
    check($dry['sent']===0 && $dry['eligible']===3 && $calls===0, 'Default dry strategy has zero SMTP calls');
    check($before===$db->query('SELECT * FROM transactions ORDER BY id')->fetchAll() && glob($state.'/*.json')===[], 'Dry run changes no row/journal');
    $messages=[];
    [$result,$logs]=executeBatch($db,$state,static function ($config,$message) use (&$messages) { $messages[]=$message; });
    check($result===['sent'=>2,'errors'=>1,'eligible'=>3,'exit'=>2], 'Two users get two emails; seed blocked with partial exit2');
    check(count($messages)===2 && substr_count($messages[0]['html'],'<tr><td>')===3, 'Eligible loans grouped into one message per user, not recent loans');
    check($messages[0]['subject']==='[Quản lý mượn trả thiết bị] Nhắc trả thiết bị quá hạn', 'Exact Vietnamese subject');
    check(!str_contains($messages[0]['html'],'<script>') && !str_contains($messages[0]['html'],'<img src=x>')
        && str_contains($messages[0]['html'],'&lt;img') && str_contains($messages[0]['html'],'&lt;b&gt;'), 'All HTML fields escaped');
    check(str_contains($messages[0]['text'],'0 ngày 2 giờ') && str_contains($messages[0]['text'],'2 ngày 2 giờ')
        && str_contains($messages[0]['text'],'2026-12-28 11:00:00') && str_contains($messages[0]['text'],'Phòng'), 'Code/name/room/deadline/durations and instructions present');
    $marked=array_map('intval',$db->query("SELECT id FROM transactions WHERE reminded_at='2026-12-28 13:00:00' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN));
    check($marked===[$first,$second,$other,$older], 'Only emailed IDs marked; strict24h equality excluded, +1s included');
    $after=$db->query('SELECT * FROM transactions ORDER BY id')->fetchAll();
    foreach ($after as &$row) $row['reminded_at']=$before[array_search($row['id'],array_column($before,'id'),true)]['reminded_at']; unset($row);
    check($after===$before, 'Reminder leaves every business column/updated unchanged (dashboard/history regression)');
    [$again]=executeBatch($db,$state,static function () { throw new RuntimeException('No resend allowed'); });
    check($again['sent']===0, 'Immediate second run does not resend');
    check(glob($state.'/*.json')===[], 'Known success/invalid recipient leaves no uncertain journal');
    check(!str_contains(implode('\n',$logs),'@') && !str_contains(implode('\n',$logs),'script'), 'Logs contain IDs/outcomes, no address or body');
    disableLoans();

    // Dry-run lists eligible IDs, but send additionally requires operator authorization.
    $unauthorized=loan($one); $calls=0; $log=[];
    $runner=new OverdueReminder($db,static function ($line) use (&$log) { $log[]=$line; },journal($db,$state));
    $r=$runner->run(true,['two@example.test'],config(),static function () use (&$calls) { ++$calls; });
    check($r['errors']===1 && $calls===0 && !journal($db,$state)->pending($one), 'Unapproved recipient never invokes transport or journal');
    disableLoans();

    // Failure for the first user must not stop the second or move the failed marker.
    $fail=loan($one); $ok=loan($two); $attempts=0;
    [$r,$logs]=executeBatch($db,$state,static function () use (&$attempts) { if (++$attempts===1) throw new MailDeliveryException('auth_failed','synthetic secret'); });
    check($r['sent']===1 && $r['errors']===1 && $attempts===2, 'Known mail failure continues next user without retry');
    check($db->query('SELECT reminded_at FROM transactions WHERE id='.$fail)->fetchColumn()===null, 'Failed message does not advance marker');
    check(!journal($db,$state)->pending($one), 'Known not_sent is safe for explicit operator rerun');
    disableLoans();

    // Unknown outcome blocks future attempts even across a new process/run.
    $unknown=loan($one); $attempts=0;
    [$r,$logs]=executeBatch($db,$state,static function () use (&$attempts) { ++$attempts; throw new MailDeliveryException('timeout','DATA ACK lost',null,'unknown'); });
    [$retry,$retryLogs]=executeBatch($db,$state,static function () use (&$attempts) { ++$attempts; });
    check($attempts===1 && $retry['errors']===1 && journal($db,$state)->pending($one), 'Unknown SMTP ACK persists journal and blocks blind resend');
    check(str_contains(implode('\n',$logs),'smtp_unknown') && str_contains(implode('\n',$retryLogs),'pending_reconciliation'), 'Unknown/reconciliation explicitly logged');
    journal($db,$state)->clear($one); // TEST ONLY: simulated manual reconciliation, never automatic production retry.
    disableLoans();

    // Real two-process overlap while worker1 is inside SMTP and owns DB lock.
    $race=loan($one); resetFiles($state);
    $worker=startProcess([__FILE__,'--worker',$state,'hold'],$state); $workers[]=$worker;
    waitFile($state.'/transport');
    [$overlap,$overlapLogs]=executeBatch(connection(),$state,static function () { throw new RuntimeException('Overlap must not send'); });
    check($overlap['exit']===3 && $overlap['sent']===0, 'Real second worker blocked by DB advisory lock during first SMTP');
    file_put_contents($state.'/release','1');
    [$exit,$output,$err]=finishProcess($worker); array_pop($workers);
    check($exit===0 && file_get_contents($state.'/transport')==='1', 'Overlap accepted exactly one transport call and first commits');
    disableLoans();

    // Mutate returned/status AFTER scan while worker waits on the user's shared lock.
    foreach (['returned','locked','rescheduled','recent_marker'] as $change) {
        $race=loan($one); resetFiles($state);
        $block=connection(); $block->beginTransaction(); $block->query('SELECT id FROM users WHERE id='.$one.' FOR UPDATE');
        $worker=startProcess([__FILE__,'--worker',$state,'normal'],$state); $workers[]=$worker;
        waitFile($state.'/started');
        $observer=connection(); $observer->exec('SET timestamp=DEFAULT');
        $deadline=microtime(true)+10; $waiting=false;
        do {
            $waiting=(int)$observer->query('SELECT COUNT(*) FROM information_schema.INNODB_LOCK_WAITS')->fetchColumn()>0;
            if (!$waiting) usleep(10000);
        } while (!$waiting && microtime(true)<$deadline);
        if (!$waiting) {
            echo 'Worker diagnostic: ' . file_get_contents($worker[1]) . ' / ' . file_get_contents($worker[2]) . "\n";
            echo json_encode($db->query('SELECT ID,COMMAND,STATE,INFO FROM information_schema.PROCESSLIST')->fetchAll()) . "\n";
        }
        check($waiting, 'Observed worker lock wait after candidate scan: '.$change);
        if ($change==='returned') $block->exec('UPDATE transactions SET returned_date=NOW() WHERE id='.$race);
        elseif ($change==='rescheduled') $block->exec('UPDATE transactions SET end_transaction_plan=NOW()+INTERVAL 1 HOUR WHERE id='.$race);
        elseif ($change==='recent_marker') $block->exec('UPDATE transactions SET reminded_at=NOW() WHERE id='.$race);
        else $block->exec('UPDATE users SET status=2 WHERE id='.$one);
        $block->commit();
        [$exit,$output,$err]=finishProcess($worker); array_pop($workers);
        check($exit===0 && !is_file($state.'/transport'), 'Recheck excludes '.$change.' between scan and send');
        $db->exec('UPDATE users SET status=1 WHERE id='.$one); disableLoans();
    }

    // Accepted SMTP, then actual SQL marker failure via disposable DB trigger.
    $failure=loan($one); $logs=[];
    $db->exec("CREATE TRIGGER c04_marker_failure BEFORE UPDATE ON transactions FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic marker failure'");
    try {
        $app=new OverdueReminder($db,static function ($line) use (&$logs) { $logs[]=$line; },journal($db,$state));
        $thrown=false;
        try { $app->run(true,['one@example.test','two@example.test'],config(),static function () {}); }
        catch (RuntimeException) { $thrown=true; }
        check($thrown && journal($db,$state)->pending($one), 'Actual DB update failure after accepted mail is fatal and journal retained');
        check(str_contains(implode('\n',$logs),'accepted_marker_uncertain') && str_contains(implode('\n',$logs),'sent 1 emails'), 'Fatal log distinguishes SMTP sent from marker uncertain');
    } finally { $db->exec('DROP TRIGGER c04_marker_failure'); }
    [$r]=executeBatch($db,$state,static function () { throw new RuntimeException('Must not resend accepted mail'); });
    check($r['sent']===0 && $r['errors']===1, 'Accepted/marker failure cannot be blindly resent');
    journal($db,$state)->clear($one); disableLoans();

    // Inject acknowledgement loss around a REAL PDO commit; this is not a physical network fault.
    foreach (['before','after','rollback_unknown'] as $mode) {
        $commitLoan=loan($one); $logs=[];
        $faultDb=new class($dsn,getenv('NO1_TEST_USER')?:'root',getenv('NO1_TEST_PASS')?:'', $mode) extends PDO {
            public function __construct(string $dsn,string $user,string $pass,private string $mode) {
                parent::__construct($dsn,$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
                $this->exec('SET timestamp='.(new DateTimeImmutable('2026-12-28 13:00:00',new DateTimeZone('+07:00')))->getTimestamp());
            }
            public function commit(): bool {
                if ($this->mode==='after') parent::commit();
                throw new PDOException('Injected COMMIT acknowledgement loss');
            }
            public function rollBack(): bool {
                if ($this->mode==='rollback_unknown') throw new PDOException('Injected rollback acknowledgement loss');
                return parent::rollBack();
            }
        };
        $runner=new OverdueReminder($faultDb,static function ($line) use (&$logs) { $logs[]=$line; },journal($faultDb,$state));
        $thrown=false;
        try { $runner->run(true,['one@example.test'],config(),static function () {}); } catch (RuntimeException) { $thrown=true; }
        check($thrown && journal($db,$state)->pending($one), 'Commit/rollback injected uncertainty keeps journal: '.$mode);
        check(str_contains(implode('\n',$logs),'accepted_marker_uncertain'), 'Accepted outcome remains explicit after injected '.$mode);
        // Close uncertain test connection to release locks; production operator must reconcile first.
        unset($runner,$faultDb);
        $marker=$db->query('SELECT reminded_at FROM transactions WHERE id='.$commitLoan)->fetchColumn();
        check(($marker!==null)===($mode==='after'), 'Fixture distinguishes committed vs rolled back marker: '.$mode);
        journal($db,$state)->clear($one); disableLoans();
    }

    // Real DB session loss after SMTP acceptance: RELEASE_LOCK must not mask reconciliation.
    $disconnectedLoan=loan($one); $logs=[];
    $lostDb=connection();
    $lostConnectionId=(int)$lostDb->query('SELECT CONNECTION_ID()')->fetchColumn();
    $scope=OverdueReminder::scope($lostDb);
    $runner=new OverdueReminder($lostDb,static function ($line) use (&$logs) { $logs[]=$line; },journal($lostDb,$state));
    $caught=null; $attempts=0;
    try {
        $runner->run(true,['one@example.test'],config(),static function () use ($db,$lostConnectionId,&$attempts) {
            ++$attempts;
            $db->exec('KILL CONNECTION '.$lostConnectionId);
        });
    } catch (Throwable $error) { $caught=$error; }
    check($caught instanceof RuntimeException && $caught->getMessage()==='batch_requires_reconciliation'
        && $caught->getPrevious() instanceof PDOException, 'DB disconnect preserves reconciliation exception and original PDO cause despite RELEASE_LOCK failure');
    check($attempts===1 && journal($db,$state)->pending($one)
        && $db->query('SELECT reminded_at FROM transactions WHERE id='.$disconnectedLoan)->fetchColumn()===null,
        'Killed DB session after accepted SMTP retains journal and rolls back marker');
    check(str_contains(implode('\n',$logs),'accepted_marker_uncertain'), 'DB disconnect logs accepted-marker uncertainty');
    $free=$db->prepare('SELECT IS_FREE_LOCK(?)'); $free->execute([$scope]);
    check((int)$free->fetchColumn()===1, 'MariaDB releases connection-scoped lock when session is killed');
    unset($runner,$lostDb,$caught);
    [$r]=executeBatch($db,$state,static function () { throw new RuntimeException('Disconnected accepted mail must not resend'); });
    check($r['sent']===0 && $r['errors']===1, 'Actual DB disconnect cannot cause blind resend on a new connection');
    journal($db,$state)->clear($one); disableLoans();

    // Pending record survives simulated process death before marker; no optimistic cleanup.
    $crash=loan($one); journal($db,$state)->begin($one,[$crash],'2026-12-28 13:00:00');
    [$r]=executeBatch($db,$state,static function () { throw new RuntimeException('Crash replay'); });
    check($r['sent']===0 && $r['errors']===1, 'Persisted pre-send/crash journal conservatively requires manual reconciliation');
    journal($db,$state)->clear($one); disableLoans();

    // Real loopback TCP: exercise SMTP DATA boundary together with marker/journal.
    foreach (['quit_close','quit_reject','quit_timeout','reject','lost_ack','data_timeout'] as $mode) {
        $socketLoan=loan($one);
        foreach (['smtp-port','smtp-data'] as $file) if (is_file($state.'/'.$file)) unlink($state.'/'.$file);
        $server=startProcess([__FILE__,'--smtp',$state,$mode],$state); $workers[]=$server;
        waitFile($state.'/smtp-port');
        [$r,$logs]=executeBatch($db,$state,null,true,config(['port'=>(int)file_get_contents($state.'/smtp-port')]));
        [$exit,$out,$err]=finishProcess($server); array_pop($workers);
        $accepted=str_starts_with($mode,'quit_'); $unknown=in_array($mode,['lost_ack','data_timeout'],true);
        check($exit===0 && file_get_contents($state.'/smtp-data')==='1', 'Real TCP DATA attempted exactly once: '.$mode);
        check($r['sent']===($accepted?1:0) && journal($db,$state)->pending($one)===$unknown,
            'TCP accepted/rejected/unknown matches marker-journal policy: '.$mode);
        $marker=$db->query('SELECT reminded_at FROM transactions WHERE id='.$socketLoan)->fetchColumn();
        check(($marker!==null)===$accepted, 'Only DATA250 advances actual DB marker: '.$mode);
        if ($unknown) journal($db,$state)->clear($one); // fixture manual reconciliation only
        disableLoans();
    }
    echo "Completed $checks reminder PDO/process/TCP checks. Loopback/doubles are NOT live inbox evidence.\n";
} finally {
    if (isset($block) && $block->inTransaction()) $block->rollBack();
    foreach ($workers as $worker) { proc_terminate($worker[0]); finishProcess($worker); }
    if ($db->inTransaction()) $db->rollBack();
    $db->exec('DROP TRIGGER IF EXISTS c04_marker_failure');
    foreach ($loans as $id) $db->exec('DELETE FROM transactions WHERE id='.$id);
    foreach ($devices as $id) $db->exec('DELETE FROM devices WHERE id='.$id);
    foreach ($users as $id) $db->exec('DELETE FROM users WHERE id='.$id);
    if ($room) $db->exec('DELETE FROM classrooms WHERE id='.$room);
    if ($type) $db->exec('DELETE FROM device_types WHERE id='.$type);
    foreach (glob($state.'/*') as $file) unlink($file);
    rmdir($state);
    echo "Fixture cleanup complete.\n";
}
