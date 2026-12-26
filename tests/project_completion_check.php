<?php
declare(strict_types=1);
// CLI ONLY. Write to a newly provisioned project audit database/API copy, never development.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = realpath($argv[1] ?? '') ?: throw new RuntimeException('Pass disposable API copy');
$dsn = getenv('NO1_PROJECT_TEST_DSN') ?: throw new RuntimeException('Explicit NO1_PROJECT_TEST_DSN required');
$base = getenv('NO1_PROJECT_TEST_URL') ?: throw new RuntimeException('Explicit NO1_PROJECT_TEST_URL required');
if (!preg_match('~^http://127\.0\.0\.1:[0-9]+/app/controller/$~D', $base) || $root === realpath(__DIR__.'/../final-api')) throw new RuntimeException('Disposable local API only');
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../final-api/app', FilesystemIterator::SKIP_DOTS)) as $f) {
    if (!$f->isFile() || $f->getExtension() !== 'php') continue;
    $relative = substr($f->getRealPath(), strlen(realpath(__DIR__.'/../final-api'))+1);
    if (str_replace('\\','/',$relative)==='app/common/db.php') continue;
    if (!is_file($root.'/'.$relative) || hash_file('sha256',$f->getPathname())!==hash_file('sha256',$root.'/'.$relative)) throw new RuntimeException('Sync API source: '.$relative);
}
require_once $root.'/app/common/db.php';
require_once $root.'/app/controller/my_profile.php';
require_once $root.'/app/model/dashboard.php';
$db = new PDO($dsn, getenv('NO1_PROJECT_TEST_USER') ?: 'root', getenv('NO1_PROJECT_TEST_PASS') ?: '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$identity='SELECT DATABASE(),@@hostname,@@port';
if ($db->query($identity)->fetch(PDO::FETCH_NUM)!==db()->query($identity)->fetch(PDO::FETCH_NUM) || $db->query('SELECT DATABASE()')->fetchColumn()!=='final_course_project_bb') throw new RuntimeException('Wrong DB');
$db->exec("SET time_zone='+07:00'");
$checks=0;
function check(bool $ok,string $label):void { global $checks; if(!$ok) throw new RuntimeException('FAIL '.$label); $checks++; }
function request(string $path,array &$s=[],mixed $body=null,?string $type=null,string $method='GET'):array {
    global $base;
    $h=curl_init($base.$path);$headers=['Expect:'];if($type)$headers[]='Content-Type: '.$type;if(isset($s['token']))$headers[]='X-CSRF-Token: '.$s['token'];
    curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>15,CURLOPT_NOPROXY=>'*',CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers,CURLOPT_COOKIE=>$s['cookie']??'']);
    if($body!==null)curl_setopt($h,CURLOPT_POSTFIELDS,$body);
    $raw=curl_exec($h);if($raw===false)throw new RuntimeException(curl_error($h));$status=curl_getinfo($h,CURLINFO_RESPONSE_CODE);$head=substr($raw,0,curl_getinfo($h,CURLINFO_HEADER_SIZE));$rawBody=substr($raw,curl_getinfo($h,CURLINFO_HEADER_SIZE));
    if(preg_match('/^Set-Cookie:\s*([^;\r\n]+)/mi',$head,$m))$s['cookie']=$m[1];
    if($method==='OPTIONS')return[$status,null,$head];
    $j=json_decode($rawBody,true,flags:JSON_THROW_ON_ERROR);check($j['code']===$status && $j['success']===($status<300) && isset($j['message']) && array_key_exists('data',$j),'JSON envelope');
    check(!preg_match('/SQLSTATE|Stack trace|PDOException|password_hash|activation_token/', $rawBody),'no secrets/SQL leak');
    return [$status,$j,$head];
}
function session(array &$s):void {[$code,$r]=request('session.php',$s);check($code===200,'session');$s['token']=$r['data']['csrf_token']; }
function login(string $email,string $password):array {$s=[];session($s);[$status]=request('login.php',$s,json_encode(['login'=>$email,'password'=>$password]),'application/json','POST');check($status===200,'login');session($s);return $s;}
function expect(int $status,array $r):array {check($r[0]===$status,'HTTP '.$status.' actual '.$r[0]);return $r[1]['data']??[];}
function query(string $sql,array $params=[]):mixed {global $db;$s=$db->prepare($sql);$s->execute($params);return $s;}
$before=$db->query('SELECT COUNT(*) FROM users')->fetchColumn();$tag=bin2hex(random_bytes(7));$email='project-audit-'.$tag.'@example.invalid';$ids=[];$deviceIds=[];$files=[];$tmp=tempnam(sys_get_temp_dir(),'profile-test-');
file_put_contents($tmp,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aXhQAAAAASUVORK5CYII='));
try {
    query('INSERT INTO users(email,password,name,introduction,status) VALUES(?,?,?,?,1)',[$email,password_hash('Profile123',PASSWORD_DEFAULT),'Audit profile','Original']);$id=(int)$db->lastInsertId();$ids[]=$id;
    $guest=[];session($guest);$admin=login('admin001','AdminDemo123');$user=login($email,'Profile123');
    // HTTP visibility marker proves this API sees this fresh row, before mutating anything else.
    check(expect(200,request('my_profile.php',$user))['id']===$id,'API copy exact DB marker');
    foreach(['my_profile.php','dashboard.php'] as $path){expect(403,request($path,$guest));expect(405,request($path,$user,null,null,'DELETE'));expect(204,request($path,$guest,null,null,'OPTIONS'));}
    expect(403,request('my_profile.php',$admin));expect(403,request('dashboard.php',$user));
    expect(422,request('my_profile.php?id=1',$user));expect(422,request('dashboard.php?date=2020-01-01',$admin));
    $bad=$user;$bad['token']='bad';expect(403,request('my_profile.php',$bad,['name'=>'Injected'],null,'POST'));
    expect(415,request('my_profile.php',$user,'{}','application/json','POST'));
    expect(422,request('my_profile.php',$user,['name'=>'Good','id'=>'1'],null,'POST'));
    foreach([['name'=>''],['name'=>str_repeat('😀',51)],['name'=>'OK','introduction'=>str_repeat('x',1001)],['name[]'=>'bad']] as $badInput)expect(422,request('my_profile.php',$user,$badInput,null,'POST'));
    $data=expect(200,request('my_profile.php',$user,['name'=>str_repeat('😀',50),'introduction'=>str_repeat('á',1000)],null,'POST'));
    check($data['profile']['name']===str_repeat('😀',50)&&mb_strlen($data['profile']['introduction'])===1000,'Unicode exact bounds');
    check(query('SELECT name FROM users WHERE id=?',[$id])->fetchColumn()===$data['profile']['name'],'DB update persisted');
    foreach(['email'=>'other@example.invalid','status'=>'2','avatar'=>'seed-user-01.png'] as $k=>$v)expect(422,request('my_profile.php',$user,['name'=>'OK',$k=>$v],null,'POST'));
    $data=expect(200,request('my_profile.php',$user,['name'=>'Updated profile','introduction'=>"Hello\r\nthere",'avatar'=>new CURLFile($tmp,'image/png','avatar.png')],null,'POST'));
    $first=$data['profile']['avatar'];$files[]=$first;check(is_file($root.'/web/avatar/'.$first),'new avatar file stored');
    $data=expect(200,request('my_profile.php',$user,['name'=>'Updated profile','introduction'=>'No new file'],null,'POST'));check($data['profile']['avatar']===$first,'no file keeps old');
    $data=expect(200,request('my_profile.php',$user,['name'=>'Updated again','avatar'=>new CURLFile($tmp,'image/png','avatar.png')],null,'POST'));$second=$data['profile']['avatar'];$files[]=$second;
    check($second!==$first&&!is_file($root.'/web/avatar/'.$first)&&is_file($root.'/web/avatar/'.$second),'replace deletes generated unreferenced old only');
    [, $s]=request('session.php',$user);check($s['data']['account']['name']==='Updated again'&&$s['data']['account']['avatar']===$second,'session/header reflects profile');
    $passwords=['current_password'=>'Profile123','password'=>'Changed123','password_confirmation'=>'Changed123'];
    foreach([['current_password'=>'wrong'],['password'=>'short','password_confirmation'=>'short'],['password'=>'NoDigitsHere','password_confirmation'=>'NoDigitsHere'],['password'=>'Profile123','password_confirmation'=>'Profile123'],['password_confirmation'=>'Mismatch1'],['user_id'=>1]] as $patch)expect(422,request('change_password.php',$user,json_encode(array_replace($passwords,$patch)),'application/json','POST'));
    $oldCookie=$user['cookie'];$oldToken=$user['token'];expect(200,request('change_password.php',$user,json_encode($passwords),'application/json','POST'));
    check($user['cookie']!==$oldCookie,'password success rotates session ID');session($user);check($user['token']!==$oldToken,'password success rotates CSRF');
    check(password_verify('Changed123',query('SELECT password FROM users WHERE id=?',[$id])->fetchColumn()),'new hash saved');
    $old=[];session($old);expect(403,request('login.php',$old,json_encode(['login'=>$email,'password'=>'Profile123']),'application/json','POST'));$new=login($email,'Changed123');
    query('UPDATE users SET status=2 WHERE id=?',[$id]);expect(403,request('my_profile.php',$new));query('UPDATE users SET status=1 WHERE id=?',[$id]);
    if (getenv('NO1_PROJECT_CHECK_413') === '1') {
        expect(413,request('my_profile.php',$user,str_repeat('x',12*1024*1024+1),'multipart/form-data; boundary=ProjectBoundary','POST'));
    }
    // Dashboard expected values derived independently from SQL; not hardcoded seed counts.
    $counts=expect(200,request('dashboard.php',$admin));
    foreach(['available_devices'=>'SELECT COUNT(*) FROM devices WHERE available_flag=1','broken_devices'=>'SELECT COUNT(*) FROM devices WHERE available_flag=0','borrowed'=>'SELECT COUNT(*) FROM transactions WHERE returned_date IS NULL','overdue'=>'SELECT COUNT(*) FROM transactions WHERE returned_date IS NULL AND end_transaction_plan<NOW()','borrowed_today'=>'SELECT COUNT(*) FROM transactions WHERE DATE(created)=CURDATE()'] as $key=>$sql)check($counts[$key]===(int)$db->query($sql)->fetchColumn(),'dashboard '.$key.' equals DB');
    check(count($counts['items'])<=5,'top5 limit');$previous='';foreach($counts['items'] as $item){check($item['end_transaction_plan']>=$previous&&$item['overdue_seconds']>0,'overdue oldest first +seconds');$previous=$item['end_transaction_plan'];}
    $unicode = str_repeat('😀',30).'a1';
    $unicodeHash = user_hash_password($unicode);
    check(password_verify($unicode,$unicodeHash) && !password_verify(substr($unicode,0,-1).'2',$unicodeHash),'32 Unicode password preserved past bcrypt72bytes');
    $unicodeInput=['current_password'=>'Changed123','password'=>$unicode,'password_confirmation'=>$unicode];
    expect(200,request('change_password.php',$user,json_encode($unicodeInput),'application/json','POST'));session($user);
    $unicodeSession=login($email,$unicode);expect(200,request('my_profile.php',$unicodeSession));
    // Actual empty/top5/exact-boundary fixtures use a new user/devices only.
    $db->exec('SET timestamp=1');$empty=(new DashboardModel($db))->today();check($empty['overdue']===0 && $empty['items']===[],'empty overdue state is real SQL, not hardcoded UI');
    $db->exec('SET timestamp=1798282800');$now=$db->query('SELECT NOW()')->fetchColumn();
    $type=$db->query('SELECT id,code FROM device_types ORDER BY id LIMIT 1')->fetch();$room=(int)$db->query('SELECT id FROM classrooms ORDER BY id LIMIT 1')->fetchColumn();$boundaryId=0;
    for($i=0;$i<7;$i++){
        do{$code=$type['code'].strtoupper(substr(bin2hex(random_bytes(3)),0,4));}while(query('SELECT 1 FROM devices WHERE code=?',[$code])->fetchColumn());
        query('INSERT INTO devices(code,device_type_id,name,description) VALUES(?,?,?,?)',[$code,$type['id'],'Project dashboard '.$tag,'Owned fixture']);$device=(int)$db->lastInsertId();$deviceIds[]=$device;
        $end=$i===6?$now:date('Y-m-d H:i:s',strtotime($now)-($i+1)*3600);
        query('INSERT INTO transactions(device_id,user_id,classroom_id,start_transaction_plan,end_transaction_plan,borrow_note) VALUES(?,?,?,?,?,?)',[$device,$id,$room,date('Y-m-d H:i:s',strtotime($end)-3600),$end,'Owned dashboard fixture']);
        if($i===6)$boundaryId=(int)$db->lastInsertId();
    }
    $dashboard=(new DashboardModel($db))->today();check($dashboard['as_of']===$now,'dashboard SQL clock UTC+7');
    check(count($dashboard['items'])===5,'more than5 overdue is limited to exactly5');
    check(!in_array($boundaryId,array_column($dashboard['items'],'transaction_id'),true),'end exactly NOW is not overdue');
    query('UPDATE transactions SET returned_date=NOW() WHERE user_id=?',[$id]);
    $returned=(new DashboardModel($db))->today();check($returned['borrowed']===$dashboard['borrowed']-7 && $returned['overdue']===$dashboard['overdue']-6,'return removes actual open/overdue counts, including exact boundary');
    $db->exec('SET timestamp=0');
    echo "PASS: $checks project profile/password/dashboard HTTP+PDO checks.\n";
} finally {
    $db->exec('SET timestamp=0');
    foreach($ids as $ownedId)query('DELETE FROM transactions WHERE user_id=?',[$ownedId]);
    foreach($deviceIds as $device)query('DELETE FROM devices WHERE id=? AND description=?',[$device,'Owned fixture']);
    foreach($ids as $id)query('DELETE FROM users WHERE id=? AND email=?',[$id,$email]);
    foreach($files as $f)if(register_avatar_is_deletable($f)&&is_file($root.'/web/avatar/'.$f))unlink($root.'/web/avatar/'.$f);
    unlink($tmp);check($db->query('SELECT COUNT(*) FROM users')->fetchColumn()===$before,'owned rows cleaned');
}
