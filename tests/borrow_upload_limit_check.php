<?php
declare(strict_types=1);
// Actual CGI request limits, not an isolated helper invocation.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root=realpath($argv[1]??'');
if (!$root || $root===realpath(__DIR__.'/../final-api')) throw new RuntimeException('Disposable API copy required.');
require_once "$root/app/common/db.php";
$db=db();
if ($db->query('SELECT DATABASE()')->fetchColumn()!=='final_course_t4_c03' || (int)$db->query('SELECT @@port')->fetchColumn()===3306) throw new RuntimeException('Disposable isolated loan database required.');
foreach (['controller/borrow.php','controller/return.php','controller/loan_common.php','model/loan.php','common/upload.php'] as $file) {
    if(hash_file('sha256',"$root/app/$file")!==hash_file('sha256',__DIR__."/../final-api/app/$file")) throw new RuntimeException('API copy stale.');
}
$jar=tempnam(sys_get_temp_dir(),'borrow-limit-');$checks=0;
function check(bool $ok,string $label):void {global $checks;if(!$ok)throw new RuntimeException($label);echo 'PASS '.++$checks.': '.$label.PHP_EOL;}
function request(string $endpoint,?string $body=null,array $headers=[]):array {
    global $jar;
    $ch=curl_init('http://127.0.0.1:18080/app/controller/'.$endpoint);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$jar,CURLOPT_COOKIEJAR=>$jar,CURLOPT_NOPROXY=>'*',CURLOPT_TIMEOUT=>90,CURLOPT_HTTPHEADER=>['Expect:',...$headers]]);
    if($body!==null)curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body]);
    $raw=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);unset($ch);
    return [$status,json_decode((string)$raw,false,flags:JSON_THROW_ON_ERROR)];
}
function snapshot():array {global $db,$root;$files=glob("$root/web/borrow/*");sort($files);return [$db->query('SELECT * FROM transactions ORDER BY id')->fetchAll(PDO::FETCH_ASSOC),$db->query('SELECT * FROM transaction_images ORDER BY id')->fetchAll(PDO::FETCH_ASSOC),$files];}
try {
    [$status,$session]=request('session.php');check($status===200,'CGI session available');
    [$status]=request('login.php',json_encode(['login'=>'user03@example.invalid','password'=>'UserDemo123']),['Content-Type: application/json','X-CSRF-Token: '.$session->data->csrf_token]);check($status===200,'real CGI user login');
    [, $session]=request('session.php');$token=$session->data->csrf_token;
    $before=snapshot();
    // Above post_max_size=32M but below Apache LimitRequestBody=40MiB.
    $boundary='no1-body-limit';$body='--'.$boundary."\r\nContent-Disposition: form-data; name=\"padding\"\r\n\r\n";
    $body.=str_repeat('x',32*1024*1024+1-strlen($body));
    [$status,$result]=request('borrow.php',$body,['Content-Type: multipart/form-data; boundary='.$boundary,'X-CSRF-Token: '.$token]);
    check($status===413 && $result->code===413 && !$result->success && $result->data===null && is_object($result->errors),'32MiB+1 returns 413 JSON envelope from actual Apache/PHP8.6 CGI');
    check(snapshot()===$before,'request overflow leaves DB and files unchanged');
    $boundary='no1-file-limit';$body='';
    foreach(['device_id'=>'23','classroom_id'=>'1','start_transaction_plan'=>'2026-01-01 08:00:00','end_transaction_plan'=>'2026-01-01 09:00:00'] as $key=>$value) $body.="--$boundary\r\nContent-Disposition: form-data; name=\"$key\"\r\n\r\n$value\r\n";
    $body.="--$boundary\r\nContent-Disposition: form-data; name=\"images[]\"; filename=\"large.png\"\r\nContent-Type: image/png\r\n\r\n";
    $body.=file_get_contents(__DIR__.'/../database/fixtures/borrow/seed-borrow-01.png').str_repeat('x',8*1024*1024+1);
    $body.="\r\n--$boundary--\r\n";
    [$status,$result]=request('borrow.php',$body,['Content-Type: multipart/form-data; boundary='.$boundary,'X-CSRF-Token: '.$token]);
    check($status===422 && isset($result->errors->{'images.0'}),'SAPI per-file truncation maps to indexed 422 image error');
    check(snapshot()===$before,'per-file upload overflow leaves DB/files unchanged');
    [$status,$result]=request('return.php',$body,['Content-Type: multipart/form-data; boundary='.$boundary,'X-CSRF-Token: '.$token]);
    // Above body uses borrow fields, so construct the return-specific per-file request below.
    check($status===422, 'return rejects unsupported borrow fields before any write');
    $boundary='no1-return-limit';
    $largeBody="--$boundary\r\nContent-Disposition: form-data; name=\"padding\"\r\n\r\n";
    $largeBody.=str_repeat('x',32*1024*1024+1-strlen($largeBody));
    [$status,$result]=request('return.php',$largeBody,['Content-Type: multipart/form-data; boundary='.$boundary,'X-CSRF-Token: '.$token]);
    check($status===413 && $result->code===413 && !$result->success && $result->data===null && is_object($result->errors), 'return32MiB+1 is actual CGI413JSON');
    $body="--$boundary\r\nContent-Disposition: form-data; name=\"transaction_id\"\r\n\r\n1\r\n";
    $body.="--$boundary\r\nContent-Disposition: form-data; name=\"images[]\"; filename=\"large.png\"\r\nContent-Type: image/png\r\n\r\n";
    $body.=file_get_contents(__DIR__.'/../database/fixtures/borrow/seed-borrow-01.png').str_repeat('x',8*1024*1024+1)."\r\n--$boundary--\r\n";
    [$status,$result]=request('return.php',$body,['Content-Type: multipart/form-data; boundary='.$boundary,'X-CSRF-Token: '.$token]);
    check($status===422 && isset($result->errors->{'images.0'}), 'return SAPI per-file overflow maps to indexed422');
    check(snapshot()===$before, 'all return CGI errors preserve DB and files');
    echo "Completed $checks CGI upload checks.\n";
} finally {if(is_file($jar))unlink($jar);}
