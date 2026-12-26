<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root=realpath($argv[1]??'')?:throw new RuntimeException('Disposable API copy required');
if($root===realpath(__DIR__.'/../final-api'))throw new RuntimeException('Never use development API');
require_once $root.'/app/common/db.php';
$db=db();if($db->query('SELECT DATABASE()')->fetchColumn()!=='final_course_project_bb'||(int)$db->query('SELECT @@port')->fetchColumn()!==43361)throw new RuntimeException('Dedicated project test DB required');
if(($argv[2]??'')==='create'){
 $tag=bin2hex(random_bytes(10));$email='project-browser-'.$tag.'@example.invalid';
 $s=$db->prepare('INSERT INTO users(email,password,name,introduction,status) VALUES(?,?,?,?,1)');$s->execute([$email,password_hash('Browser123',PASSWORD_DEFAULT),'Project browser '.$tag,'Owned fixture']);
 echo json_encode(['id'=>(int)$db->lastInsertId(),'email'=>$email],JSON_THROW_ON_ERROR);
}elseif(($argv[2]??'')==='cleanup'){
 $id=$argv[3]??'';if(!ctype_digit($id))throw new RuntimeException('Exact fixture ID required');
 $s=$db->prepare("SELECT avatar FROM users WHERE id=? AND email LIKE 'project-browser-%@example.invalid' AND name LIKE 'Project browser %'");$s->execute([(int)$id]);$file=$s->fetchColumn();
 // Profile may update name: use unguessable email+explicit ID to identify ownership instead.
 if($file===false){$s=$db->prepare("SELECT avatar FROM users WHERE id=? AND email LIKE 'project-browser-%@example.invalid'");$s->execute([(int)$id]);$file=$s->fetchColumn();}
 if($file===false)throw new RuntimeException('Owned fixture not found');
 $s=$db->prepare('DELETE FROM users WHERE id=?');$s->execute([(int)$id]);
 if(preg_match('/^[a-f0-9]{32}\.(png|jpe?g|gif)$/D',$file)&&is_file($root.'/web/avatar/'.$file))unlink($root.'/web/avatar/'.$file);
 echo "Owned project browser fixture cleaned.\n";
}else throw new RuntimeException('create or cleanup');
