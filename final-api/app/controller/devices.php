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

    public function store(array $input, array $query = []): void
    {
        $this->allowOnly($query, []);
        upload_require_multipart_request();
        upload_require_request_within_post_limit();
        $step = $input['step'] ?? null;
        if (!in_array($step, ['validate', 'create'], true)) {
            throw new ApiException(422, 'Bước đăng ký không hợp lệ.', ['step' => 'Hãy chọn validate hoặc create.']);
        }
        $data = $this->validateFields($input, true);
        $this->checkDeviceType($data['device_type_id']);
        $this->checkCodePrefix($data['code'], $data['device_type_id']);
        $this->checkDuplicates($this->model->duplicateCode($data['code']));
        if ($step === 'validate') {
            json_response(true, 'Thông tin hợp lệ.', ['valid' => true]);
        }
        if (!isset($_FILES['image'])) {
            throw new ApiException(422, 'Dữ liệu không hợp lệ.', ['image' => 'Hãy chọn ảnh thiết bị.']);
        }
        $filename = upload_save_image($_FILES['image'], 'image', 'device');
        try {
            $result = $this->model->create($data, $filename);
        } catch (Throwable $e) {
            @unlink(upload_destination_path('device') . DIRECTORY_SEPARATOR . $filename);
            throw $e;
        }
        $this->checkDuplicates($result['duplicates'] ?? []);
        json_response(true, 'Bạn đã đăng ký thành công thiết bị.', $result['item'], 201);
    }

    public function update(array $input, array $query): void
    {
        $id = $this->queryInteger($query['id'] ?? null, 'id');
        $this->allowOnly($query, ['id']);
        upload_require_multipart_request();
        upload_require_request_within_post_limit();
        $step = $input['step'] ?? null;
        if (!in_array($step, ['validate', 'update'], true)) {
            throw new ApiException(422, 'Bước sửa không hợp lệ.', ['step' => 'Hãy chọn validate hoặc update.']);
        }
        $data = $this->validateFields($input, false);
        if (array_key_exists('device_type_id', $data)) {
            $this->checkDeviceType($data['device_type_id']);
            $this->checkCodePrefix($data['code'], $data['device_type_id']);
        }
        $newImage = null;
        if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $newImage = upload_save_image($_FILES['image'], 'image', 'device');
        }
        try {
            if ($step === 'validate') {
                $item = $this->model->find($id);
                if ($item === null) throw new ApiException(404, 'Không tìm thấy thiết bị.');
                if ($item['loan_status'] !== 'free') throw new ApiException(409, 'Thiết bị đang được mượn, không thể sửa.');
                $this->checkDuplicates($this->model->duplicateCode($data['code'], $id));
                json_response(true, 'Thông tin hợp lệ.', ['valid' => true]);
            }
            $result = $this->model->update($id, $data, $newImage);
            if ($result['status'] === 404) throw new ApiException(404, 'Không tìm thấy thiết bị.');
            if ($result['status'] === 409) throw new ApiException(409, 'Thiết bị đang được mượn hoặc dữ liệu thay đổi. Hãy tải lại.');
            $this->checkDuplicates($result['duplicates'] ?? []);
            json_response(true, 'Bạn đã cập nhật thành công thiết bị.', $result['item']);
        } catch (Throwable $e) {
            if ($newImage) @unlink(upload_destination_path('device') . DIRECTORY_SEPARATOR . $newImage);
            throw $e;
        }
    }

    private function validateFields(array $input, bool $create): array
    {
        $errors = [];
        $code = $input['code'] ?? '';
        if (!is_string($code) || !preg_match('/\A[A-Z0-9]{6}\z/', $code)) {
            $errors['code'] = 'Mã thiết bị phải đúng 6 ký tự chữ in hoa/chữ số.';
        }
        $deviceTypeId = null;
        if (array_key_exists('device_type_id', $input) && $input['device_type_id'] !== '' && $input['device_type_id'] !== null) {
            if (filter_var($input['device_type_id'], FILTER_VALIDATE_INT) === false) $errors['device_type_id'] = 'Loại không hợp lệ.';
            else $deviceTypeId = (int)$input['device_type_id'];
        } elseif ($create) {
            $errors['device_type_id'] = 'Hãy chọn loại thiết bị.';
        }
        $name = $input['name'] ?? '';
        if (is_string($name)) $name = preg_replace('/\A[\p{Z}\x09-\x0D\x{FEFF}]+|[\p{Z}\x09-\x0D\x{FEFF}]+\z/u', '', $name);
        if (!is_string($name) || $name === '') $errors['name'] = 'Hãy nhập tên thiết bị.';
        elseif (mb_strlen($name,'UTF-8') > 100) $errors['name'] = 'Không nhập quá 100 ký tự.';
        $description = array_key_exists('description',$input) ? $input['description'] : '';
        if (is_string($description)) $description = preg_replace('/\A[\p{Z}\x09-\x0D\x{FEFF}]+|[\p{Z}\x09-\x0D\x{FEFF}]+\z/u', '', $description);
        if (!is_string($description) || $description === '') $errors['description'] = 'Hãy nhập mô tả.';
        elseif (mb_strlen($description,'UTF-8') > 1000) $errors['description'] = 'Không nhập quá 1000 ký tự.';
        $flag = $input['available_flag'] ?? ($create ? '1' : null);
        if ($flag === null || $flag === '') $flag = $create ? 1 : null;
        if ($flag !== null && !in_array((string)$flag, ['0','1'], true)) $errors['available_flag'] = 'Tình trạng không hợp lệ.';
        if ($errors) throw new ApiException(422, 'Thông tin không hợp lệ.', $errors);
        $data = ['code'=>$code,'name'=>$name,'description'=>$description];
        if ($deviceTypeId !== null) $data['device_type_id'] = $deviceTypeId;
        if ($flag !== null) $data['available_flag'] = (int)$flag;
        return $data;
    }

    private function checkDeviceType(int $id): void
    {
        $stmt = $this->model->db()->prepare('SELECT id FROM device_types WHERE id = :id');
        $stmt->execute(['id'=>$id]);
        if ($stmt->fetchColumn() === false) throw new ApiException(422, 'Loại không tồn tại.', ['device_type_id'=>'Loại thiết bị không tồn tại.']);
    }

    private function checkCodePrefix(string $code, int $typeId): void
    {
        $stmt = $this->model->db()->prepare('SELECT code FROM device_types WHERE id = :id');
        $stmt->execute(['id'=>$typeId]);
        $prefix = substr((string)$stmt->fetchColumn(), 0, 2);
        if (substr($code,0,2) !== $prefix) {
            throw new ApiException(422, 'Mã không hợp lệ.', ['code'=>'Hai ký tự đầu phải bằng mã loại.']);
        }
    }

    private function checkDuplicates(array $fields): void
    {
        if ($fields) throw new ApiException(422, 'Thông tin đã tồn tại.', ['code'=>'Mã thiết bị đã tồn tại.']);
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
    $method = require_method(['GET', 'POST', 'DELETE']);
    require_csrf_for_write_methods();
    $pdo = auth_prepare_db(db());
    require_admin($pdo);

    $controller = new DeviceController(new DeviceModel($pdo));
    switch ($method) {
        case 'GET':
            isset($_GET['id']) ? $controller->show($_GET) : $controller->index($_GET);
            break;
        case 'POST':
            isset($_GET['id']) ? $controller->update($_POST, $_GET) : $controller->store($_POST, $_GET);
            break;

        case 'DELETE':
            $controller->destroy($_GET);
            break;
    }
}
