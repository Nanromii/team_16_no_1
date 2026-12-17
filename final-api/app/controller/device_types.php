<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../model/device_types.php';

class DeviceTypeController
{
    public function __construct(private DeviceTypeModel $model)
    {
    }

    public function store(array $input): never
    {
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
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    require_csrf_for_write_methods();
    $pdo = auth_prepare_db(db());
    require_admin($pdo);
    if (isset($_GET['id'])) {
        throw new ApiException(400, 'Không nhận ID khi đăng ký.');
    }
    $controller = new DeviceTypeController(new DeviceTypeModel($pdo));
    $controller->store(read_json_body());
}
