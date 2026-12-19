<?php
declare(strict_types=1);

// CLI only; run on a private, freshly seeded database before the HTTP deletion tests.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../final-api/app/controller/device_types.php';

function check(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException('Không đạt: ' . $label);
    }
    echo "Đạt: $label\n";
}

function testDb(): PDO
{
    $dsn = getenv('NO1_TEST_DSN');
    if (!$dsn || !preg_match('/^mysql:host=127\.0\.0\.1;port=\d+;dbname=final_course_c02;charset=utf8mb4$/D', $dsn)) {
        throw new RuntimeException('Cần NO1_TEST_DSN trỏ đến DB local riêng final_course_c02.');
    }
    return auth_prepare_db(new PDO($dsn, getenv('NO1_TEST_USER') ?: 'root', getenv('NO1_TEST_PASS') ?: '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]));
}

$db = testDb();
$model = new DeviceTypeModel($db);
$rows = $db->query('SELECT id, code, name, max_hours FROM device_types ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
check(array_column($rows, 'id') === range(21, 1), 'Đủ 21 loại seed');
check($model->options() === $rows, 'Options chỉ 4 trường, đủ 21 loại');
$counts = $db->query('SELECT device_type_id, COUNT(*) FROM devices GROUP BY device_type_id')->fetchAll(PDO::FETCH_KEY_PAIR);
check(array_sum($counts) === 24 && $counts[4] === 2 && !isset($counts[21]), '24 thiết bị, gồm Micro hỏng và loại trống');
foreach ([10, 20] as $size) {
    foreach ([1, 2, 3, 100] as $page) {
        $params = pagination_params(['page' => $page, 'per_page' => $size]);
        $result = $model->search('', $params);
        $expected = array_slice($rows, $params['offset'], $size);
        check(array_column($result['items'], 'id') === array_column($expected, 'id') && $result['pagination'] === [
            'page' => $page, 'per_page' => $size, 'total' => 21, 'total_pages' => $size === 10 ? 3 : 2,
        ], "Trang $page, $size dòng, ID giảm dần và tổng độc lập số thiết bị");
        foreach ($result['items'] as $item) {
            if ($item['device_count'] !== ($counts[$item['id']] ?? 0)) {
                throw new RuntimeException('Sai số thiết bị loại ' . $item['id']);
            }
        }
    }
}
$first = pagination_params(['per_page' => 10]);
foreach (['mc' => [1], 'chiếu' => [1], 'Máy' => [14, 11, 5, 1], 'không có' => [], '%' => [], '_' => [], '!' => []] as $q => $ids) {
    $result = $model->search($q, $first);
    check(array_column($result['items'], 'id') === $ids && $result['pagination']['total'] === count($ids)
        && $result['pagination']['total_pages'] === 1, "Từ khóa: $q");
}
check($model->find(4) === $model->search('Micro', $first)['items'][0] && $model->find(9999) === null, 'Chi tiết và ID không tồn tại');

// Exercise literal wildcard matches and a competing transaction, without committing seed changes.
$other = testDb();
$other->exec('SET SESSION innodb_lock_wait_timeout = 1');
$writer = new DeviceTypeModel($other);
$db->beginTransaction();
try {
    $db->exec("UPDATE device_types SET name = 'Mẫu 10%_!' WHERE id = 21");
    foreach (['%', '_', '!', '%_!'] as $literal) {
        check(array_column($model->search($literal, $first)['items'], 'id') === [21], "Ký tự nguyên văn: $literal");
    }
    check($writer->delete(21) === DeviceTypeDeleteResult::Conflict && !$other->inTransaction(), 'Khóa cạnh tranh được rollback');
} finally {
    $db->rollBack();
}
check($model->find(21)['name'] === 'Đồng hồ đo', 'Loại trống vẫn còn sau tranh chấp');
check($model->delete(4) === DeviceTypeDeleteResult::InUse && $model->find(4)['device_count'] === 2, 'Không xóa loại có thiết bị');
check($model->delete(9999) === DeviceTypeDeleteResult::NotFound, 'Xóa ID không tồn tại');
