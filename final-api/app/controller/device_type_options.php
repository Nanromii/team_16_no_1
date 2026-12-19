<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../model/device_types.php';

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['GET']);
    $pdo = auth_prepare_db(db());
    require_admin($pdo);

    if ($_GET !== []) {
        throw new ApiException(422, 'Danh sách tùy chọn loại thiết bị không nhận tham số truy vấn.');
    }
    $model = new DeviceTypeModel($pdo);
    json_response(true, 'Đã tải các tùy chọn loại thiết bị.', ['items' => $model->options()]);
}
