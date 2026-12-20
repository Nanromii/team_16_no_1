<?php
declare(strict_types=1);
// CLI-only HTTP + real PDO checks. Refuses anything except the dedicated disposable DB.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../final-api/app/controller/user_devices.php';
$dsn = getenv('NO1_TEST_DSN') ?: '';
$base = rtrim(getenv('NO1_TEST_API_URL') ?: '', '/');
if (!preg_match('/\Amysql:host=127\.0\.0\.1;port=\d+;dbname=final_course_t4_c02;charset=utf8mb4\z/', $dsn)
    || !preg_match('~\Ahttp://127\.0\.0\.1:\d+/app/controller\z~', $base)) {
    throw new RuntimeException('Set explicit disposable NO1_TEST_DSN (final_course_t4_c02) and NO1_TEST_API_URL.');
}
$db = auth_prepare_db(new PDO($dsn, getenv('NO1_TEST_USER') ?: 'root', getenv('NO1_TEST_PASS') ?: '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_STRINGIFY_FETCHES => false,
]));
$checks = 0;
$jars = [];
function check(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException('FAIL: ' . $label);
    $checks++;
}
function jar(): string {
    global $jars;
    return $jars[] = tempnam(sys_get_temp_dir(), 'no16-cookie-');
}
function request(string $jar, string $path = 'user_devices.php', string $method = 'GET', ?array $body = null, ?string $token = null): array {
    global $base;
    $h = curl_init($base . '/' . $path);
    $headers = ['Accept: application/json'];
    if ($body !== null) $headers[] = 'Content-Type: application/json';
    if ($token !== null) $headers[] = 'X-CSRF-Token: ' . $token;
    curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 15,
        CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar, CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers, CURLOPT_NOPROXY => '*']);
    if ($body !== null) curl_setopt($h, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
    $raw = curl_exec($h);
    if ($raw === false) throw new RuntimeException('HTTP transport failed');
    $status = curl_getinfo($h, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($h, CURLINFO_HEADER_SIZE);
    $head = substr($raw, 0, $headerSize);
    $text = substr($raw, $headerSize);
    unset($h); // Flush cookie jar before the next request.
    if ($status === 204) return ['status' => $status, 'data' => null, 'head' => $head, 'text' => $text];
    $json = json_decode($text, true, 512, JSON_THROW_ON_ERROR);
    check($json['code'] === $status && $json['success'] === ($status < 400)
        && str_contains($head, 'Cache-Control: no-store') && preg_match('/"errors"\s*:\s*\{/', $text) === 1, 'HTTP envelope/cache/types');
    if ($status >= 400) check(!preg_match('~SQLSTATE|Stack trace|[A-Z]:[\\\\/]|SELECT .* FROM~i', $text), 'safe error');
    return ['status' => $status, 'data' => $json['data'], 'head' => $head, 'text' => $text];
}
function login(string $login): string {
    $j = jar();
    $session = request($j, 'session.php')['data'];
    check(request($j, 'login.php', 'POST', ['login' => $login,
        'password' => $login === 'admin001' ? 'AdminDemo123' : 'UserDemo123'], $session['csrf_token'])['status'] === 200, 'real A02 login');
    return $j;
}
function get(string $j, array $query = [], int $expected = 200): array {
    $response = request($j, 'user_devices.php' . ($query ? '?' . http_build_query($query) : ''));
    check($response['status'] === $expected, 'GET expected status ' . $expected . ' ' . json_encode($query));
    return $response['data'] ?? [];
}
function privacy(array $item, int $viewer): void {
    global $db;
    check(array_keys($item) === ['id','code','name','description','device_type','image','loan_status','is_mine','current_transaction_id'], 'exact public device keys');
    check(is_int($item['id']) && is_bool($item['is_mine']) && is_string($item['description']), 'public scalar types');
    check(array_keys($item['device_type']) === ['id','code','name','max_hours']
        && is_int($item['device_type']['id']) && is_int($item['device_type']['max_hours']), 'public type shape/numbers');
    if ($item['image'] !== null) check(array_keys($item['image']) === ['id','file_name','sort_order']
        && is_int($item['image']['id']) && is_int($item['image']['sort_order'])
        && preg_match('/\A[a-zA-Z0-9_-]+\.(png|jpe?g|gif)\z/i', $item['image']['file_name']) === 1, 'public image metadata');
    $loan = $db->query('SELECT id,user_id FROM transactions WHERE returned_date IS NULL AND device_id=' . $item['id'])->fetch();
    $mine = $loan !== false && $loan['user_id'] === $viewer;
    check($item['loan_status'] === ($loan ? 'borrowed' : 'free') && $item['is_mine'] === $mine
        && $item['current_transaction_id'] === ($mine ? $loan['id'] : null), 'ownership/open-only privacy');
    $json = json_encode($item);
    check(!preg_match('/email|user_id|borrow_note|return_note|password|token|open_device_id|created|updated|PRIVATE_MARKER/', $json), 'no private fields or borrower markers anywhere');
}
function snapshot(): array {
    global $db;
    $out = [];
    foreach (['devices','device_images','transactions','transaction_images','users','device_types','classrooms'] as $table) {
        $out[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY id')->fetchAll();
    }
    return $out;
}
$original23 = $db->query('SELECT * FROM devices WHERE id=23')->fetch();
$originalImages = $db->query('SELECT * FROM device_images WHERE device_id IN (22,23)')->fetchAll();
$originalUser2 = $db->query('SELECT name,email,updated FROM users WHERE id=2')->fetch();
$originalUser18 = $db->query('SELECT status,updated FROM users WHERE id=18')->fetch();
$fixtureTransaction = $fixtureUser = null;
try {
    check((int) $db->query('SELECT COUNT(*) FROM devices')->fetchColumn() === 24, 'fresh seed 24 devices');
    check((int) $db->query('SELECT COUNT(*) FROM devices WHERE available_flag=1')->fetchColumn() === 23, '23 available');
    check((int) $db->query('SELECT COUNT(*) FROM transactions WHERE returned_date IS NULL')->fetchColumn() === 2, '2 open loans');
    check((int) $db->query('SELECT COUNT(*) FROM devices d WHERE available_flag=1 AND NOT EXISTS(SELECT 1 FROM transactions t WHERE t.device_id=d.id AND returned_date IS NULL)')->fetchColumn() === 21, '21 available free');
    $guest = jar(); $admin = login('admin001'); $u1 = login('user01@example.invalid'); $u2 = login('user02@example.invalid'); $u3 = login('user03@example.invalid');
    foreach ([$guest, $admin] as $j) foreach ([[], ['id'=>'1'], ['available_flag'=>'0'], ['id'=>['1']]] as $q) get($j, $q, 403);
    foreach (['user19@example.invalid','user20@example.invalid'] as $account) {
        $j = jar(); $token = request($j, 'session.php')['data']['csrf_token'];
        check(request($j, 'login.php', 'POST', ['login'=>$account,'password'=>'UserDemo123'], $token)['status'] === 403, 'inactive seed login denied');
        get($j, [], 403); get($j, ['id'=>'1'], 403);
    }
    foreach ([$u1=>1,$u2=>2,$u3=>3] as $j=>$viewer) {
        $all = [];
        foreach ([1,2,3] as $page) {
            $data = get($j, ['page'=>(string)$page]);
            check($data['pagination'] === ['page'=>$page,'per_page'=>10,'total'=>23,'total_pages'=>3], 'pagination defaults/numbers');
            foreach ($data['items'] as $index=>$item) { privacy($item,$viewer); $all[]=$item['id']; check(($page-1)*10+$index+1 === count($all), 'STT'); }
        }
        check($all === range(23,1), 'DESC no hidden broken device');
        foreach ([1,2,3] as $id) privacy(get($j,['id'=>(string)$id]),$viewer);
        $mine = get($j,['mine'=>'1']);
        check(array_column($mine['items'],'id') === ($viewer===3 ? [] : [$viewer]), 'mine excludes returned history');
    }
    $beforeReads = snapshot();
    foreach ([10,20] as $size) foreach ([1,2,3,1000000] as $page) {
        $data=get($u1,['page'=>(string)$page,'per_page'=>(string)$size]);
        check(array_column($data['items'],'id')===array_slice(range(23,1),($page-1)*$size,$size)
            && $data['pagination']===['page'=>$page,'per_page'=>$size,'total'=>23,'total_pages'=>(int)ceil(23/$size)], 'page size/end/beyond');
    }
    foreach (['','  ','mc0001','Máy chiếu','quan hệ','%', '_','!',str_repeat('ế',100)] as $q) {
        $d=get($u1,['q'=>$q,'per_page'=>'20']);
        $expected = match(trim($q)) { '', 'quan hệ'=>23, 'mc0001'=>1, 'Máy chiếu'=>2, default=>0 };
        check($d['pagination']['total']===$expected, 'q code/name/description/UTF8/literals/100');
    }
    foreach ([[],['free'],['borrowed'],['free','borrowed'],['borrowed','borrowed']] as $statuses) {
        foreach (['','0','1'] as $mine) foreach (['','MC0001','Laptop','not-found'] as $q) {
            $query=['loan_statuses'=>$statuses,'mine'=>$mine,'q'=>$q,'per_page'=>'20'];
            $d=get($u1,$query); $expected=[];
            for($id=23;$id>=1;$id--) {
                $borrowed=$id<=2;
                $statusOk=count(array_unique($statuses))!==1 || ($statuses[0]==='borrowed')===$borrowed;
                $qOk=$q==='' || ($q==='MC0001' && $id===1) || ($q==='Laptop' && in_array($id,[2,22],true));
                if($statusOk && $qOk && ($mine!=='1' || $id===1)) $expected[]=$id;
            }
            check($d['pagination']['total']===count($expected) && array_column($d['items'],'id')===array_slice($expected,0,20), 'all filter combinations AND');
        }
    }
    foreach ([['available_flag'=>'0'],['available_flags'=>['0','1']],['user_id'=>'2'],['role'=>'user'],['is_mine'=>'1'],['current_transaction_id'=>'2'],['extra'=>'1'],
        ['q'=>['x']],['q'=>str_repeat('ế',101)],['q'=>"\xFF"],['loan_statuses'=>'free'],['loan_statuses'=>[['free']]],['loan_statuses'=>['unknown']],['loan_statuses'=>['']],
        ['mine'=>'false'],['mine'=>'2'],['mine'=>['1']],['page'=>'0'],['page'=>'01'],['page'=>'1.5'],['page'=>'1000001'],['page'=>['1']],
        ['per_page'=>'5'],['per_page'=>'100'],['per_page'=>['10']],['id'=>''],['id'=>['1']],['id'=>'0'],['id'=>'1.0'],['id'=>'1','q'=>''],['id'=>'1','mine'=>'0']] as $q) get($u1,$q,422);
    get($u1,['id'=>'24'],404); get($u1,['id'=>'999999'],404);
    check(request($u1,'user_devices.php?q=%FF')['status']===422,'invalid UTF8 over real HTTP');
    foreach (['POST','PUT','DELETE','PATCH'] as $method) {
        $r=request($u1,'user_devices.php',$method);
        check($r['status']===405 && str_contains($r['head'],'Allow: GET'),'unsupported write 405 without CSRF');
    }
    $options=request($guest,'user_devices.php','OPTIONS');
    check($options['status']===204 && $options['text']==='', 'starter OPTIONS');
    foreach (['classrooms.php','device_types.php','device_type_options.php'] as $endpoint) check(request($u1,$endpoint)['status']===403,'User cannot access Admin API');
    check(snapshot()===$beforeReads,'all GET/invalid/method requests made no business changes');
    // Committed SQL fixtures below are NOT borrow/return endpoint tests.
    $db->exec("UPDATE users SET name='PRIVATE_MARKER_NAME',email='PRIVATE_MARKER_EMAIL@example.invalid' WHERE id=2");
    privacy(get($u1,['id'=>'2']),1);
    foreach ([1,2,3] as $page) {
        $response=request($u1,'user_devices.php?page='.$page);
        check(!str_contains($response['text'],'PRIVATE_MARKER'), 'full list JSON never includes borrower markers');
        foreach($response['data']['items'] as $item) privacy($item,1);
    }
    $db->exec("UPDATE devices SET name='Mẫu literal 10%_!',description='Mô tả riêng biệt Unicode độc lập' WHERE id=23");
    $db->exec('UPDATE device_images SET sort_order=6 WHERE device_id=23');
    $db->exec("INSERT INTO device_images(device_id,file_name,sort_order) VALUES(23,'later.png',5),(23,'first.png',3)");
    foreach(['%','_','!','%_!','độc lập'] as $q) check(array_column(get($u1,['q'=>$q])['items'],'id')===[23],'literal/description fixture search');
    $item=get($u1,['id'=>'23']); check($item['image']['file_name']==='first.png' && $item['image']['sort_order']===3,'first image ordered deterministically, not sort=1');
    $db->exec("UPDATE device_images SET file_name='../PRIVATE_MARKER.png' WHERE device_id=23 AND sort_order=3");
    check(get($u1,['id'=>'23'])['image']===null,'unsafe image basename never leaks path');
    $db->exec('DELETE FROM device_images WHERE device_id=22'); check(get($u1,['id'=>'22'])['image']===null,'missing image null');
    $db->exec("INSERT INTO transactions(device_id,user_id,classroom_id,start_transaction_plan,end_transaction_plan,borrow_note) VALUES(23,3,1,'2020-01-01 01:00:00','2020-01-01 02:00:00','PRIVATE_MARKER_NOTE')");
    $fixtureTransaction=(int)$db->lastInsertId();
    privacy(get($u1,['id'=>'23']),1); privacy(get($u3,['id'=>'23']),3);
    check(get($u3,['mine'=>'1'])['items'][0]['current_transaction_id']===$fixtureTransaction,'SQL open fixture read again');
    check(get($u1)['pagination']['total']===23,'extra images/history never multiply count');
    $db->exec('UPDATE transactions SET returned_date=NOW() WHERE id='.$fixtureTransaction);
    check(get($u3,['mine'=>'1'])['pagination']['total']===0 && get($u1,['id'=>'23'])['loan_status']==='free','returned_date re-read, old history is not mine');
    $db->exec('DELETE FROM transactions WHERE id='.$fixtureTransaction); $fixtureTransaction=null;
    // Revocation after successful real login: status0, status2 and deletion, list AND detail.
    foreach([0,2] as $status) {
        foreach ([[], ['id'=>'1']] as $mode) {
            $j=login('user18@example.invalid'); $db->exec('UPDATE users SET status='.$status.' WHERE id=18');
            get($j,$mode,403);
            $db->exec('UPDATE users SET status=1 WHERE id=18');
        }
    }
    foreach ([[], ['id'=>'1']] as $mode) {
        $db->exec("INSERT INTO users(email,password,name,introduction,status) SELECT 'no16-delete@example.invalid',password,'Temporary no16','',1 FROM users WHERE id=1");
        $fixtureUser=(int)$db->lastInsertId(); $j=login('no16-delete@example.invalid');
        $db->exec('DELETE FROM users WHERE id='.$fixtureUser); $fixtureUser=null;
        get($j,$mode,403);
    }
    echo "PASS: $checks assertions (HTTP/DB/privacy/query/fixture); cleanup follows.\n";
} finally {
    if($fixtureTransaction!==null) $db->exec('DELETE FROM transactions WHERE id='.$fixtureTransaction);
    if($fixtureUser!==null) $db->exec('DELETE FROM users WHERE id='.$fixtureUser);
    $s=$db->prepare('UPDATE devices SET name=?,description=?,updated=? WHERE id=23'); $s->execute([$original23['name'],$original23['description'],$original23['updated']]);
    $db->exec('DELETE FROM device_images WHERE device_id IN (22,23)');
    $s=$db->prepare('INSERT INTO device_images(id,device_id,file_name,sort_order,created) VALUES(?,?,?,?,?)');
    foreach($originalImages as $row) $s->execute(array_values($row));
    $s=$db->prepare('UPDATE users SET name=?,email=?,updated=? WHERE id=2'); $s->execute(array_values($originalUser2));
    $s=$db->prepare('UPDATE users SET status=?,updated=? WHERE id=18'); $s->execute(array_values($originalUser18));
    foreach($jars as $j) if(is_file($j)) unlink($j);
}
check((int)$db->query('SELECT COUNT(*) FROM devices')->fetchColumn()===24
    && (int)$db->query('SELECT COUNT(*) FROM device_images')->fetchColumn()===24
    && (int)$db->query('SELECT COUNT(*) FROM transactions')->fetchColumn()===21
    && (int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()===21,'fixture cleanup consistent');
echo "PASS FINAL: $checks assertions; fixtures cleaned (login audit changes intentionally retained on test DB).\n";
