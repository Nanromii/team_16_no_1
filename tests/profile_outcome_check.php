<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require_once __DIR__.'/../final-api/app/controller/my_profile.php';
class ProfileFaultPdo extends PDO {
 public bool $active=false;public string $fault='';public function __construct(){}
 public function beginTransaction():bool{return $this->active=true;}
 public function inTransaction():bool{return $this->active;}
 public function commit():bool{if($this->fault==='commit_active')throw new RuntimeException('lost');$this->active=false;if($this->fault==='commit_closed')throw new RuntimeException('lost');return true;}
 public function rollBack():bool{if($this->fault==='rollback_throw')throw new RuntimeException('lost');if($this->fault==='rollback_false')return false;$this->active=false;return true;}
 public function prepare(string $q,array $options=[]):PDOStatement|false{return new ProfileFaultStatement($this,$q);}
}
class ProfileFaultStatement extends PDOStatement {
 public function __construct(private ProfileFaultPdo $db,private string $sql){}
 public function execute(?array $params=null):bool{if(str_starts_with($this->sql,'UPDATE')&&in_array($this->db->fault,['execute','rollback_throw','rollback_false','noactive'],true)){if($this->db->fault==='noactive')$this->db->active=false;throw new RuntimeException('write failed');}return true;}
 public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0):mixed{return ['id'=>7,'password'=>password_hash('Original123',PASSWORD_DEFAULT),'avatar'=>'seed-user-02.png','status'=>1,'email'=>'fixture@example.invalid','name'=>'Name','introduction'=>'Intro'];}
 public function fetchColumn(int $column=0):mixed{return 1;}
}
$checks=0;function verify(bool $ok,string $label):void{global $checks;if(!$ok)throw new RuntimeException($label);$checks++;}
foreach(['execute','rollback_throw','rollback_false','noactive','commit_closed','commit_active'] as $fault){
 $db=new ProfileFaultPdo();$db->fault=$fault;$model=new ProfileModel($db);
 try{$model->update(7,'New','Intro',str_repeat('b',32).'.png');throw new LogicException('fault missing');}catch(ApiException $e){verify($e->status===500,'safe status');}
 verify($model->cleanupSafe()===($fault==='execute'),'only confirmed precommit rollback permits cleanup');
}
$db=new ProfileFaultPdo();$model=new ProfileModel($db);
verify(profile_cleanup_avatar('seed-user-02.png',$model),'seed cleanup protected');
verify(profile_cleanup_avatar(str_repeat('a',32).'.png',$model),'referenced generated file protected');
foreach (['rollback_throw','rollback_false'] as $fault) {
 $db=new ProfileFaultPdo();$db->fault=$fault;$model=new ProfileModel($db);
 try{$model->changePassword(7,'wrong','Changed123');throw new LogicException('fault missing');}catch(ApiException $e){verify($e->status===500 && !$model->cleanupSafe(),'validation rollback unknown is not retry-safe422');}
}
foreach([['name'=>str_repeat('😀',50),'max'=>50],['name'=>"e\u{0301}",'max'=>1]] as $case)verify(mb_strlen(profile_text($case['name'],'name',$case['max'],true))<=$case['max'],'NFC codepoint normalization');
try{profile_passwords(['current_password'=>'Old12345','password'=>'New12345','password_confirmation'=>'wrong']);throw new LogicException('missing validation');}catch(ApiException $e){verify(isset($e->errors['password_confirmation']),'password confirm field');}
echo "PASS: $checks profile validation/outcome injected checks (no HTTP/physical disconnect).\n";
