<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/device_types.php';

class DeviceTypeController
{
    public function __construct(private DeviceTypeModel $model)
    {
    }

    // C02: list filters and record IDs are mutually exclusive.
    public function index(array $query): void
    {
        $this->allowOnly($query, ['q', 'page', 'per_page']);
        if (is_string($query['q'] ?? null)) {
            $query['q'] = trim($query['q']);
        }
        try {
            $keyword = search_keyword($query);
        } catch (ApiException) {
            throw new ApiException(422, 'Từ khóa không hợp lệ.', ['q' => 'Hãy nhập tối đa 100 ký tự UTF-8.']);
        }

        $page = $this->queryInteger($query['page'] ?? '1', 'page');
        if ($page > 1000000) {
            throw new ApiException(422, 'Số trang không hợp lệ.', ['page' => 'Số trang tối đa là 1000000.']);
        }
        $perPage = $query['per_page'] ?? '10';
        if (!in_array($perPage, ['10', '20'], true)) {
            throw new ApiException(422, 'Số dòng không hợp lệ.', ['per_page' => 'Hãy chọn 10 hoặc 20 dòng.']);
        }
        $pagination = pagination_params(['page' => $page, 'per_page' => $perPage]);
        json_response(true, 'Đã tải danh sách loại thiết bị.', $this->model->search($keyword, $pagination));
    }

    public function show(array $query): void
    {
        $item = $this->model->find($this->recordId($query));
        if ($item === null) {
            throw new ApiException(404, 'Không tìm thấy loại thiết bị.');
        }
        json_response(true, 'Đã tải loại thiết bị.', $item);
    }

    public function destroy(array $query): void
    {
        match ($this->model->delete($this->recordId($query))) {
            DeviceTypeDeleteResult::Deleted => json_response(true, 'Đã xóa loại thiết bị.'),
            DeviceTypeDeleteResult::NotFound => throw new ApiException(404, 'Không tìm thấy loại thiết bị.'),
            DeviceTypeDeleteResult::InUse => throw new ApiException(409, 'Loại thiết bị đang có thiết bị, không thể xóa.'),
            DeviceTypeDeleteResult::Conflict => throw new ApiException(409, 'Dữ liệu đang được thay đổi. Hãy tải lại danh sách.'),
        };
    }

    private function recordId(array $query): int
    {
        $this->allowOnly($query, ['id']);
        return $this->queryInteger($query['id'] ?? null, 'id');
    }

    private function queryInteger(mixed $value, string $field): int
    {
        if (!is_string($value) || !preg_match('/^[1-9][0-9]*$/D', $value)
            || filter_var($value, FILTER_VALIDATE_INT) === false) {
            throw new ApiException(422, 'Tham số không hợp lệ.', [$field => 'Hãy nhập số nguyên dương.']);
        }
        return (int) $value;
    }

    private function allowOnly(array $query, array $fields): void
    {
        if (array_diff(array_keys($query), $fields) !== []) {
            throw new ApiException(422, 'Tham số truy vấn không được hỗ trợ.');
        }
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'DELETE']);
    require_csrf_for_write_methods();
    $pdo = auth_prepare_db(db());
    require_admin($pdo);

    $controller = new DeviceTypeController(new DeviceTypeModel($pdo));
    switch ($method) {
        case 'GET':
            isset($_GET['id']) ? $controller->show($_GET) : $controller->index($_GET);
            break;
        case 'DELETE':
            $controller->destroy($_GET);
            break;
    }
}
