<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/b02_test_common.php';
$root=realpath($argv[1]??'');if(!$root)throw new RuntimeException('Pass isolated API copy');
$db=b02_database($root);
if(($argv[2]??'')==='create') {
    $db->prepare("INSERT INTO devices(code,device_type_id,name,description) VALUES('MCZ971',1,'B02 browser fixture','B02 browser fixture')")->execute();
    $id=(int)$db->lastInsertId();$filename='b02-browser-'.$id.'.png';
    if(!copy(__DIR__.'/../database/fixtures/device/seed-device-21.png',"$root/web/device/$filename"))throw new RuntimeException('Fixture image failed');
    $db->prepare('INSERT INTO device_images(device_id,file_name) VALUES(?,?)')->execute([$id,$filename]);
    echo $id;
} else {
    $s=$db->query("SELECT id FROM devices WHERE code='MCZ971'");
    foreach($s->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $db->prepare('DELETE FROM devices WHERE id=?')->execute([$id]);
        $file="$root/web/device/b02-browser-$id.png";if(is_file($file))unlink($file);
    }
    echo 'Browser fixtures cleaned';
}
