<?php
declare(strict_types=1);
// Real HTTP/PDO/upload checks. ONLY a disposable API copy and final_course_t4_c03.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = realpath($argv[1] ?? '');
if (!$root || $root === realpath(__DIR__ . '/../final-api')) throw new RuntimeException('Pass disposable API root.');
require_once "$root/app/common/db.php";
require_once "$root/app/controller/loan_common.php";
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'final_course_t4_c03' || (int)$db->query('SELECT @@port')->fetchColumn() === 3306) throw new RuntimeException('Only disposable loan DB on a non-3306 instance.');
$source = realpath(__DIR__.'/../final-api');
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source.'/app', FilesystemIterator::SKIP_DOTS)) as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') continue;
    $relative=substr($file->getPathname(), strlen($source)+1);
    if (str_replace('\\','/',$relative)==='app/common/db.php') continue;
    if (!is_file("$root/$relative") || hash_file('sha256',"$root/$relative")!==hash_file('sha256',$file->getPathname())) throw new RuntimeException('Sync API copy before regression: '.$relative);
}
$db->exec("SET time_zone='+07:00'");
$dsn = getenv('NO1_TEST_DSN');
if (!$dsn) throw new RuntimeException('Set NO1_TEST_DSN to the disposable API database before running this suite.');
$other = new PDO($dsn, getenv('NO1_TEST_USER') ?: 'root', getenv('NO1_TEST_PASS') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$databaseIdentity = 'SELECT DATABASE(), @@hostname, @@port';
if ($other->query($databaseIdentity)->fetch(PDO::FETCH_NUM) !== $db->query($databaseIdentity)->fetch(PDO::FETCH_NUM)) {
    throw new RuntimeException('NO1_TEST_DSN must point to the same disposable database as the API copy.');
}
$checks=0; $jars=[]; $created=[]; $temps=[];
function check(bool $ok, string $label): void { global $checks; if (!$ok) throw new RuntimeException($label); ++$checks; }
function request(array $session, string $path, ?array $body=null, int $status=200, ?string $field=null, int $port=8000): mixed {
    $ch=curl_init("http://127.0.0.1:$port/app/controller/$path");
    $headers=['Expect:']; if (isset($session['token'])) $headers[]='X-CSRF-Token: '.$session['token'];
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$session['jar']??'',CURLOPT_COOKIEJAR=>$session['jar']??'',CURLOPT_TIMEOUT=>60,CURLOPT_NOPROXY=>'*',CURLOPT_HTTPHEADER=>$headers]);
    if ($body!==null) { curl_setopt($ch,CURLOPT_POST,true); curl_setopt($ch,CURLOPT_POSTFIELDS,$body); }
    $raw=curl_exec($ch); $actual=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
    check($actual===$status,"$path expected $status got $actual: $raw (transport: ".curl_error($ch).')');
    $data=json_decode((string)$raw,false,flags:JSON_THROW_ON_ERROR);
    check($data->code===$status && $data->success===($status<300) && is_object($data->errors),'envelope');
    if ($status>=400) check($data->data===null && !preg_match('/SQLSTATE|PDOException|Stack trace|uq_transactions|[A-Z]:[\\\\\/]/',$raw),'safe error');
    if ($field) check(isset($data->errors->$field),"field $field");
    return $data->data;
}
function login(?string $name): array {
    global $jars;
    $jar=tempnam(sys_get_temp_dir(),'c03-cookie-'); $jars[]=$jar; $s=['jar'=>$jar];
    $s['token']=request($s,'session.php')->csrf_token;
    if ($name) {
        $ch=curl_init('http://127.0.0.1:8000/app/controller/login.php');
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode(['login'=>$name,'password'=>$name==='admin001'?'AdminDemo123':'UserDemo123']),
            CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-CSRF-Token: '.$s['token']],CURLOPT_COOKIEFILE=>$jar,CURLOPT_COOKIEJAR=>$jar,CURLOPT_NOPROXY=>'*']);
        $raw=curl_exec($ch); check(curl_getinfo($ch,CURLINFO_RESPONSE_CODE)===200,'real password login '.$raw); unset($ch); // Flush regenerated cookie BEFORE refreshing token.
        $s['token']=request($s,'session.php')->csrf_token;
    }
    return $s;
}
function image(string $kind='png'): CURLFile {
    global $temps;
    if ($kind==='missing') throw new RuntimeException('Use unset for missing.');
    $path=tempnam(sys_get_temp_dir(),'c03-img-'); $temps[]=$path;
    $png=file_get_contents(__DIR__.'/../database/fixtures/borrow/seed-borrow-01.png');
    if ($png===false) throw new RuntimeException('fixture');
    $content=match($kind) { 'big'=>$png.str_repeat('x',5*1024*1024+1-strlen($png)), 'exact'=>$png.str_repeat('x',5*1024*1024-strlen($png)),
        'fake'=>'<?php echo "not image";', 'gif'=>base64_decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw=='), default=>$png };
    if (in_array($kind, ['jpg','jpeg'], true)) $content=base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABD/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAEFAP/EABQRBAAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAT8Q/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//9oACAECAAEFAP/EABQQAQAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//2Q==');
    file_put_contents($path,$content);
    $extension=in_array($kind,['gif','jpg','jpeg'],true)?$kind:'png';
    return new CURLFile($path,$kind==='fake'?'image/png':($kind==='gif'?'image/gif':'text/plain'),'photo.'.$extension);
}
function borrowFields(int $device=23): array { return ['device_id'=>(string)$device,'classroom_id'=>'1','start_transaction_plan'=>'2026-01-01 08:00:00','end_transaction_plan'=>'2026-01-01 09:00:00','borrow_note'=>'','image'=>image()]; }
function files(): array { global $root; $files=glob("$root/web/borrow/*"); sort($files); return $files; }
function snapshot(): array { global $db; return [$db->query('SELECT * FROM transactions ORDER BY id')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM transaction_images ORDER BY id')->fetchAll(PDO::FETCH_ASSOC),files()]; }
function publicLoan(object $loan): void {
    $keys=array_keys(get_object_vars($loan)); sort($keys); $expected=['id','device','classroom','start_transaction_plan','end_transaction_plan','borrow_note','returned_date','return_note','borrow_image','borrow_images','return_image','return_images','is_overdue'];sort($expected);
    check($keys===$expected && is_int($loan->id) && is_bool($loan->is_overdue),'exact public loan keys/types');
    check(array_keys(get_object_vars($loan->device))===['id','code','name'] && is_int($loan->device->id),'device projection');
}
function cleanupLoan(int $id): void { global $db; $db->prepare('DELETE FROM transactions WHERE id=?')->execute([$id]); }
function race(array $requests, string $lockSql, callable $whileBlocked): array {
    global $db;
    $db->beginTransaction(); $db->query($lockSql)->fetchAll();
    $multi=curl_multi_init(); $handles=[]; $running=0;
    foreach($requests as $spec) {
        [$s,$path,$body,$port]=$spec;
        $method=$spec[4]??'POST';
        $ch=curl_init("http://127.0.0.1:$port/app/controller/$path");
        $headers=['Expect:', 'X-CSRF-Token: '.$s['token']];if($method==='PUT')$headers[]='Content-Type: application/json';
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_POSTFIELDS=>$body,CURLOPT_COOKIEFILE=>$s['jar'],
            CURLOPT_HTTPHEADER=>$headers,CURLOPT_TIMEOUT=>60,CURLOPT_NOPROXY=>'*']);
        curl_multi_add_handle($multi,$ch); $handles[]=$ch;
    }
    try {
        $deadline=microtime(true)+6; $seen=false;
        do {
            curl_multi_exec($multi,$running);
            $processes=$db->query('SHOW FULL PROCESSLIST')->fetchAll();
            $count=count(array_filter($processes, fn($p) => $p['Command']==='Execute' && (int)$p['Time']>=1
                && str_contains($p['Info'] ?? '', 'FOR UPDATE') && !str_contains($p['Info'] ?? '', 'PROCESSLIST')));
            if (!$count) usleep(10000);
            if($count>=count($requests)) {$seen=true;break;}
            curl_multi_select($multi,0.01);
        } while(microtime(true)<$deadline && $running);
        if (!$seen) { fwrite(STDERR, json_encode($db->query('SHOW FULL PROCESSLIST')->fetchAll()) . "\n"); }
        check($seen,'observed both REAL HTTP workers waiting at locked SELECT FOR UPDATE via PROCESSLIST');
        $whileBlocked(); $db->commit();
        do { curl_multi_exec($multi,$running); if($running) curl_multi_select($multi,0.05); } while($running);
        $results=[];
        foreach($handles as $ch) {
            $status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE); $raw=curl_multi_getcontent($ch);
            $json=json_decode($raw,false,flags:JSON_THROW_ON_ERROR);
            check($status===$json->code && is_object($json->errors) && !str_contains($raw,'SQLSTATE'),'race JSON/envelope, not SQL500');
            $results[]=[$status,$json->data];
        }
        return $results;
    } finally {
        if($db->inTransaction())$db->rollBack();
        // Drain in-flight writes BEFORE caller cleanup, including a failed barrier assertion.
        do { curl_multi_exec($multi,$running); if($running)curl_multi_select($multi,0.05); } while($running);
        foreach($handles as $ch)curl_multi_remove_handle($multi,$ch);
    }
}
foreach(['model/loan.php','controller/borrow.php','controller/borrow_options.php','controller/return.php','controller/loan_common.php'] as $file)
    check(hash_file('sha256',"$root/app/$file")===hash_file('sha256',__DIR__."/../final-api/app/$file"),'copy current '.$file);
$original=snapshot();
$u1=login('user01@example.invalid');$u2=login('user02@example.invalid');$u3=login('user03@example.invalid');$u3b=login('user03@example.invalid');$guest=login(null);$admin=login('admin001');
$typeId=(int)$db->query('SELECT device_type_id FROM devices WHERE id=23')->fetchColumn();
$hours=(int)$db->query("SELECT max_hours FROM device_types WHERE id=$typeId")->fetchColumn();
$originalDevice23=$db->query('SELECT * FROM devices WHERE id=23')->fetch(PDO::FETCH_ASSOC);
try {
    $options=request($u3,'borrow_options.php?device_id=23');
    check(array_keys((array)$options)===['device','user','classrooms'] && array_keys((array)$options->user)===['id','name'],'options private projection');
    check($options->user->id===3 && is_int($options->device->device_type->max_hours),'current user/options types');
    foreach($options->classrooms->items as $room)check(array_keys((array)$room)===['id','name','building'] && is_int($room->id),'minimal rooms');
    request($u3,'classrooms.php',status:403);
    foreach([$guest,$admin] as $s) {
        request($s,'borrow_options.php?device_id=23',status:403);request($s,'return.php?transaction_id=1',status:403);
        request($s,'borrow.php',borrowFields(),403);request($s,'return.php',['transaction_id'=>'1','return_note'=>'','image'=>image()],403);
    }
    foreach([0,2] as $status) {
        foreach(['borrow_options.php?device_id=23','return.php?transaction_id=1','borrow.php','return.php'] as $endpoint) {
            $db->exec('UPDATE users SET status=1 WHERE id=3');$s=login('user03@example.invalid');$db->exec("UPDATE users SET status=$status WHERE id=3");
            request($s,$endpoint,str_contains($endpoint,'?')?null:(str_starts_with($endpoint,'borrow')?borrowFields():['transaction_id'=>'1','image'=>image()]),403);
        }
    }
    $db->exec('UPDATE users SET status=1 WHERE id=3');$u3=login('user03@example.invalid');$u3b=login('user03@example.invalid');
    foreach([['jar'=>$u3['jar']],['jar'=>$u3['jar'],'token'=>'bad']] as $s) {
        request($s,'borrow.php',borrowFields(),403); request($s,'return.php',['transaction_id'=>'1','image'=>image()],403);
    }
    foreach(['','0','01','1.0','-1','1e0','999999999999999999999','23&role=user','23&available_flag=0','23&user_id=1'] as $id)
        request($u3,'borrow_options.php?device_id='.$id,status:422);
    request($u3,'borrow_options.php?device_id=24',status:404);request($u3,'borrow_options.php?device_id=1',status:409);
    foreach(['device_id'=>['0','01','999999'], 'classroom_id'=>['','999999'],
        'start_transaction_plan'=>['','2026-02-30 08:00:00','2026-13-01 08:00:00','2026-01-01T08:00:00','2026-01-01 24:00:00','0000-01-01 08:00:00'],
        'end_transaction_plan'=>['2026-01-01 08:00:00','2026-01-01 07:59:59','2026-02-29 08:00:00'],
        'borrow_note'=>[str_repeat('ệ',1001)], 'user_id'=>['1'],'returned_date'=>['2026-01-01 01:00:00']] as $field=>$values) {
        foreach($values as $value) { $body=[$field=>$value]+borrowFields(); $status=$field==='device_id'&&$value==='999999'?404:422; request($u3,'borrow.php',$body,$status,$status===422?$field:null); }
    }
    request($u3,'borrow.php',borrowFields(24),409);request($u3,'borrow.php',borrowFields(1),409);
    foreach(['big','gif','fake'] as $kind) request($u3,'borrow.php',['image'=>image($kind)]+borrowFields(),422,'image');
    $noImage=borrowFields();unset($noImage['image']);request($u3,'borrow.php',$noImage,422,'image');
    request($u3,'borrow.php',['image'=>['bad']]+borrowFields(),422,'image');
    $db->exec("UPDATE device_types SET max_hours=1 WHERE id=$typeId");
    request($u3,'borrow.php',['end_transaction_plan'=>'2026-01-01 09:00:01']+borrowFields(),422,'end_transaction_plan');
    check(snapshot()===$original,'ALL rejected requests have no loan/image/file orphan');
    // T5-C02 additive multi-image contract; same BB endpoint and lock protocol.
    $multi = borrowFields(); unset($multi['image']);
    foreach (range(0, 4) as $i) $multi['images[' . $i . ']'] = image('exact');
    $six = $multi; $six['images[5]'] = image();
    request($u3, 'borrow.php', $six, 422, 'images');
    request($u3, 'borrow.php', ['image' => image()] + $multi, 422, 'images');
    request($u3, 'borrow.php', ['images[bad]' => image()] + array_diff_key(borrowFields(), ['image'=>1]), 422, 'images');
    foreach (['big', 'gif', 'fake'] as $kind) {
        $bad = $multi; $bad['images[4]'] = image($kind);
        request($u3, 'borrow.php', $bad, 422, 'images.4');
    }
    check(snapshot() === $original, 'invalid last image validates whole batch before writes');
    // A DB fault at the third image means three saved files must ALL be removed.
    $db->exec("CREATE TRIGGER c03_test_fault BEFORE INSERT ON transaction_images FOR EACH ROW BEGIN IF NEW.type=1 AND NEW.sort_order=3 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='C02 third image fault'; END IF; END");
    try { request($u3, 'borrow.php', $multi, 500); }
    finally { $db->exec('DROP TRIGGER c03_test_fault'); }
    check(snapshot() === $original, 'third image DB failure rolls back transaction and cleans all three saved files');
    $many = request($u3, 'borrow.php', $multi, 201); $created[] = $many->id; publicLoan($many);
    check(count($many->borrow_images) === 5 && array_column($many->borrow_images, 'sort_order') === [1,2,3,4,5], 'five exact 5MiB files (25MiB body) saved in selection order');
    check($many->borrow_image == $many->borrow_images[0], 'legacy first-image alias preserved');
    $rows = $db->query('SELECT type,file_name,sort_order FROM transaction_images WHERE transaction_id=' . $many->id . ' ORDER BY sort_order,id')->fetchAll(PDO::FETCH_ASSOC);
    check(count($rows) === 5 && array_map('intval', array_column($rows, 'type')) === [1,1,1,1,1], 'every image belongs to phase one');
    check(array_column($rows, 'file_name') === array_column($many->borrow_images, 'file_name'), 'response order matches persisted files');
    foreach ($many->borrow_images as $photo) check(filesize("$root/web/borrow/" . $photo->file_name) === 5*1024*1024, 'stored exact per-file limit');
    $own = request($u3, 'return.php?transaction_id=' . $many->id);
    check($own->borrow_images == $many->borrow_images, 'own return read exposes all ordered borrow images');
    request($u1, 'return.php?transaction_id=' . $many->id, status:404);
    $private = request($u1, 'user_devices.php?id=23');
    check(!isset($private->borrow_images) && !isset($private->borrow_note) && $private->current_transaction_id === null, 'other user No16 cannot read transaction images/note/ID');
    $adminHistory = request($admin, 'history.php?id=' . $many->id);
    check($adminHistory->borrow_image == $many->borrow_images[0], 'B History retains first phase-one image');
    $historyList = request($admin, 'history.php?device_q=' . urlencode($originalDevice23['code']));
    check($historyList->pagination->total === 1 && count($historyList->items) === 1, 'five images never multiply History count or rows');
    $overview = request($admin, 'dashboard.php');
    check($overview->summary->open_loans === (int)$db->query('SELECT COUNT(*) FROM transactions WHERE returned_date IS NULL')->fetchColumn(), 'C01 count unaffected by five borrow images');
    // C03: ordered phase-two batch is atomic and never changes the borrow phase.
    $returns = ['transaction_id' => (string)$many->id, 'return_note' => 'NC return'];
    foreach (range(0,4) as $i) $returns['images['.$i.']'] = image('exact');
    $beforeReturn = snapshot();
    request($u1, 'return.php', $returns, 404);
    request($u3, 'return.php', ['images[5]'=>image()] + $returns, 422, 'images');
    request($u3, 'return.php', ['image'=>image()] + $returns, 422, 'images');
    request($u3, 'return.php', ['transaction_id'=>(string)$many->id, 'images[bad]'=>image()], 422, 'images');
    foreach (['big','gif','fake'] as $kind) {
        $badReturn = $returns; $badReturn['images[4]'] = image($kind);
        request($u3, 'return.php', $badReturn, 422, 'images.4');
    }
    check(snapshot() === $beforeReturn, 'all rejected NC returns preserve open loan, borrow photos and files');
    $db->exec("CREATE TRIGGER c03_test_fault BEFORE INSERT ON transaction_images FOR EACH ROW BEGIN IF NEW.type=2 AND NEW.sort_order=3 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='C03 third return image fault'; END IF; END");
    try { request($u3, 'return.php', $returns, 500); }
    finally { $db->exec('DROP TRIGGER c03_test_fault'); }
    check(snapshot() === $beforeReturn, 'third return image DB fault rolls back returned_date and all phase2 files');
    $returnedMany = request($u3, 'return.php', $returns); publicLoan($returnedMany);
    check(count($returnedMany->return_images) === 5 && array_column($returnedMany->return_images, 'sort_order') === [1,2,3,4,5], 'five exact5MiB return images retain selection order');
    check($returnedMany->return_image == $returnedMany->return_images[0] && $returnedMany->borrow_images == $many->borrow_images, 'phase2 alias correct and original phase1 untouched');
    foreach ($returnedMany->return_images as $photo) check(filesize("$root/web/borrow/".$photo->file_name) === 5*1024*1024, 'return exact per-file5MiB stored');
    $phase2Rows = $db->query('SELECT file_name,sort_order FROM transaction_images WHERE type=2 AND transaction_id='.$many->id.' ORDER BY sort_order,id')->fetchAll(PDO::FETCH_ASSOC);
    check(array_column($phase2Rows,'file_name') === array_column($returnedMany->return_images,'file_name'), 'phase2 DB order matches response');
    $historyAfter = request($admin, 'history.php?id='.$many->id);
    check($historyAfter->return_image == $returnedMany->return_images[0] && $historyAfter->borrow_image == $many->borrow_images[0] && !$historyAfter->is_overdue, 'History first photo from correct phase and returned loan not overdue');
    $listAfter = request($admin, 'history.php?device_q='.urlencode($originalDevice23['code']));
    check($listAfter->pagination->total === 1 && count($listAfter->items) === 1, 'ten phase photos still yield exactly one history row');
    $dashboardAfter = request($admin, 'dashboard.php');
    check($dashboardAfter->summary->open_loans === $overview->summary->open_loans - 1 && $dashboardAfter->summary->overdue_loans === $overview->summary->overdue_loans - 1, 'return removes open and overdue dashboard counts once');
    request($u3, 'return.php', $returns, 404);
    check(request($u3,'user_devices.php?id=23')->loan_status === 'free', 'returned device is borrowable again');
    cleanupLoan($many->id);
    foreach ($many->borrow_images as $photo) unlink("$root/web/borrow/" . $photo->file_name);
    $one = $multi; foreach (range(1,4) as $i) unset($one['images['.$i.']']);
    $singleMulti = request($u3, 'borrow.php', $one, 201); $created[] = $singleMulti->id;
    check(count($singleMulti->borrow_images) === 1, 'one images[] file accepted');
    $returnedOne = request($u3, 'return.php', ['transaction_id'=>(string)$singleMulti->id, 'images[0]'=>image()]);
    check(count($returnedOne->return_images) === 1 && $returnedOne->return_images[0] == $returnedOne->return_image, 'one-file return images[] retains NC shape and alias');
    cleanupLoan($singleMulti->id); unlink("$root/web/borrow/" . $singleMulti->borrow_image->file_name);
    $mixed = array_diff_key(borrowFields(), ['image'=>1]);
    foreach (['jpg','jpeg','png'] as $index=>$kind) $mixed['images['.$index.']']=image($kind);
    $mixedLoan=request($u3,'borrow.php',$mixed,201);$created[]=$mixedLoan->id;
    check(array_map(fn($photo)=>pathinfo($photo->file_name,PATHINFO_EXTENSION),$mixedLoan->borrow_images)===['jpg','jpeg','png'],'mixed jpg/jpeg/png extensions validated by actual content in selected order');
    cleanupLoan($mixedLoan->id);foreach($mixedLoan->borrow_images as $photo)unlink("$root/web/borrow/".$photo->file_name);
    $loan=request($u3,'borrow.php',['borrow_note'=>str_repeat('🛠',1000),'image'=>image('exact')]+borrowFields(),201);$created[]=$loan->id;publicLoan($loan);
    check($loan->borrow_note===str_repeat('🛠',1000) && $loan->returned_date===null && $loan->return_note===null && $loan->return_image===null,'1000 Unicode/exact 5MiB and historical start allowed');
    check($loan->end_transaction_plan==='2026-01-01 09:00:00' && $loan->borrow_image->sort_order===1,'exact duration limit and phase1');
    $originalLoan=$db->query('SELECT device_id,user_id,classroom_id,start_transaction_plan,end_transaction_plan,borrow_note,created FROM transactions WHERE id='.$loan->id)->fetch(PDO::FETCH_ASSOC);
    request($u1,'return.php?transaction_id='.$loan->id,status:404);request($u1,'return.php',['transaction_id'=>(string)$loan->id,'image'=>image()],404);
    request($u3,'return.php?transaction_id=999999',status:404);request($u3,'return.php?transaction_id='.$loan->id.'&device_id=23',status:422);
    $read=request($u3,'return.php?transaction_id='.$loan->id);publicLoan($read);check($read==$loan,'return GET original read-only projection');
    foreach(['return_note'=>str_repeat('x',1001),'user_id'=>'1','returned_date'=>'2099-01-01 00:00:00','device_id'=>'1','borrow_note'=>'changed'] as $field=>$value)
        request($u3,'return.php',[$field=>$value,'transaction_id'=>(string)$loan->id,'image'=>image()],422,$field);
    foreach(['big','gif','fake'] as $kind)request($u3,'return.php',['transaction_id'=>(string)$loan->id,'image'=>image($kind)],422,'image');
    request($u3,'return.php',['transaction_id'=>(string)$loan->id],422,'image');
    // Inject failure AFTER transaction INSERT/UPDATE and AFTER file save, at real image INSERT.
    foreach([1,2] as $phase) {
        $before=snapshot();
        $db->exec("CREATE TRIGGER c03_test_fault BEFORE INSERT ON transaction_images FOR EACH ROW BEGIN IF NEW.type=$phase THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='C03 isolated test fault'; END IF; END");
        try { request($u3,$phase===1?'borrow.php':'return.php',$phase===1?borrowFields(22):['transaction_id'=>(string)$loan->id,'image'=>image()],500); }
        finally { $db->exec('DROP TRIGGER c03_test_fault'); }
        check(snapshot()===$before,"phase$phase DB fault rollback removes saved file and partial row");
    }
    // Real filesystem failure, only inside the validated disposable copy.
    $directory="$root/web/borrow";check(realpath($directory)===realpath($root).DIRECTORY_SEPARATOR.'web'.DIRECTORY_SEPARATOR.'borrow','verified failure fixture path');
    rename($directory,$directory.'-held');file_put_contents($directory,'test-block-directory');
    try {
        request($u3,'borrow.php',borrowFields(22),500);
        request($u3,'return.php',['transaction_id'=>(string)$loan->id,'image'=>image()],500);
    } finally { unlink($directory);rename($directory.'-held',$directory); }
    $before=$db->query('SELECT NOW()')->fetchColumn();
    $returned=request($u3,'return.php',['transaction_id'=>(string)$loan->id,'return_note'=>str_repeat('ệ',1000),'image'=>image('exact')]);publicLoan($returned);
    $after=$db->query('SELECT NOW()')->fetchColumn();check($returned->returned_date>=$before&&$returned->returned_date<=$after,'server UTC+7 return time');
    check($returned->return_note===str_repeat('ệ',1000)&&$returned->return_image!==null,'return 1000 and phase2 image');
    check($db->query('SELECT device_id,user_id,classroom_id,start_transaction_plan,end_transaction_plan,borrow_note,created FROM transactions WHERE id='.$loan->id)->fetch(PDO::FETCH_ASSOC)===$originalLoan,'all original borrow columns unchanged');
    request($u3,'return.php?transaction_id='.$loan->id,status:404);request($u3,'return.php',['transaction_id'=>(string)$loan->id,'image'=>image()],404);
    cleanupLoan($loan->id);
    $raceImages = $multi; foreach (range(0,4) as $i) $raceImages['images['.$i.']'] = image();
    $results=race([[$u1,'borrow.php',$raceImages,8000],[$u2,'borrow.php',$raceImages,18000]],"SELECT id FROM device_types WHERE id=$typeId FOR UPDATE",fn()=>null);
    $statuses=array_column($results,0);sort($statuses);check($statuses===[201,409],'two Users borrow same device: 201 + business409');
    $winner=$results[0][0]===201?0:1;$activeLoan=$results[$winner][1];$created[]=$activeLoan->id;
    check((int)$db->query('SELECT COUNT(*) FROM transactions WHERE device_id=23 AND returned_date IS NULL')->fetchColumn()===1,'exactly one open loan');
    $owner=$winner===0?$u1:$u2;$owner2=login($winner===0?'user01@example.invalid':'user02@example.invalid');
    $raceReturn = ['transaction_id'=>(string)$activeLoan->id];
    foreach (range(0,4) as $i) $raceReturn['images['.$i.']'] = image();
    $results=race([[$owner,'return.php',$raceReturn,8000],[$owner2,'return.php',$raceReturn,18000]],'SELECT id FROM devices WHERE id=23 FOR UPDATE',fn()=>null);
    $statuses=array_column($results,0);sort($statuses);check($statuses===[200,404],'two real five-image return requests only one succeeds');
    check((int)$db->query('SELECT COUNT(*) FROM transaction_images WHERE type=2 AND transaction_id='.$activeLoan->id)->fetchColumn() === 5, 'concurrent return inserts phase2 batch exactly once');
    cleanupLoan($activeLoan->id);
    // C01 endpoint coordination: borrowed HTTP requests wait, current max_hours wins after lock release.
    $db->exec("UPDATE device_types SET max_hours=8 WHERE id=$typeId");
    $results=race([[$u1,'borrow.php',['end_transaction_plan'=>'2026-01-01 10:00:00']+borrowFields(),8000],[$u2,'borrow.php',['end_transaction_plan'=>'2026-01-01 10:00:00']+borrowFields(),18000]],"SELECT id FROM device_types WHERE id=$typeId FOR UPDATE",function()use($db,$typeId){$db->exec("UPDATE device_types SET max_hours=1 WHERE id=$typeId");});
    check(array_column($results,0)===[422,422],'both borrowers use CURRENT max_hours after C01-compatible parent lock');
    // Real C01 PUT endpoint racing borrow, behind the same parent barrier.
    $type=$db->query("SELECT code,name,description FROM device_types WHERE id=$typeId")->fetch(PDO::FETCH_ASSOC);
    $db->exec("UPDATE device_types SET max_hours=8 WHERE id=$typeId");
    $results=race([[$admin,'device_types.php?id='.$typeId,json_encode(['step'=>'update','max_hours'=>1]+$type),8000,'PUT'],
        [$u2,'borrow.php',['end_transaction_plan'=>'2026-01-01 10:00:00']+borrowFields(),18000]],
        "SELECT id FROM device_types WHERE id=$typeId FOR UPDATE",fn()=>null);
    check($results[0][0]===200 && in_array($results[1][0],[201,422],true),'real C01 PUT/borrow serialize: old limit before update OR 422 new limit');
    if($results[1][0]===201){$created[]=$results[1][1]->id;cleanupLoan($results[1][1]->id);}
    // B endpoints are absent: use an INDEPENDENT DB writer following the documented parent/device protocol.
    foreach(['broken','transfer','delete'] as $operation){
        $db->exec("UPDATE device_types SET max_hours=8 WHERE id=$typeId");
        $results=race([[$u1,'borrow.php',borrowFields(),8000],[$u2,'borrow.php',borrowFields(),18000]],
            'SELECT id FROM device_types WHERE id IN (3,21) ORDER BY id FOR UPDATE',function()use($db,$operation){
                $db->query('SELECT id FROM devices WHERE id=23 FOR UPDATE')->fetchAll();
                if($operation==='broken')$db->exec('UPDATE devices SET available_flag=0 WHERE id=23');
                elseif($operation==='transfer')$db->exec("UPDATE devices SET device_type_id=21,code='DH0023' WHERE id=23");
                else $db->exec('DELETE FROM devices WHERE id=23');
            });
        check(array_column($results,0)===[409,409],"DB writer $operation wins: waiting borrowers receive business409");
        if($operation==='delete'){
            $db->prepare('INSERT INTO devices(id,code,device_type_id,name,description,available_flag,updated,created) VALUES (?,?,?,?,?,?,?,?)')
                ->execute(array_values($GLOBALS['originalDevice23']));
            $db->exec("INSERT INTO device_images(device_id,file_name,sort_order)VALUES(23,'seed-device-23.png',1)");
        }else $db->prepare('UPDATE devices SET code=?,device_type_id=?,available_flag=?,updated=? WHERE id=23')->execute([
            $originalDevice23['code'],$originalDevice23['device_type_id'],$originalDevice23['available_flag'],$originalDevice23['updated']]);
    }
    // Lock failure is expected concurrency, not SQL500; map real timeout and injected driver deadlock independently.
    $other->exec('SET innodb_lock_wait_timeout=1');
    $db->beginTransaction();$db->query("SELECT id FROM device_types WHERE id=$typeId FOR UPDATE")->fetchAll();
    try{(new LoanModel($other,3))->borrow(LoanInput::borrow(array_diff_key(borrowFields(),['image'=>1])),[]);throw new LogicException('Expected lock conflict');}
    catch(ApiException $e){check($e->status===409&&!$other->inTransaction(),'real lock timeout rolls back to business409');}
    finally{$db->rollBack();}
    echo "PASS $checks loan HTTP/DB/upload assertions; real two-worker borrow/return, C01 endpoint and B protocol fixture races.\n";
} finally {
    if($db->inTransaction())$db->rollBack();
    $db->exec('DROP TRIGGER IF EXISTS c03_test_fault');
    foreach($created as $id)cleanupLoan($id);
    // Also drain/clean known race writes if a barrier assertion failed before returning their IDs.
    $baselineIds=array_column($original[0],'id');
    foreach($db->query("SELECT id FROM transactions WHERE start_transaction_plan='2026-01-01 08:00:00' AND device_id IN (22,23)")->fetchAll(PDO::FETCH_COLUMN) as $id)
        if(!in_array($id,$baselineIds))cleanupLoan((int)$id);
    $db->exec("UPDATE device_types SET max_hours=$hours WHERE id=$typeId");$db->exec('UPDATE users SET status=1 WHERE id=3');
    $keep=$original[2];foreach(files() as $file)if(!in_array($file,$keep,true))unlink($file);
    foreach([...$jars,...$temps] as $file)if(is_file($file))unlink($file);
    check(snapshot()===$original,'cleanup restores all original loans/images/files');
    echo "Cleanup verified; $checks assertions total.\n";
}
