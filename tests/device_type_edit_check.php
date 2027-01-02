<?php
declare(strict_types=1);
// CLI only, disposable API copy + DB final_course_c01; never exposes a test endpoint.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = realpath($argv[1] ?? '');
if (!$root || $root === realpath(__DIR__ . '/../final-api')) throw new RuntimeException('Pass disposable API root');
require_once "$root/app/common/db.php";
require_once "$root/app/common/api.php";
require_once "$root/app/model/device_types.php";
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'final_course_c01') throw new RuntimeException('Wrong DB');
$db->exec("SET time_zone = '+07:00'");

// Worker barriers surround the REAL model's parent lock / UPDATE, not an alternative implementation.
class BarrierStatement extends PDOStatement {
    protected function __construct(private string $phase) {}
    public function execute(?array $params = null): bool {
        if ($this->phase === 'unique' && str_starts_with($this->queryString, 'UPDATE device_types')) {
            echo "READY\n"; fflush(STDOUT); if (trim((string) fgets(STDIN)) !== 'GO') throw new RuntimeException('Barrier');
        }
        $result = parent::execute($params);
        if ($this->phase === 'fault' && str_starts_with($this->queryString, 'UPDATE device_types')) {
            throw new RuntimeException('Injected after UPDATE');
        }
        if ($this->phase === 'parent' && str_starts_with($this->queryString, 'SELECT code FROM device_types')) {
            echo "LOCKED\n"; fflush(STDOUT); if (trim((string) fgets(STDIN)) !== 'GO') throw new RuntimeException('Barrier');
        }
        return $result;
    }
}
if (($argv[2] ?? '') === '--worker') {
    $job = json_decode($argv[3], true, flags: JSON_THROW_ON_ERROR);
    $db->exec('SET SESSION innodb_lock_wait_timeout = 20');
    echo 'CONNECTED ' . $db->query('SELECT CONNECTION_ID()')->fetchColumn() . "\n"; fflush(STDOUT);
    if ($job['action'] === 'edit') {
        if (isset($job['barrier'])) $db->setAttribute(PDO::ATTR_STATEMENT_CLASS, [BarrierStatement::class, [$job['barrier']]]);
        $result = (new DeviceTypeModel($db))->update($job['id'], $job['data']);
    } else {
        $db->beginTransaction();
        $ids = array_unique([$job['id'], $job['source'] ?? $job['id']]); sort($ids, SORT_NUMERIC);
        $prefix = null;
        foreach ($ids as $id) {
            $s = $db->prepare('SELECT code FROM device_types WHERE id = ? FOR UPDATE'); $s->execute([$id]);
            $code = $s->fetchColumn(); if ($id === $job['id']) $prefix = $code;
        }
        echo "LOCKED\n"; fflush(STDOUT); if (trim((string) fgets(STDIN)) !== 'GO') throw new RuntimeException('Barrier');
        if (!$prefix || !str_starts_with($job['code'], $prefix)) {
            $db->rollBack(); $result = ['status' => 422];
        } else {
            if (isset($job['device'])) {
                $s = $db->prepare('SELECT id FROM devices WHERE id = ? FOR UPDATE'); $s->execute([$job['device']]);
                $db->prepare('UPDATE devices SET device_type_id = ?, code = ? WHERE id = ?')->execute([$job['id'], $job['code'], $job['device']]);
            } else {
                $db->prepare("INSERT INTO devices(code,device_type_id,name,description) VALUES (?,?,'C01 fixture','')")->execute([$job['code'], $job['id']]);
            }
            $db->commit(); $result = ['status' => 200];
        }
    }
    echo 'RESULT ' . json_encode($result, JSON_THROW_ON_ERROR) . "\n"; exit;
}
$checks = 0; $cookies = []; $workers = [];
function check(bool $ok, string $label): void { global $checks; if (!$ok) throw new RuntimeException($label); $checks++; }
function http(array $session, array|string $body = '', string $path = 'device_types.php?id=21', string $method = 'PUT', int $status = 200, ?string $field = null, string $type = 'application/json'): mixed {
    $ch = curl_init('http://127.0.0.1:8000/app/controller/' . $path);
    $headers = ['Content-Type: ' . $type]; if (isset($session['token'])) $headers[] = 'X-CSRF-Token: ' . $session['token'];
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers,
        CURLOPT_COOKIEFILE => $session['jar'] ?? '', CURLOPT_COOKIEJAR => $session['jar'] ?? '', CURLOPT_TIMEOUT => 10, CURLOPT_NOPROXY => '*']);
    if (in_array($method, ['PUT','POST'], true)) curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body, JSON_THROW_ON_ERROR));
    $raw = curl_exec($ch); $actual = curl_getinfo($ch, CURLINFO_RESPONSE_CODE); unset($ch);
    check($actual === $status, "$method $path expected $status got $actual: $raw");
    if ($status === 204) { check($raw === '', 'OPTIONS empty'); return null; }
    $json = json_decode($raw, false, flags: JSON_THROW_ON_ERROR);
    check($json->code === $status && $json->success === ($status < 300) && is_object($json->errors) && is_string($json->message), 'Envelope');
    if ($status >= 400) check($json->data === null && !preg_match('/SQLSTATE|uq_device_types|Stack trace|PDOException/', $raw), 'Safe error');
    if ($field) check(isset($json->errors->$field), "errors.$field");
    return $json->data;
}
function sessionFor(?string $login): array {
    global $cookies;
    $jar = tempnam(sys_get_temp_dir(), 'c01-cookie-'); $cookies[] = $jar;
    $session = ['jar' => $jar];
    $data = http($session, path: 'session.php', method: 'GET'); $session['token'] = $data->csrf_token;
    if ($login) {
        http($session, ['login' => $login, 'password' => $login === 'admin001' ? 'AdminDemo123' : 'UserDemo123'], 'login.php', 'POST');
        $session['token'] = http($session, path: 'session.php', method: 'GET')->csrf_token;
    }
    return $session;
}
function snapshot(string $table): array { global $db; return $db->query("SELECT * FROM $table ORDER BY id")->fetchAll(PDO::FETCH_ASSOC); }
function worker(array $job): int {
    global $workers, $root;
    $p = proc_open([PHP_BINARY, '-c', php_ini_loaded_file(), __FILE__, $root, '--worker', json_encode($job, JSON_THROW_ON_ERROR)],
        [['pipe','r'],['pipe','w'],['pipe','w']], $pipes);
    if (!is_resource($p)) throw new RuntimeException('worker start');
    $line = trim((string) fgets($pipes[1])); check(str_starts_with($line, 'CONNECTED '), "worker $line");
    $workers[] = [$p, $pipes, (int) substr($line, 10)]; return array_key_last($workers);
}
function expectLine(int $i, string $expected): void { global $workers; check(trim((string) fgets($workers[$i][1][1])) === $expected, "worker $expected"); }
function release(int $i): void { global $workers; fwrite($workers[$i][1][0], "GO\n"); fflush($workers[$i][1][0]); }
function finished(int $i): array {
    global $workers;
    [$p,$pipes] = $workers[$i]; $line = trim((string) fgets($pipes[1]));
    $err = stream_get_contents($pipes[2]); foreach ($pipes as $pipe) fclose($pipe);
    $exit = proc_close($p); unset($workers[$i]);
    check($exit === 0 && str_starts_with($line, 'RESULT '), "worker result $line $err"); return json_decode(substr($line, 7), true, flags: JSON_THROW_ON_ERROR);
}
function waiting(int $i): void {
    global $workers,$db;
    // Process scheduling on a busy Windows host must not expire the owner while
    // the second PHP process starts. The observed InnoDB wait remains the gate;
    // no elapsed sleep substitutes for the barrier and no assertion is skipped.
    $deadline = microtime(true) + 15; $seen = false;
    do {
        foreach ($db->query('SELECT requesting_trx_id, blocking_trx_id, r.trx_mysql_thread_id FROM information_schema.INNODB_LOCK_WAITS w JOIN information_schema.INNODB_TRX r ON r.trx_id = w.requesting_trx_id')->fetchAll() as $row) {
            if ((int) $row['trx_mysql_thread_id'] === $workers[$i][2]) $seen = true;
        }
        if (!$seen) usleep(10000); // polling only; the DB lock-wait barrier, not elapsed sleep, releases the owner
    } while (!$seen && microtime(true) < $deadline);
    check($seen, 'Observed actual InnoDB lock wait before release');
}
function fields(string $code, string $name = 'C01 fixture', int $hours = 8): array { return ['code'=>$code,'name'=>$name,'max_hours'=>$hours,'description'=>'']; }
$before = snapshot('device_types'); $history = snapshot('transactions');
foreach (['model/device_types.php','controller/device_types.php'] as $f) check(hash_file('sha256', "$root/app/$f") === hash_file('sha256', __DIR__ . "/../final-api/app/$f"), "copy $f");
$admin = sessionFor('admin001'); $user = sessionFor('user01@example.invalid'); $guest = sessionFor(null);
$base = ['step'=>'validate'] + fields('DH', 'Đồng hồ đo');
try {
    http([], method:'OPTIONS', status:204); http([], method:'PATCH', status:405);
    foreach (['validate','update'] as $step) {
        $valid = ['step'=>$step] + fields('DH','Đồng hồ đo');
        foreach ([$guest,$user,['jar'=>$admin['jar']],['jar'=>$admin['jar'],'token'=>'invalid']] as $s) http($s,$valid,status:403);
        foreach (['','?id=','?id=0','?id=-1','?id=01','?id=1.0','?id=8e0','?id[]=21','?id=21&q=x','?id=21&page=1','?id=21&extra=x'] as $q) http($admin,$valid,'device_types.php'.$q,status:422);
        foreach (['code','name','max_hours'] as $key) http($admin,array_diff_key($valid,[$key=>true]),status:422,field:$key);
        foreach (['id','updated','created','device_count'] as $key) http($admin,[$key=>1]+$valid,status:422,field:$key);
        foreach ([null,'create',[],true] as $value) http($admin,['step'=>$value]+$valid,status:422,field:'step');
        foreach ([
            'code'=>['','A','AAA','dh','D1','ĐH',"DH\n",' DH',null,[],true,'MC'],
            'name'=>[''," \u{a0}\t",str_repeat('ệ',51),null,true,[],'Máy chiếu','MÁY CHIẾU','may chieu'],
            'description'=>[str_repeat('ệ',501),null,[],5],
        ] as $key=>$values) foreach($values as $value) http($admin,[$key=>$value]+$valid,status:422,field:$key);
        foreach (['0','-1','169','1.2','8.0','8e0','"8"','true','null','[]','{}'] as $literal) {
            $raw = str_replace('"max_hours":8','"max_hours":'.$literal,json_encode($valid)); http($admin,$raw,status:422,field:'max_hours');
        }
        http($admin,$valid,'device_types.php?id=999999',status:404);
        http($admin,['code'=>'ZZ']+$valid,'device_types.php?id=1',status:409,field:'code');
    }
    foreach (['{','[]','null','1'] as $raw) http($admin,$raw,status:400);
    http($admin,$base,type:'text/plain',status:415); http($admin,str_repeat('x',1048577),status:413);
    foreach ([1,8,168] as $h) check(http($admin,['max_hours'=>$h]+$base)->valid === true,'validate hours');
    check(snapshot('device_types') === $before && snapshot('transactions') === $history,'validate/rejected requests write nothing');
    // Seed's empty type code is read, not assumed.
    $empty = (new DeviceTypeModel($db))->find(21);
    $noOp = ['step'=>'update'] + array_intersect_key($empty,fields('XX'));
    $same = http($admin,$noOp); check($same->id === 21 && $same->device_count === 0,'no-op 200');
    foreach ([1,168] as $h) {
        $input=['step'=>'update','code'=>'ZA','name'=>" \u{a0}".str_repeat('ệ',50)."\u{FEFF} ",'max_hours'=>$h,'description'=>' '.str_repeat('🛠',500).' '];
        $saved=http($admin,$input); check(count((array)$saved)===6 && is_int($saved->id) && is_int($saved->max_hours) && is_int($saved->device_count) && $saved->name===str_repeat('ệ',50) && $saved->description===str_repeat('🛠',500),'public/Unicode boundaries');
    }
    $saved=http($admin,['step'=>'update']+fields('ZA','Đ',8)+[]); check($saved->description==='','optional description');
    $saved=http($admin,['step'=>'update','description'=>" \u{a0}Dòng 1\nDòng 2\u{FEFF} "]+fields('ZA','Đ')); check($saved->description==="Dòng 1\nDòng 2",'internal newline retained');
    $stored=$db->query('SELECT id,code,name,max_hours,description FROM device_types WHERE id=21')->fetch(PDO::FETCH_ASSOC);
    check($stored===array_diff_key((array)$saved,['device_count'=>true]),'public update matches persisted DB values');
    $used = (new DeviceTypeModel($db))->find(1);
    $usedResult=http($admin,['step'=>'update','name'=>'C01 used renamed','description'=>'C01 used description','max_hours'=>1]+array_intersect_key($used,fields('XX')),'device_types.php?id=1');
    check($usedResult->code===$used['code'] && $usedResult->name==='C01 used renamed' && $usedResult->description==='C01 used description' && $usedResult->device_count>0,'used type can edit other fields with same code');
    check(snapshot('transactions')===$history,'max_hours never rewrites history');
    // Validate then a new device/deletion: update must re-read, never trust validate.
    http($admin,['step'=>'validate']+fields('ZB','C01 pending'));
    $db->exec("INSERT INTO devices(code,device_type_id,name,description) VALUES ('ZA0001',21,'C01 temporary','')");
    http($admin,['step'=>'update']+fields('ZB','C01 pending'),status:409,field:'code');
    $db->exec("DELETE FROM devices WHERE code='ZA0001'");
    foreach (['ZC','ZD'] as $c) $db->prepare('INSERT INTO device_types(code,name,max_hours,description) VALUES (?,?,8,\'\')')->execute([$c,'C01 '.$c]);
    $ids=$db->query("SELECT code,id FROM device_types WHERE code IN ('ZC','ZD')")->fetchAll(PDO::FETCH_KEY_PAIR);
    http($admin,['step'=>'validate']+fields('ZE','C01 deleted'),'device_types.php?id='.$ids['ZD']);
    $db->exec('DELETE FROM device_types WHERE id='.(int)$ids['ZD']);
    http($admin,['step'=>'update']+fields('ZE','C01 deleted'),'device_types.php?id='.$ids['ZD'],status:404);
    // Validation is not a reservation: a later duplicate is checked again on update.
    http($admin,['step'=>'validate']+fields('ZE','C01 duplicate changed'));
    $db->prepare("UPDATE device_types SET name='C01 duplicate changed' WHERE id=?")->execute([$ids['ZC']]);
    http($admin,['step'=>'update']+fields('ZE','C01 duplicate changed'),status:422,field:'name');
    // Both writer-first and C01-first, for insert AND transfer. Actual separate processes/connections.
    foreach ([false,true] as $transfer) foreach ([true,false] as $writerFirst) {
        $db->exec("UPDATE device_types SET code='ZA', name='C01 empty' WHERE id=21");
        if ($transfer) $db->prepare("INSERT INTO devices(code,device_type_id,name,description) VALUES ('ZC0001',?,'C01 transfer','')")->execute([$ids['ZC']]);
        $device=$transfer?(int)$db->lastInsertId():null;
        $writer=['action'=>'writer','id'=>21,'code'=>'ZA0001'];
        if($transfer) $writer+=['source'=>(int)$ids['ZC'],'device'=>$device];
        $edit=['action'=>'edit','id'=>21,'data'=>fields('ZB','C01 changed')];
        if ($writerFirst) {
            $w=worker($writer); expectLine($w,'LOCKED'); $e=worker($edit); waiting($e); release($w);
            check(finished($w)['status']===200 && finished($e)['status']===409,'writer-first blocks code change');
        } else {
            $e=worker($edit+['barrier'=>'parent']); expectLine($e,'LOCKED'); $w=worker($writer); waiting($w); release($e);
            check(finished($e)['status']===200,'C01-first changes code'); expectLine($w,'LOCKED'); release($w);
            check(finished($w)['status']===422,'writer re-reads prefix after waiting');
        }
        check((int)$db->query('SELECT COUNT(*) FROM devices d JOIN device_types t ON t.id=d.device_type_id WHERE LEFT(d.code,2)<>t.code')->fetchColumn()===0,'no prefix mismatch or partial transfer');
        $db->exec("DELETE FROM devices WHERE code IN ('ZA0001','ZC0001')");
    }
    // Unique race: both updates have passed duplicate SELECT before either writes.
    foreach (['code','name'] as $field) {
        $db->exec("UPDATE device_types SET code='ZA',name='C01 A' WHERE id=21");
        $db->prepare("UPDATE device_types SET code='ZC',name='C01 B' WHERE id=?")->execute([$ids['ZC']]);
        $a=worker(['action'=>'edit','id'=>21,'data'=>fields('ZE','C01 winner'),'barrier'=>'unique']);
        $b=worker(['action'=>'edit','id'=>(int)$ids['ZC'],'data'=>fields($field==='code'?'ZE':'ZF',$field==='code'?'C01 other':'c01 winner'),'barrier'=>'unique']);
        expectLine($a,'READY'); expectLine($b,'READY'); release($a); check(finished($a)['status']===200,'unique winner committed'); release($b);
        $loser=finished($b); check($loser['status']===422 && in_array($field,$loser['duplicates'],true),'unique loser field/rollback');
        $row=(new DeviceTypeModel($db))->find((int)$ids['ZC']); check($row['code']==='ZC' && $row['name']==='C01 B','unique failure no partial update');
    }
    // Two authenticated HTTP requests overlap behind a table barrier (no bypass endpoint).
    $db->exec("UPDATE device_types SET code='ZA',name='C01 HTTP A' WHERE id=21");
    $db->prepare("UPDATE device_types SET code='ZC',name='C01 HTTP B' WHERE id=?")->execute([$ids['ZC']]);
    $secondAdmin = sessionFor('admin001');
    $multi = curl_multi_init(); $handles = [];
    foreach ([[$admin, 8000, 21, 'C01 HTTP winner'], [$secondAdmin, 18000, (int)$ids['ZC'], 'C01 HTTP other']] as [$session,$port,$id,$name]) {
        $ch = curl_init("http://127.0.0.1:$port/app/controller/device_types.php?id=$id");
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CUSTOMREQUEST=>'PUT',CURLOPT_COOKIEFILE=>$session['jar'],
            CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-CSRF-Token: '.$session['token']],CURLOPT_TIMEOUT=>10,CURLOPT_NOPROXY=>'*',
            CURLOPT_POSTFIELDS=>json_encode(['step'=>'update']+fields('ZH',$name),JSON_THROW_ON_ERROR)]);
        $handles[]=$ch; curl_multi_add_handle($multi,$ch);
    }
    $db->exec('LOCK TABLES device_types READ');
    try {
        $deadline=microtime(true)+4;
        do {
            curl_multi_exec($multi,$running); curl_multi_select($multi,0.01);
            $pending=array_filter($db->query('SHOW FULL PROCESSLIST')->fetchAll(),fn($r)=>$r['db']==='final_course_c01' && str_starts_with($r['Info']??'','SELECT code FROM device_types'));
        } while(count($pending)<2 && $running && microtime(true)<$deadline);
        check(count($pending)===2,'two authenticated PUTs reached DB barrier concurrently');
    } finally { $db->exec('UNLOCK TABLES'); }
    do { curl_multi_exec($multi,$running); if($running) curl_multi_select($multi,0.01); } while($running);
    $statuses=[];
    foreach($handles as $ch) {
        $response=json_decode(curl_multi_getcontent($ch),true,flags:JSON_THROW_ON_ERROR);
        $statuses[]=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
        check(!preg_match('/SQLSTATE|uq_device_types|Stack trace/',curl_multi_getcontent($ch)),'HTTP race safe envelope');
        if($response['code']===422) check(isset($response['errors']['code']),'HTTP unique field');
        curl_multi_remove_handle($multi,$ch);
    }
    sort($statuses); check($statuses===[200,422],'two HTTP PUTs: one winner / one duplicate');
    check((int)$db->query("SELECT COUNT(*) FROM device_types WHERE code='ZH'")->fetchColumn()===1,'HTTP race only one stored code');

    // Timeout rollback using a real model connection.
    $db->beginTransaction(); $db->query('SELECT id FROM device_types WHERE id=21 FOR UPDATE');
    $other=new PDO(getenv('NO1_TEST_DSN'),getenv('NO1_TEST_USER')?:'root',getenv('NO1_TEST_PASS')?:'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $other->exec('SET innodb_lock_wait_timeout=1');
    check((new DeviceTypeModel($other))->update(21,fields('ZG'))['status']===409 && !$other->inTransaction(),'timeout rolled back safely'); $db->rollBack();
    $rowBefore = (new DeviceTypeModel($db))->find(21);
    $other->setAttribute(PDO::ATTR_STATEMENT_CLASS,[BarrierStatement::class,['fault']]);
    try { (new DeviceTypeModel($other))->update(21,fields('ZI','C01 fault')); throw new LogicException('Expected injected fault'); }
    catch (RuntimeException $error) { check($error->getMessage()==='Injected after UPDATE' && !$other->inTransaction(),'unexpected write error rolls back'); }
    check((new DeviceTypeModel($db))->find(21)===$rowBefore,'post-write fault leaves no partial update');
    $detail=http($admin,path:'device_types.php?id=21',method:'GET');
    $list=http($admin,path:'device_types.php?q='.$detail->code,method:'GET'); check($list->items[0]==$detail,'list reflects update');
    $options=http($admin,path:'device_type_options.php',method:'GET'); check(count(array_filter($options->items,fn($r)=>$r->id===21 && $r->max_hours===$detail->max_hours && $r->code===$detail->code))===1,'options reflect update');
} finally {
    foreach ($workers as [$p,$pipes]) { proc_terminate($p); foreach($pipes as $pipe) fclose($pipe); proc_close($p); }
    if ($db->inTransaction()) $db->rollBack();
    $db->exec("DELETE FROM devices WHERE name IN ('C01 fixture','C01 temporary','C01 transfer')");
    if(isset($ids)) foreach($ids as $id) $db->prepare('DELETE FROM device_types WHERE id=?')->execute([$id]);
    foreach ($before as $row) {
        $db->prepare('UPDATE device_types SET code=?,name=?,max_hours=?,description=?,updated=?,created=? WHERE id=?')->execute([$row['code'],$row['name'],$row['max_hours'],$row['description'],$row['updated'],$row['created'],$row['id']]);
    }
    foreach ($cookies as $file) if(is_file($file)) unlink($file);
}
check(snapshot('device_types')===$before && snapshot('transactions')===$history,'restored seed/history');
echo "PASS: $checks assertions; HTTP/DB, 4 lock-order races, 2 UNIQUE races. B03 writer is DB fixture, NOT endpoint acceptance.\n";
