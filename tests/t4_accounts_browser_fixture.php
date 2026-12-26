<?php
declare(strict_types=1);
// CLI-only fixture lifecycle; same isolation/source/DSN checks as B02/B03 suites.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/b02_test_common.php';
$root=realpath($argv[1]??'') ?: throw new RuntimeException('Pass disposable API copy');
$db=b02_database($root);
$prefix='ALL01 account browser ';
if (($argv[2]??'') === 'create') {
    $tag=bin2hex(random_bytes(8)); $token=bin2hex(random_bytes(32)); $ids=[];
    foreach ([1,0] as $status) {
        $email='all01-browser-'.$tag.'-'.$status.'@example.invalid';
        $db->prepare('INSERT INTO users(email,password,name,introduction,status,activation_token,token_expired) VALUES(?,?,?,?,?,?,NOW()+INTERVAL 24 HOUR)')
            ->execute([$email,password_hash('Browser123',PASSWORD_DEFAULT),$prefix.$tag,'Disposable browser fixture',$status,$status===0?$token:'']);
        $ids[$status]=['id'=>(int)$db->lastInsertId(),'email'=>$email];
    }
    echo json_encode(['active'=>$ids[1],'pending'=>$ids[0],'token'=>$token],JSON_THROW_ON_ERROR);
} elseif (($argv[2]??'') === 'cleanup') {
    // Delete only explicitly supplied IDs and our fixture signature, never seed.
    foreach (array_slice($argv,3) as $id) {
        if (!ctype_digit($id)) throw new RuntimeException('Numeric owned fixture ID required');
        $db->prepare('DELETE FROM users WHERE id=? AND name LIKE ? AND email LIKE ?')
            ->execute([(int)$id,$prefix.'%','all01-browser-%@example.invalid']);
    }
    echo "Owned account browser fixtures cleaned.\n";
} else throw new RuntimeException('Expected create or cleanup');
