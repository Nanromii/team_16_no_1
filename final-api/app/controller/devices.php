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

    public function suggestCode(array $query): void
    {
        $this->allowOnly($query, ['suggest_code', 'device_type_id']);
        if (($query['suggest_code'] ?? null) !== '1') {
            throw new ApiException(422, 'Tham số gợi ý không hợp lệ.', ['suggest_code' => 'Hãy gửi suggest_code=1.']);
        }
        $id = $this->writeId($query['device_type_id'] ?? null, 'device_type_id');
        json_response(true, 'Đã gợi ý mã thiết bị; mã chưa được giữ chỗ.', ['code' => $this->model->suggestCode($id)]);
    }

    public function store(array $input, array $query = []): void
    {
        $this->allowOnly($query, []);
        upload_require_multipart_request();
        upload_require_request_within_post_limit();
        $this->validatePostFields($input, true);
        $step = $input['step'] ?? null;
        if (!in_array($step, ['validate', 'create'], true)) {
            throw new ApiException(422, 'Bước đăng ký không hợp lệ.', ['step' => 'Hãy chọn validate hoặc create.']);
        }
        [$data, $filePayload] = $this->validateForm($input, true);
        $this->model->validateWrite($data);
        if ($step === 'validate') {
            json_response(true, 'Thông tin hợp lệ.', ['valid' => true]);
        }
        $item = $this->model->createMany($data, $filePayload['files'], $filePayload['field']);
        json_response(true, 'Bạn đã đăng ký thành công thiết bị.', $item, 201);
    }

    public function update(array $input, array $query): void
    {
        $this->allowOnly($query, ['id']);
        $id = $this->writeId($query['id'] ?? null, 'id');
        upload_require_multipart_request();
        upload_require_request_within_post_limit();
        $this->validatePostFields($input, false);
        $step = $input['step'] ?? null;
        if (!in_array($step, ['validate', 'update'], true)) {
            throw new ApiException(422, 'Bước sửa không hợp lệ.', ['step' => 'Hãy chọn validate hoặc update.']);
        }
        [$data, $filePayload, $deleteImageIds] = $this->validateForm($input, false);
        $legacyReplacement = ($filePayload['field'] ?? null) === 'image';
        if ($legacyReplacement && $deleteImageIds !== []) {
            throw new ApiException(422, 'Thông tin không hợp lệ.', [
                'delete_image_ids' => 'Không kết hợp ảnh thay thế cũ với danh sách xóa ảnh.',
            ]);
        }
        $this->model->validateWrite($data, $id, $deleteImageIds, $filePayload['count'] ?? 0, $legacyReplacement);
        if ($step === 'validate') {
            json_response(true, 'Thông tin hợp lệ.', ['valid' => true]);
        }
        $item = $this->model->updateMany($id, $data, $filePayload['files'] ?? [], $filePayload['field'] ?? null, $deleteImageIds);
        json_response(true, 'Bạn đã cập nhật thành công thiết bị.', $item);
    }

    private function validatePostFields(array $input, bool $create): void
    {
        $errors = [];
        foreach (array_diff(array_keys($input), ['step', 'code', 'device_type_id', 'name', 'description', 'available_flag', 'delete_image_ids']) as $field) {
            $errors[$field] = 'Không gửi trường ngoài hợp đồng; ID chỉ nằm trong query.';
        }
        if ($create && array_key_exists('delete_image_ids', $input)) {
            $errors['delete_image_ids'] = 'Danh sách xóa ảnh chỉ được gửi khi sửa thiết bị.';
        }
        $allowedFiles = ['image', 'images'];
        $unexpectedMessage = 'Chỉ gửi ảnh trong trường image hoặc images[].';
        foreach (array_diff(array_keys($_FILES), $allowedFiles) as $field) {
            $errors[$field] = $unexpectedMessage;
        }
        foreach (['image', 'images'] as $field) {
            if (array_key_exists($field, $input)) {
                $errors[$field] = 'Hãy gửi ảnh dưới dạng tệp, không phải trường văn bản.';
            }
        }
        if ($errors !== []) throw new ApiException(422, 'Thông tin không hợp lệ.', $errors);
    }

    /** Validate both steps identically, but never move/unlink a file during validate. */
    private function validateForm(array $input, bool $create): array
    {
        $errors = [];
        $data = [];
        $deleteImageIds = [];
        try {
            $data = $this->validateFields($input, $create);
        } catch (ApiException $error) {
            if ($error->status !== 422) throw $error;
            $errors = $error->errors;
        }
        if (!$create) {
            if (array_key_exists('delete_image_ids', $input)) {
                $rawIds = $input['delete_image_ids'];
                if (!is_array($rawIds) || !array_is_list($rawIds) || $rawIds === []) {
                    $errors['delete_image_ids'] = 'Danh sách ID ảnh xóa phải là mảng ID hợp lệ.';
                } else {
                    $seen = [];
                    foreach ($rawIds as $rawId) {
                        if (!is_string($rawId) || !preg_match('/^[1-9][0-9]*$/D', $rawId)
                            || filter_var($rawId, FILTER_VALIDATE_INT) === false
                            || (int) $rawId > 4294967295) {
                            $errors['delete_image_ids'] = 'Danh sách ID ảnh xóa chứa ID không hợp lệ.';
                            break;
                        }
                        $id = (int) $rawId;
                        if (isset($seen[$id])) {
                            $errors['delete_image_ids'] = 'Danh sách ID ảnh xóa không được trùng.';
                            break;
                        }
                        $seen[$id] = true;
                        $deleteImageIds[] = $id;
                    }
                }
            }
        }
        $fileResult = $create ? null : ['field' => null, 'files' => [], 'count' => 0];
        try {
            if ($create) {
                $fileResult = $this->extractCreateImages();
            } else {
                $hasSingle = array_key_exists('image', $_FILES);
                $hasMulti = array_key_exists('images', $_FILES);
                if ($hasSingle && $hasMulti) {
                    throw upload_field_error('images', 'Chỉ gửi một trong hai trường image hoặc images[].');
                }
                if ($hasSingle) {
                    if (!is_array($_FILES['image'])) {
                        throw upload_field_error('image', 'Tệp tải lên không hợp lệ.');
                    }
                    if (($_FILES['image']['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
                        // Native empty file input means keep existing images.
                    } else {
                        upload_validate_image_file($_FILES['image'], 'image', 'device');
                        $fileResult = ['field' => 'image', 'files' => [$_FILES['image']], 'count' => 1];
                    }
                } elseif ($hasMulti) {
                    $extracted = $this->extractUpdateImages();
                    $fileResult = $extracted;
                }
            }
        } catch (ApiException $error) {
            if ($error->status !== 422) throw $error;
            $errors = array_merge($errors, $error->errors);
        }
        if ($errors !== []) throw new ApiException(422, 'Thông tin không hợp lệ.', $errors);
        return $create ? [$data, $fileResult] : [$data, $fileResult, $deleteImageIds];
    }

    /**
     * Accept either backward-compatible single `image` or multi-file `images[]` (1..10).
     * Never trust client `multiple`, MIME, extension, or filename; validate every slot.
     */
    private function extractCreateImages(): array
    {
        $hasSingle = array_key_exists('image', $_FILES);
        $hasMulti = array_key_exists('images', $_FILES);
        if ($hasSingle && $hasMulti) {
            throw upload_field_error('images', 'Chỉ gửi một trong hai trường image hoặc images[].');
        }
        if (!$hasSingle && !$hasMulti) {
            throw upload_field_error('image', 'Hãy chọn ảnh thiết bị.');
        }
        if ($hasSingle) {
            if (!is_array($_FILES['image'])) {
                throw upload_field_error('image', 'Tệp tải lên không hợp lệ.');
            }
            upload_validate_image_file($_FILES['image'], 'image', 'device');
            return ['field' => 'image', 'files' => [$_FILES['image']]];
        }

        $raw = $_FILES['images'];
        $requiredKeys = ['name', 'type', 'tmp_name', 'error', 'size'];
        if (!is_array($raw)) {
            throw upload_field_error('images', 'Tệp tải lên không hợp lệ.');
        }
        foreach ($requiredKeys as $key) {
            if (!array_key_exists($key, $raw) || !is_array($raw[$key]) || !array_is_list($raw[$key])) {
                throw upload_field_error('images', 'Hãy gửi danh sách ảnh hợp lệ qua trường images[].');
            }
        }
        $count = count($raw['name']);
        foreach ($requiredKeys as $key) {
            if (count($raw[$key]) !== $count) {
                throw upload_field_error('images', 'Danh sách ảnh tải lên không đồng nhất.');
            }
        }
        if ($count < 1) {
            throw upload_field_error('images', 'Hãy chọn ít nhất 1 ảnh thiết bị.');
        }
        $allEmpty = true;
        foreach ($raw['error'] as $slotError) {
            if ($slotError !== UPLOAD_ERR_NO_FILE) {
                $allEmpty = false;
                break;
            }
        }
        if ($allEmpty) {
            throw upload_field_error('images', 'Hãy chọn ít nhất 1 ảnh thiết bị.');
        }
        if ($count > DeviceModel::MAX_CREATE_IMAGES) {
            throw upload_field_error('images', 'Chỉ được chọn tối đa ' . DeviceModel::MAX_CREATE_IMAGES . ' ảnh thiết bị.');
        }

        $files = [];
        for ($index = 0; $index < $count; ++$index) {
            $name = $raw['name'][$index];
            $type = $raw['type'][$index];
            $tmpName = $raw['tmp_name'][$index];
            $error = $raw['error'][$index];
            $size = $raw['size'][$index];
            if (!is_string($name) || !is_string($type) || !is_string($tmpName) || !is_int($error) || !is_int($size)) {
                throw upload_field_error('images', 'Ảnh thứ ' . ($index + 1) . ': Tệp tải lên không hợp lệ.');
            }
            $single = [
                'name' => $name,
                'type' => $type,
                'tmp_name' => $tmpName,
                'error' => $error,
                'size' => $size,
            ];
            try {
                upload_validate_image_file($single, 'images', 'device');
            } catch (ApiException $uploadError) {
                if ($uploadError->status === 422 && isset($uploadError->errors['images'])) {
                    throw upload_field_error('images', 'Ảnh thứ ' . ($index + 1) . ': ' . $uploadError->errors['images']);
                }
                throw $uploadError;
            }
            $files[] = $single;
        }

        return ['field' => 'images', 'files' => $files];
    }

    private function extractUpdateImages(): array
    {
        $raw = $_FILES['images'] ?? null;
        $requiredKeys = ['name', 'type', 'tmp_name', 'error', 'size'];
        if (!is_array($raw)) {
            throw upload_field_error('images', 'Tệp tải lên không hợp lệ.');
        }
        foreach ($requiredKeys as $key) {
            if (!array_key_exists($key, $raw) || !is_array($raw[$key]) || !array_is_list($raw[$key])) {
                throw upload_field_error('images', 'Hãy gửi danh sách ảnh hợp lệ qua trường images[].');
            }
        }
        $count = count($raw['name']);
        foreach ($requiredKeys as $key) {
            if (count($raw[$key]) !== $count) {
                throw upload_field_error('images', 'Danh sách ảnh tải lên không đồng nhất.');
            }
        }
        if ($count < 1 || $count > DeviceModel::MAX_CREATE_IMAGES) {
            throw upload_field_error('images', 'Hãy gửi từ 1 đến ' . DeviceModel::MAX_CREATE_IMAGES . ' ô ảnh hợp lệ.');
        }
        // Only a native, single empty input means no new images. Reject malformed
        // slots even when every error value claims UPLOAD_ERR_NO_FILE.
        $allEmpty = true;
        foreach ($raw['error'] as $slotError) {
            if ($slotError !== UPLOAD_ERR_NO_FILE) {
                $allEmpty = false;
                break;
            }
        }
        if ($allEmpty) {
            if ($count !== 1 || $raw['name'][0] !== '' || $raw['tmp_name'][0] !== ''
                || $raw['type'][0] !== '' || $raw['size'][0] !== 0) {
                throw upload_field_error('images', 'Ô ảnh trống không hợp lệ.');
            }
            return ['field' => null, 'files' => [], 'count' => 0];
        }

        $files = [];
        for ($index = 0; $index < $count; ++$index) {
            $name = $raw['name'][$index];
            $type = $raw['type'][$index];
            $tmpName = $raw['tmp_name'][$index];
            $error = $raw['error'][$index];
            $size = $raw['size'][$index];
            if (!is_string($name) || !is_string($type) || !is_string($tmpName) || !is_int($error) || !is_int($size)) {
                throw upload_field_error('images', 'Ảnh thứ ' . ($index + 1) . ': Tệp tải lên không hợp lệ.');
            }
            $single = [
                'name' => $name,
                'type' => $type,
                'tmp_name' => $tmpName,
                'error' => $error,
                'size' => $size,
            ];
            try {
                upload_validate_image_file($single, 'images', 'device');
            } catch (ApiException $uploadError) {
                if ($uploadError->status === 422 && isset($uploadError->errors['images'])) {
                    throw upload_field_error('images', 'Ảnh thứ ' . ($index + 1) . ': ' . $uploadError->errors['images']);
                }
                throw $uploadError;
            }
            $files[] = $single;
        }
        return ['field' => 'images', 'files' => $files, 'count' => count($files)];
    }

    private function validateFields(array $input, bool $create): array
    {
        $errors = [];
        $data = [];
        $code = $input['code'] ?? null;
        if (!is_string($code) || !preg_match('/\A[A-Z0-9]{6}\z/', $code)) {
            $errors['code'] = 'Mã thiết bị phải đúng 6 ký tự chữ in hoa/chữ số.';
        } else {
            $data['code'] = $code;
        }
        if ($create || array_key_exists('device_type_id', $input)) {
            try {
                $data['device_type_id'] = $this->writeId($input['device_type_id'] ?? null, 'device_type_id');
            } catch (ApiException $error) {
                $errors = array_merge($errors, $error->errors);
            }
        }
        foreach (['name' => 100, 'description' => 1000] as $field => $limit) {
            $value = $input[$field] ?? null;
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
                $errors[$field] = 'Hãy nhập văn bản UTF-8 hợp lệ.';
                continue;
            }
            if (class_exists('Normalizer')) {
                $value = Normalizer::normalize($value, Normalizer::FORM_C);
                if ($value === false) throw new ApiException(500, 'Không thể chuẩn hóa văn bản.');
            }
            $value = preg_replace('/\A[\p{Z}\x09-\x0D\x{FEFF}]+|[\p{Z}\x09-\x0D\x{FEFF}]+\z/u', '', $value);
            if ($value === null) throw new ApiException(500, 'Không thể chuẩn hóa văn bản.');
            if ($value === '' || mb_strlen($value, 'UTF-8') > $limit) {
                $errors[$field] = 'Hãy nhập từ 1 đến ' . $limit . ' ký tự.';
            } else {
                $data[$field] = $value;
            }
        }
        if (array_key_exists('available_flag', $input)) {
            if (!is_string($input['available_flag']) || !in_array($input['available_flag'], ['0', '1'], true)) {
                $errors['available_flag'] = 'Hãy chọn 0 hoặc 1.';
            } else {
                $data['available_flag'] = (int) $input['available_flag'];
            }
        } elseif ($create) {
            $data['available_flag'] = 1;
        }
        if ($errors !== []) throw new ApiException(422, 'Thông tin không hợp lệ.', $errors);
        return $data;
    }

    private function writeId(mixed $value, string $field): int
    {
        $id = $this->queryInteger($value, $field);
        if ($id > 4294967295) {
            throw new ApiException(422, 'Tham số không hợp lệ.', [$field => 'ID vượt giới hạn cho phép.']);
        }
        return $id;
    }

    private function allowOnly(array $query, array $fields): void
    {
        if (array_diff(array_keys($query), $fields) !== []) {
            throw new ApiException(422, 'Tham số truy vấn không được hỗ trợ.', ['query' => 'Không gửi tham số ngoài hợp đồng.']);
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
            if (array_key_exists('suggest_code', $_GET)) {
                $controller->suggestCode($_GET);
            } else {
                isset($_GET['id']) ? $controller->show($_GET) : $controller->index($_GET);
            }
            break;
        case 'POST':
            isset($_GET['id']) ? $controller->update($_POST, $_GET) : $controller->store($_POST, $_GET);
            break;

        case 'DELETE':
            $controller->destroy($_GET);
            break;
    }
}
