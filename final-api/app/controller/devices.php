<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/upload.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/devices.php';

class DeviceController
{
    public function __construct(private DeviceModel $model)
    {
    }

    public function index(array $query): void
    {
        $this->allowOnly($query, ['q', 'device_type_id', 'available_flags', 'loan_statuses', 'page', 'per_page']);

        if (array_key_exists('q', $query) && (!is_string($query['q']) || !mb_check_encoding($query['q'], 'UTF-8'))) {
            throw new ApiException(422, 'Từ khóa không hợp lệ.', ['q' => 'Hãy nhập tối đa 100 ký tự UTF-8.']);
        }
        $keyword = trim((string) ($query['q'] ?? ''));
        if (mb_strlen($keyword, 'UTF-8') > 100) {
            throw new ApiException(422, 'Từ khóa không hợp lệ.', ['q' => 'Hãy nhập tối đa 100 ký tự UTF-8.']);
        }

        $deviceTypeId = null;
        if (array_key_exists('device_type_id', $query) && $query['device_type_id'] !== '') {
            $deviceTypeId = $this->queryInteger($query['device_type_id'], 'device_type_id');
        }

        $availableFlags = $query['available_flags'] ?? [];
        if (!is_array($availableFlags)) {
            throw new ApiException(422, 'Trạng thái sử dụng phải là mảng.', ['available_flags' => 'Chọn 0 hoặc 1.']);
        }
        foreach ($availableFlags as $flag) {
            if (!is_string($flag) || !in_array($flag, ['0', '1'], true)) {
                throw new ApiException(422, 'Trạng thái sử dụng không hợp lệ.', ['available_flags' => 'Chọn 0 hoặc 1.']);
            }
        }

        $loanStatuses = $query['loan_statuses'] ?? [];
        if (!is_array($loanStatuses)) {
            throw new ApiException(422, 'Tình trạng mượn phải là mảng.', ['loan_statuses' => 'Chọn Đang rảnh hoặc Đang mượn.']);
        }
        foreach ($loanStatuses as $status) {
            if (!is_string($status) || !in_array($status, ['free', 'borrowed'], true)) {
                throw new ApiException(422, 'Tình trạng mượn không hợp lệ.', ['loan_statuses' => 'Chọn Đang rảnh hoặc Đang mượn.']);
            }
        }

        $page = $this->queryInteger($query['page'] ?? '1', 'page');
        $perPage = $query['per_page'] ?? '10';
        if (!in_array($perPage, ['10', '20'], true)) {
            throw new ApiException(422, 'Số dòng không hợp lệ.', ['per_page' => 'Hãy chọn 10 hoặc 20 dòng.']);
        }
        $pagination = pagination_params(['page' => $page, 'per_page' => $perPage]);

        json_response(true, 'Đã tải danh sách thiết bị.', $this->model->search(
            $keyword, $deviceTypeId, $availableFlags, $loanStatuses, $pagination
        ));
    }

    public function show(array $query): void
    {
        $this->allowOnly($query, ['id']);
        $item = $this->model->find($this->queryInteger($query['id'] ?? null, 'id'));
        if ($item === null) {
            throw new ApiException(404, 'Không tìm thấy thiết bị.');
        }
        json_response(true, 'Đã tải thiết bị.', $item);
    }

    public function destroy(array $query): void
    {
        $this->allowOnly($query, ['id']);
        $id = $this->queryInteger($query['id'] ?? null, 'id');
        $result = $this->model->delete($id);
        if ($result === 'not_found') {
            throw new ApiException(404, 'Không tìm thấy thiết bị.');
        }
        if ($result === 'in_use') {
            throw new ApiException(409, 'Thiết bị đã có lịch sử mượn hoặc đang được mượn, không thể xóa.');
        }
        if ($result === 'conflict') {
            throw new ApiException(409, 'Dữ liệu đang được thay đổi. Hãy tải lại danh sách trước khi thử lại.');
        }
        if (is_array($result) && $result['status'] === 'deleted' && $result['cleanup'] === 'pending') {
            json_response(true, 'Đã xóa thiết bị; ảnh đang chờ dọn.', ['cleanup' => 'pending'], 202);
        }
        json_response(true, 'Đã xóa thiết bị.');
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

    $controller = new DeviceController(new DeviceModel($pdo));
    switch ($method) {
        case 'GET':
            isset($_GET['id']) ? $controller->show($_GET) : $controller->index($_GET);
            break;
        case 'DELETE':
            $controller->destroy($_GET);
            break;
    }
}
