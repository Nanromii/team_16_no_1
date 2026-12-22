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

    public function store(array $input, array $query = []): never
    {
        if (array_key_exists('id', $query)) {
            throw new ApiException(400, 'Không nhận ID khi đăng ký.');
        }
        $this->allowOnly($query, []);
        $step = $input['step'] ?? null;
        if (!in_array($step, ['validate', 'create'], true)) {
            throw new ApiException(422, 'Bước đăng ký không hợp lệ.', ['step' => 'Hãy chọn validate hoặc create.']);
        }
        if (array_key_exists('id', $input)) {
            throw new ApiException(422, 'Không nhận ID khi đăng ký.', ['id' => 'ID do hệ thống cấp.']);
        }

        $data = $this->validateFields($input);
        $this->checkDuplicates($this->model->duplicateFields($data['code'], $data['name']));
        if ($step === 'validate') {
            json_response(true, 'Thông tin hợp lệ.', ['valid' => true]);
        }

        $result = $this->model->create($data);
        $this->checkDuplicates($result['duplicates']);
        json_response(true, 'Bạn đã đăng ký thành công loại thiết bị.', [
            'id' => $result['id'], ...$data, 'device_count' => 0,
        ], 201);
    }

    public function update(array $input, array $query): never
    {
        $id = $this->recordId($query);
        if (!in_array($input['step'] ?? null, ['validate', 'update'], true)) {
            throw new ApiException(422, 'Bước sửa không hợp lệ.', ['step' => 'Hãy chọn validate hoặc update.']);
        }
        // Target and audit/count are exclusively server-owned; reject rather than trust them.
        foreach (array_diff(array_keys($input), ['step', 'code', 'name', 'max_hours', 'description']) as $field) {
            throw new ApiException(422, 'Trường dữ liệu không được hỗ trợ.', [$field => 'Không nhận trường này khi sửa.']);
        }
        $data = $this->validateFields($input);
        if ($input['step'] === 'validate') {
            $item = $this->model->find($id);
            if ($item === null) {
                throw new ApiException(404, 'Không tìm thấy loại thiết bị.');
            }
            if ($item['code'] !== $data['code'] && $item['device_count'] > 0) {
                $this->codeInUse();
            }
            $this->checkDuplicates($this->model->duplicateFields($data['code'], $data['name'], $id));
            json_response(true, 'Thông tin hợp lệ.', ['valid' => true]);
        }
        $result = $this->model->update($id, $data);
        if ($result['status'] === 404) {
            throw new ApiException(404, 'Không tìm thấy loại thiết bị.');
        }
        if (!empty($result['in_use'])) {
            $this->codeInUse();
        }
        $this->checkDuplicates($result['duplicates'] ?? []);
        if ($result['status'] === 409) {
            throw new ApiException(409, 'Dữ liệu đang được thay đổi. Hãy tải lại dữ liệu trước khi thử lại.');
        }
        json_response(true, 'Bạn đã cập nhật thành công loại thiết bị.', $result['item']);
    }

    private function codeInUse(): never
    {
        throw new ApiException(409, 'Loại thiết bị đang có thiết bị, không thể đổi mã.',
            ['code' => 'Loại thiết bị đang có thiết bị, không thể đổi mã. Hãy tải lại dữ liệu.']);
    }

    private function validateFields(array $input): array
    {
        $errors = [];
        $code = $input['code'] ?? '';
        if ($code === '') {
            $errors['code'] = 'Hãy nhập mã loại.';
        } elseif (!is_string($code) || !preg_match('/\A[A-Z]{2}\z/', $code)) {
            $errors['code'] = 'Mã loại phải gồm đúng 2 chữ in hoa.';
        }

        $name = $input['name'] ?? '';
        if (is_string($name)) {
            // Match String.trim() on the form, including non-breaking spaces.
            $name = preg_replace('/\A[\p{Z}\x09-\x0D\x{FEFF}]+|[\p{Z}\x09-\x0D\x{FEFF}]+\z/u', '', $name);
        }
        if (!is_string($name) || $name === '') {
            $errors['name'] = 'Hãy nhập tên loại.';
        } elseif (mb_strlen($name, 'UTF-8') > 50) {
            $errors['name'] = 'Không nhập quá 50 ký tự.';
        }

        $hours = $input['max_hours'] ?? null;
        if ($hours === null || $hours === '') {
            $errors['max_hours'] = 'Hãy nhập số giờ mượn tối đa.';
        } elseif (!is_int($hours) || $hours < 1 || $hours > 168) {
            $errors['max_hours'] = 'Số giờ phải là số nguyên từ 1 đến 168 (7 ngày).';
        }

        $description = array_key_exists('description', $input) ? $input['description'] : '';
        if (is_string($description)) {
            $description = preg_replace('/\A[\p{Z}\x09-\x0D\x{FEFF}]+|[\p{Z}\x09-\x0D\x{FEFF}]+\z/u', '', $description);
        }
        if (!is_string($description)) {
            $errors['description'] = 'Mô tả phải là chuỗi ký tự.';
        } elseif (mb_strlen($description, 'UTF-8') > 500) {
            $errors['description'] = 'Không nhập quá 500 ký tự.';
        }
        if ($errors) {
            throw new ApiException(422, 'Thông tin không hợp lệ.', $errors);
        }

        // Never pass through audit columns, role, device_count or other client fields.
        return ['code' => $code, 'name' => $name, 'max_hours' => $hours, 'description' => $description];
    }

    private function checkDuplicates(array $fields): void
    {
        if ($fields) {
            $messages = ['code' => 'Mã loại đã tồn tại.', 'name' => 'Tên loại đã tồn tại.'];
            throw new ApiException(422, 'Thông tin đã tồn tại.', array_intersect_key($messages, array_flip($fields)));
        }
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
    $method = require_method(['GET', 'POST', 'PUT', 'DELETE']);
    require_csrf_for_write_methods();
    $pdo = auth_prepare_db(db());
    require_admin($pdo);

    $controller = new DeviceTypeController(new DeviceTypeModel($pdo));
    switch ($method) {
        case 'GET':
            isset($_GET['id']) ? $controller->show($_GET) : $controller->index($_GET);
            break;
        case 'POST':
            $controller->store(read_json_body(), $_GET);
            break;
        case 'PUT':
            $controller->update(read_json_body(), $_GET);
            break;
        case 'DELETE':
            $controller->destroy($_GET);
            break;
    }
}
