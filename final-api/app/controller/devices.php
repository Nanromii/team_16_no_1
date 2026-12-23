<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/upload.php';
require_once __DIR__ . '/../model/devices.php';

/*
 * Thiết bị: GET list/detail, DELETE, POST validate/create/update.
 */
class DeviceController
{
    private DeviceModel $model;

    public function __construct(DeviceModel $model)
    {
        $this->model = $model;
    }

    public function index(array $filters, array $pagination): void
    {
        $keyword = $filters['q'] ?? '';
        if (!is_string($keyword)) {
            $keyword = '';
        }
        json_response(
            true,
            'Danh sách thiết bị đã tải.',
            $this->model->search($keyword, $filters, $pagination)
        );
    }

    public function show(int $id): void
    {
        $device = $this->model->find($id);
        if ($device === null) {
            throw new ApiException(404, 'Không tìm thấy thiết bị.');
        }

        json_response(true, 'Thiết bị đã tải.', $device);
    }

    public function validate(array $input, array $file): void
    {
        $errors = [];

        try {
            $this->validateDeviceInput($input, false);
        } catch (ApiException $exception) {
            if ($exception->status !== 422) {
                throw $exception;
            }
            $errors = array_merge($errors, $exception->errors);
        }

        try {
            $this->validateImage($file, true);
        } catch (ApiException $exception) {
            if ($exception->status !== 422) {
                throw $exception;
            }
            $errors = array_merge($errors, $exception->errors);
        }

        if ($errors !== []) {
            throw new ApiException(422, 'Dữ liệu thiết bị không hợp lệ.', $errors);
        }

        json_response(true, 'Dữ liệu thiết bị hợp lệ.', ['valid' => true], 200);
    }

    public function create(array $input, array $file): void
    {
        $data = $this->validateDeviceInput($input, true);
        $imageInfo = $this->validateImage($file, true);

        $filename = null;
        try {
            $filename = upload_save_image($file, 'image', 'device');
            $result = $this->model->create([
                'code' => $data['code'],
                'device_type_id' => $data['device_type_id'],
                'name' => $data['name'],
                'description' => $data['description'],
                'available_flag' => $data['available_flag'],
            ], $filename);
        } catch (Throwable $exception) {
            if ($filename !== null) {
                try {
                    upload_remove_image($filename, 'device');
                } catch (Throwable $cleanupException) {
                    error_log('Device image cleanup failed: ' . $cleanupException);
                }
            }
            throw $exception;
        }

        if ($result['status'] !== 201) {
            if ($result['status'] === 409) {
                throw new ApiException(409, 'Dữ liệu đang được thay đổi. Hãy tải lại dữ liệu trước khi thử lại.');
            }
            throw new ApiException(422, $result['message'] ?? 'Dữ liệu thiết bị không hợp lệ.', $result['errors'] ?? []);
        }

        json_response(true, 'Thiết bị đã được đăng ký.', ['id' => $result['id'], 'image' => $result['image']], 201);
    }

    public function update(array $input, array $file, int $id): void
    {
        $data = $this->validateDeviceInput($input, false, $id);

        $newImageFileName = null;
        if (isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE && $file['error'] !== UPLOAD_ERR_OK) {
            $imageInfo = $this->validateImage($file, false);
            $newImageFileName = null;
        } elseif (isset($file['error']) && $file['error'] === UPLOAD_ERR_OK) {
            $imageInfo = $this->validateImage($file, false);
            $filename = null;
            try {
                $filename = upload_save_image($file, 'image', 'device');
                $newImageFileName = $filename;
            } catch (Throwable $exception) {
                if ($filename !== null) {
                    try {
                        upload_remove_image($filename, 'device');
                    } catch (Throwable $cleanupException) {
                        error_log('Device image cleanup failed: ' . $cleanupException);
                    }
                }
                throw $exception;
            }
        }

        $result = $this->model->update($id, [
            'code' => $data['code'] ?? null,
            'device_type_id' => $data['device_type_id'] ?? null,
            'name' => $data['name'] ?? null,
            'description' => $data['description'] ?? null,
            'available_flag' => $data['available_flag'] ?? null,
        ], $newImageFileName);

        if ($result['status'] !== 200) {
            if ($result['status'] === 409) {
                throw new ApiException(409, $result['message'] ?? 'Dữ liệu đang được thay đổi. Hãy tải lại dữ liệu trước khi thử lại.');
            }
            if ($result['status'] === 404) {
                throw new ApiException(404, $result['message'] ?? 'Không tìm thấy thiết bị.');
            }
            throw new ApiException(422, $result['message'] ?? 'Dữ liệu thiết bị không hợp lệ.', $result['errors'] ?? []);
        }

        json_response(true, 'Thiết bị đã được cập nhật.', ['id' => $result['id']], 200);
    }

    public function destroy(int $id): void
    {
        $device = $this->model->find($id);
        if ($device === null) {
            throw new ApiException(404, 'Không tìm thấy thiết bị.');
        }

        if ($this->model->hasHistory($id)) {
            throw new ApiException(
                409,
                'Thiết bị đã có lịch sử mượn hoặc đang được mượn, không thể xóa.'
            );
        }

        try {
            $result = $this->model->delete($id);
        } catch (PDOException $exception) {
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);
            if ($driverCode === 1451) {
                throw new ApiException(
                    409,
                    'Thiết bị đã có lịch sử mượn hoặc đang được mượn, không thể xóa.'
                );
            }
            throw $exception;
        }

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
            json_response(true, 'Thiết bị đã được xóa; ảnh đang chờ dọn.', ['cleanup' => 'pending'], 202);
        }

        json_response(true, 'Thiết bị đã được xóa.', null);
    }

    private function validateDeviceInput(array $input, bool $create, ?int $excludeId = null): array
    {
        $errors = [];

        $code = $input['code'] ?? null;
        if (!is_string($code) || !preg_match('/^[A-Z0-9]{6}$/', $code)) {
            $errors['code'] = 'Mã thiết bị phải đúng 6 ký tự, chữ in hoa A–Z hoặc chữ số 0–9.';
        } else {
            if ($this->model->codeExists($code, $excludeId)) {
                $errors['code'] = 'Mã thiết bị đã tồn tại.';
            }
        }

        $deviceTypeId = $input['device_type_id'] ?? null;
        if (!is_numeric($deviceTypeId) || (int) $deviceTypeId < 1) {
            $errors['device_type_id'] = 'Hãy chọn loại thiết bị.';
        } else {
            if (!$this->model->typeExists((int) $deviceTypeId)) {
                $errors['device_type_id'] = 'Loại thiết bị không tồn tại.';
            } elseif (isset($errors['code']) === false) {
                $typeCode = $this->model->typeCode((int) $deviceTypeId);
                if ($typeCode !== null && str_starts_with($code, $typeCode) === false) {
                    $errors['code'] = 'Mã thiết bị phải bắt đầu bằng mã loại thiết bị (' . $typeCode . ').';
                }
            }
        }

        $name = $input['name'] ?? null;
        if (!is_string($name) || trim($name) === '') {
            $errors['name'] = 'Hãy nhập tên thiết bị.';
        } elseif (mb_strlen(trim($name), 'UTF-8') > 100) {
            $errors['name'] = 'Tên thiết bị không quá 100 ký tự.';
        }

        $description = $input['description'] ?? null;
        if (!is_string($description)) {
            $errors['description'] = 'Hãy nhập mô tả.';
        } elseif (mb_strlen(trim($description), 'UTF-8') > 1000) {
            $errors['description'] = 'Mô tả không quá 1000 ký tự.';
        }

        $availableFlag = $input['available_flag'] ?? null;
        if (!in_array($availableFlag, [0, 1], true)) {
            $availableFlag = 1;
        }

        if ($errors !== []) {
            throw new ApiException(422, 'Dữ liệu thiết bị không hợp lệ.', $errors);
        }

        return [
            'code' => trim($code),
            'device_type_id' => (int) $deviceTypeId,
            'name' => trim($name),
            'description' => trim($description),
            'available_flag' => $availableFlag,
        ];
    }

    private function validateImage(array $file, bool $required): void
    {
        $error = $file['error'] ?? null;
        if ($required) {
            if (!is_array($file) || $error === null || $error === UPLOAD_ERR_NO_FILE) {
                throw new ApiException(422, 'Dữ liệu ảnh không hợp lệ.', [
                    'image' => 'Hãy chọn ảnh thiết bị.',
                ]);
            }
        } else {
            if (!is_array($file) || $error === null || $error === UPLOAD_ERR_NO_FILE) {
                return; // Không bắt buộc khi sửa; giữ ảnh cũ.
            }
        }

        try {
            upload_validate_image_file($file, 'image', 'device');
        } catch (ApiException $exception) {
            if ($exception->status !== 422) {
                throw $exception;
            }
            $imageError = $exception->errors['image'] ?? '';
            $message = str_contains($imageError, 'vượt quá')
                ? 'Ảnh thiết bị không vượt quá 2MB.'
                : 'Ảnh thiết bị phải là ảnh jpg, jpeg, png hoặc gif.';
            throw new ApiException(422, 'Dữ liệu ảnh không hợp lệ.', [
                'image' => $message,
            ]);
        }
    }

    private function allowedPostFields(bool $create): array
    {
        return $create
            ? ['step', 'code', 'device_type_id', 'name', 'description', 'available_flag']
            : ['step', 'code', 'device_type_id', 'name', 'description', 'available_flag'];
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'DELETE', 'POST']);

    if ($method === 'POST') {
        upload_require_multipart_request();
        upload_require_request_within_post_limit();
        if (array_key_exists('id', $_GET)) {
            throw new ApiException(422, 'Tạo thiết bị không nhận ID.', [
                'id' => 'Không gửi ID khi tạo thiết bị.',
            ]);
        }
    } elseif ($method === 'DELETE') {
        classroom_validate_query($_GET, ['id']);
    } elseif (array_key_exists('id', $_GET)) {
        classroom_validate_query($_GET, ['id']);
    } else {
        classroom_validate_query($_GET, ['q', 'device_type_id', 'available_flags', 'loan_statuses', 'page', 'per_page']);
    }

    $db = auth_prepare_db(db());
    require_admin($db);

    if ($method === 'POST') {
        require_csrf();
        $controller = new DeviceController(new DeviceModel($db));
        $file = $_FILES['image'] ?? [];
        $step = $_POST['step'] ?? null;
        if (!is_string($step) || !in_array($step, ['validate', 'create', 'update'], true)) {
            throw new ApiException(422, 'Step không hợp lệ.', [
                'step' => 'Step phải là validate, create hoặc update.',
            ]);
        }

        $input = [];
        foreach ($_POST as $key => $value) {
            if (!is_array($value)) {
                $input[$key] = $value;
            }
        }

        if ($step === 'validate') {
            $controller->validate($input, $file);
        } elseif ($step === 'create') {
            $controller->create($input, $file);
        } else {
            // step === 'update' uses query id
            classroom_validate_query($_GET, ['id']);
            $id = positive_integer($_GET['id'] ?? null, 'id');
            $controller->update($input, $file, $id);
        }
    }

    $controller = new DeviceController(new DeviceModel($db));
    if ($method === 'DELETE') {
        require_csrf();
        $id = positive_integer($_GET['id'] ?? null, 'id');
        $controller->destroy($id);
    }

    if (array_key_exists('id', $_GET)) {
        $id = positive_integer($_GET['id'], 'id');
        $controller->show($id);
    }

    $filters = [
        'q' => $_GET['q'] ?? '',
        'device_type_id' => $_GET['device_type_id'] ?? null,
        'available_flags' => $_GET['available_flags'] ?? null,
        'loan_statuses' => $_GET['loan_statuses'] ?? null,
    ];
    $pagination = classroom_pagination($_GET);
    $controller->index($filters, $pagination);
}
