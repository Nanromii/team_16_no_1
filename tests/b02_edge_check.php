<?php
declare(strict_types=1);
// Reuses the seed-safe HTTP suite and its sandbox proof, then checks edge/fault/race fixtures.
require __DIR__.'/device_check.php';
$created=[]; $files=[]; $handles=[];
function fixtureDevice(string $suffix, ?string $filename=null): int {
    global $pdo,$created,$files,$apiRoot;
    $pdo->prepare('INSERT INTO devices(code,device_type_id,name,description) VALUES(?,1,?,?)')->execute(['MC'.$suffix,'B02 Máy %_! '.$suffix,'B02 mô tả '.$suffix]);
    $id=(int)$pdo->lastInsertId();$created[]=$id;
    if($filename!==null) {
        $path="$apiRoot/web/device/$filename";
        if(!file_exists($path)) { check(copy(__DIR__.'/../database/fixtures/device/seed-device-21.png',$path),'create real image');$files[]=$path; }
        $pdo->prepare('INSERT INTO device_images(device_id,file_name) VALUES(?,?)')->execute([$id,$filename]);
    }
    return $id;
}
function historyGet(array $query): mixed { global $admin;return expect_json(curl_request($admin,$query,[],path:'history.php'),200); }
function deleteFixture(int $id,int $status=200): mixed { global $admin;return expect_json(curl_request($admin,['id'=>(string)$id],[],method:'DELETE'),$status); }
function blockedRequest(array $session,string $path,string $method,array $fields,callable $release): array {
    global $pdo;
    $ch=curl_request($session,[], $fields, method:$method,path:$path);
    $multi=curl_multi_init();curl_multi_add_handle($multi,$ch);$running=0;
    try {
        $deadline=microtime(true)+6;$seen=false;
        do {
            curl_multi_exec($multi,$running);
            foreach($pdo->query('SHOW FULL PROCESSLIST')->fetchAll() as $process) {
                if($process['Command']==='Execute' && (int)$process['Time']>=1 && str_contains($process['Info']??'','FOR UPDATE')) {$seen=true;break;}
            }
            if($seen)break;
            if($running)curl_multi_select($multi,0.02);
        } while($running && microtime(true)<$deadline);
        check($seen,'real HTTP worker observed waiting for device lock');
        $release();$pdo->commit();
        do {curl_multi_exec($multi,$running);if($running)curl_multi_select($multi,0.02);}while($running);
        $raw=curl_multi_getcontent($ch);$raw=substr($raw,curl_getinfo($ch,CURLINFO_HEADER_SIZE));$json=json_decode($raw,false,flags:JSON_THROW_ON_ERROR);
        check(curl_getinfo($ch,CURLINFO_RESPONSE_CODE)===$json->code && !str_contains($raw,'SQLSTATE'),'race safe JSON');
        return [$json->code,$json->data];
    } finally {
        if($pdo->inTransaction())$pdo->rollBack();
        do {curl_multi_exec($multi,$running);if($running)curl_multi_select($multi,0.02);}while($running);
        curl_multi_remove_handle($multi,$ch);
    }
}
try {
    foreach ([['device_type_id'=>['1']],['available_flags'=>'1'],['loan_statuses'=>'free'],['available_flags'=>[['1']]],['q'=>['x']],['q'=>"\xff"],['q'=>str_repeat('ệ',101)],['id'=>'1','q'=>'x']] as $query)
        expect_json(curl_request($admin,$query,[]),422);
    foreach ([['borrower_q'=>['x']],['device_q'=>"\xff"],['device_q'=>str_repeat('ệ',101)],['overdue'=>['1']],['id'=>'1','overdue'=>'1']] as $query)
        expect_json(curl_request($admin,$query,[],path:'history.php'),422);
    check(historyGet(['overdue'=>''])->pagination->total===21,'empty overdue means all');
    foreach(['devices.php','history.php'] as $path) {
        $out=expect_json(curl_request($admin,['page'=>'1000000','per_page'=>'20'],[],path:$path),200);
        check($out->items===[] && $out->pagination->page===1000000,'out of range keeps page and empty items');
    }
    $both=expect_json(curl_request($admin,['available_flags'=>['0','1','1'],'loan_statuses'=>['free','borrowed']],[]),200);
    check($both->pagination->total===24,'both/duplicate filter values do not duplicate count');
    $all=expect_json(curl_request($admin,['device_type_id'=>''],[]),200);check($all->pagination->total===24,'empty type means all');
    foreach(['1','2','20'] as $type) {
        $rows=expect_json(curl_request($admin,['device_type_id'=>$type],[]),200);
        foreach($rows->items as $row)check($row->device_type_id===(int)$type,'EVERY row matches type');
    }
    $unicode=fixtureDevice('Z981','b02-edge-seed.png');
    $pdo->prepare('INSERT INTO device_images(device_id,file_name,sort_order) VALUES(?,?,2)')->execute([$unicode,'b02-edge-second.png']);
    foreach(['%','_','!','Máy %_!','mô tả Z981'] as $q) {
        $rows=expect_json(curl_request($admin,['q'=>$q],[]),200);
        check($rows->pagination->total===1 && $rows->items[0]->id===$unicode,'literal/Unicode filter and no image multiplication');
    }
    $combined=historyGet(['device_q'=>'MC0001','borrower_q'=>'user01@example.invalid']);
    check($combined->pagination->total===1 && $combined->items[0]->id===1,'history combined filter rows match');
    $pdo->exec("INSERT INTO transaction_images(transaction_id,type,file_name,sort_order) VALUES(21,1,'b02-extra.png',2)");
    check(historyGet([])->pagination->total===21,'many phase images do not multiply history count');
    $pdo->exec("DELETE FROM transaction_images WHERE transaction_id=21 AND sort_order=2");
    $open=historyGet(['id'=>'1']);$returned=historyGet(['id'=>'3']);
    check($open->returned_date===null && $open->return_image===null && $open->borrow_image!==null,'open history phase1/null phase2');
    check($returned->returned_date!==null && $returned->borrow_image!==null && $returned->return_image!==null,'returned history both phases');
    check(!isset($returned->user->password) && is_bool($returned->is_overdue),'safe typed history projection');
    $snapshot=$pdo->query('SELECT COUNT(*) FROM devices')->fetchColumn();
    $pdo->exec("CREATE TRIGGER b02_delete_fault BEFORE DELETE ON devices FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='isolated B02 fault'");
    try { deleteFixture($unicode,500); }
    finally {$pdo->exec('DROP TRIGGER b02_delete_fault');}
    check(is_file("$apiRoot/web/device/b02-edge-seed.png") && $pdo->query('SELECT COUNT(*) FROM devices')->fetchColumn()===$snapshot,'DB rollback preserves row and actual image');
    deleteFixture($unicode);clearstatcache();check(!is_file("$apiRoot/web/device/b02-edge-seed.png"),'safe seed-style actual image removed after commit');
    $shared=bin2hex(random_bytes(16)).'.png';$a=fixtureDevice('Z982',$shared);$b=fixtureDevice('Z983',$shared);
    deleteFixture($a);check(is_file("$apiRoot/web/device/$shared"),'shared generated image retained');
    deleteFixture($b);clearstatcache();check(!file_exists("$apiRoot/web/device/$shared"),'last reference removes generated image');
    $pending=fixtureDevice('Z984');$directory='b02-blocked-image.png';mkdir("$apiRoot/web/device/$directory");
    $pdo->prepare('INSERT INTO device_images(device_id,file_name) VALUES(?,?)')->execute([$pending,$directory]);
    try { $data=deleteFixture($pending,202);check($data->cleanup==='pending','post-commit filesystem failure explicit 202'); }
    finally {rmdir("$apiRoot/web/device/$directory");}
    if(PHP_OS_FAMILY==='Windows') {
        $lockedName=bin2hex(random_bytes(16)).'.png';$locked=fixtureDevice('Z986',$lockedName);
        $command='$h=[System.IO.File]::Open($env:B02_LOCK_PATH,"Open","Read","Read"); [Console]::WriteLine("ready"); [Console]::ReadLine() | Out-Null; $h.Dispose()';
        $process=proc_open(['powershell.exe','-NoProfile','-Command',$command],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,null,array_merge(getenv(),['B02_LOCK_PATH'=>"$apiRoot/web/device/$lockedName"]));
        check(is_resource($process) && trim((string)fgets($pipes[1]))==='ready','real file handle denies unlink');
        try {
            $data=deleteFixture($locked,202);clearstatcache();
            check($data->cleanup==='pending' && is_file("$apiRoot/web/device/$lockedName"),'actual unlink failure returns pending and retains file after DB commit');
            check((int)$pdo->query('SELECT COUNT(*) FROM devices WHERE id='.$locked)->fetchColumn()===0,'unlink failure does not fake rollback');
        } finally {fwrite($pipes[0],"release\n");foreach($pipes as $pipe)fclose($pipe);proc_close($process);}
    }
    // Real C03 borrow -> Admin history -> return -> history read-only projection.
    $roundtrip=fixtureDevice('Z987');
    $loan=expect_json(curl_request($user,[],['device_id'=>(string)$roundtrip,'classroom_id'=>'1',
        'start_transaction_plan'=>'2026-01-01 08:00:00','end_transaction_plan'=>'2026-01-01 09:00:00',
        'borrow_note'=>'B02 roundtrip','image'=>new CURLFile(__DIR__.'/../database/fixtures/borrow/seed-borrow-01.png','image/png','fixture.png')],method:'POST',path:'borrow.php'),201);
    $files[]="$apiRoot/web/borrow/".$loan->borrow_image->file_name;
    $actual=historyGet(['id'=>(string)$loan->id]);
    check($actual->borrow_image->file_name===$loan->borrow_image->file_name && $actual->returned_date===null,'history reads actual newly committed C03 borrow/phase1');
    $returned=expect_json(curl_request($user,[],['transaction_id'=>(string)$loan->id,'return_note'=>'B02 returned',
        'image'=>new CURLFile(__DIR__.'/../database/fixtures/borrow/seed-borrow-01.png','image/png','fixture.png')],method:'POST',path:'return.php'),200);
    $files[]="$apiRoot/web/borrow/".$returned->return_image->file_name;
    $actual=historyGet(['id'=>(string)$loan->id]);
    check($actual->returned_date===$returned->returned_date && $actual->return_image->file_name===$returned->return_image->file_name && !$actual->is_overdue,'history reads actual C03 return/server UTC+7/phase2');
    // DELETE endpoint vs protocol borrow commit on another connection.
    $race=fixtureDevice('Z985');
    $pdo->beginTransaction();$pdo->query('SELECT id FROM devices WHERE id='.$race.' FOR UPDATE')->fetch();
    $result=blockedRequest($admin,'devices.php?id='.$race,'DELETE',[],function()use($pdo,$race){
        $pdo->prepare("INSERT INTO transactions(device_id,user_id,classroom_id,start_transaction_plan,end_transaction_plan,borrow_note) VALUES(?,3,1,'2026-01-01 08:00:00','2026-01-01 09:00:00','B02 race')")->execute([$race]);
    });
    check($result[0]===409,'DELETE rechecks CURRENT history after waiting for concurrent borrow commit');
    $pdo->prepare('DELETE FROM transactions WHERE device_id=?')->execute([$race]);
    // HTTP borrow waits on the same lock; committed DELETE wins, no orphan loan.
    $pdo->beginTransaction();$pdo->query('SELECT id FROM devices WHERE id='.$race.' FOR UPDATE')->fetch();
    $file=__DIR__.'/../database/fixtures/borrow/seed-borrow-01.png';
    $result=blockedRequest($user,'borrow.php','POST',['device_id'=>(string)$race,'classroom_id'=>'1','start_transaction_plan'=>'2026-01-01 08:00:00','end_transaction_plan'=>'2026-01-01 09:00:00','borrow_note'=>'B02 race','image'=>new CURLFile($file,'image/png','fixture.png')],function()use($pdo,$race){$pdo->prepare('DELETE FROM devices WHERE id=?')->execute([$race]);});
    check(in_array($result[0],[404,409],true),'real C03 borrow loses to committed deletion without SQL500');
    check((int)$pdo->query('SELECT COUNT(*) FROM transactions WHERE device_id='.$race)->fetchColumn()===0,'no orphan history after delete/borrow race');
} finally {
    if($pdo->inTransaction())$pdo->rollBack();
    $pdo->exec('DROP TRIGGER IF EXISTS b02_delete_fault');
    foreach($created as $id){$pdo->prepare('DELETE FROM transactions WHERE device_id=?')->execute([$id]);$pdo->prepare('DELETE FROM devices WHERE id=?')->execute([$id]);}
    $pdo->exec("DELETE FROM transaction_images WHERE transaction_id=21 AND sort_order=2");
    foreach($files as $path){clearstatcache(true,$path);if(is_file($path))unlink($path);}
}
echo 'EDGE TOTAL: '.$checks.' checks passed'.PHP_EOL;
