<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/upload.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/classroom.php';

class ClassroomController
{
    private ClassroomModel $model;

    public function __construct(ClassroomModel $model)
    {
        $this->model = $model;
    }

    public function create(array $input, array $file): void
    {
        $data = validate_classroom_input($input);
        $this->validateAvatar($file);

        $filename = null;
        try {
            $filename = upload_save_image($file, 'avatar', 'avatar');
            $classroom = $this->model->create([
                'name' => $data['name'],
                'building' => $data['building'],
                'description' => $data['description'],
                'avatar' => $filename,
            ]);
        } catch (Throwable $exception) {
            if ($filename !== null) {
                classroom_cleanup_failed_write($filename, $this->model);
            }
            throw classroom_write_exception($exception, $this->model->writeOutcome());
        }

        json_response(true, 'Phòng học đã được đăng ký.', $classroom, 201);
    }

    public function validate(array $input, array $file): void
    {
        $this->validateFieldsAndAvatar($input, $file, true);
        json_response(true, 'Dữ liệu phòng học hợp lệ.', ['valid' => true], 200);
    }

    public function validateUpdate(int $id, array $input, array $file): void
    {
        if ($this->model->find($id) === null) {
            throw new ApiException(404, 'Không tìm thấy phòng học.');
        }

        $this->validateFieldsAndAvatar($input, $file, false);
        json_response(true, 'Dữ liệu phòng học hợp lệ.', ['valid' => true], 200);
    }

    public function update(int $id, array $input, array $file): void
    {
        if ($this->model->find($id) === null) {
            throw new ApiException(404, 'Không tìm thấy phòng học.');
        }

        $validated = $this->validateFieldsAndAvatar($input, $file, false);
        $data = $validated['data'];
        $newFilename = null;

        try {
            if ($validated['has_new_avatar']) {
                $newFilename = upload_save_image($file, 'avatar', 'avatar');
            }

            $result = $this->model->update($id, [
                'name' => $data['name'],
                'building' => $data['building'],
                'description' => $data['description'],
                'avatar' => $newFilename,
            ]);
        } catch (Throwable $exception) {
            if ($newFilename !== null) {
                classroom_cleanup_failed_write($newFilename, $this->model);
            }
            throw classroom_write_exception($exception, $this->model->writeOutcome());
        }

        if ($result === null) {
            if ($newFilename !== null) {
                classroom_cleanup_failed_write($newFilename, $this->model);
            }
            throw new ApiException(404, 'Không tìm thấy phòng học.');
        }

        if ($newFilename !== null && $result['previous_avatar'] !== $newFilename) {
            classroom_cleanup_after_delete($result['previous_avatar'], $this->model);
        }

        json_response(true, 'Phòng học đã được cập nhật.', $result['classroom'], 200);
    }

    private function validateFieldsAndAvatar(array $input, array $file, bool $avatarRequired): array
    {
        $errors = [];
        $data = [];

        try {
            $data = validate_classroom_input($input);
        } catch (ApiException $exception) {
            if ($exception->status !== 422) {
                throw $exception;
            }
            $errors = array_merge($errors, $exception->errors);
        }

        $hasNewAvatar = false;
        try {
            $hasNewAvatar = $this->validateAvatar($file, $avatarRequired);
        } catch (ApiException $exception) {
            if ($exception->status !== 422) {
                throw $exception;
            }
            $errors = array_merge($errors, $exception->errors);
        }

        if ($errors !== []) {
            throw new ApiException(422, 'Dữ liệu phòng học không hợp lệ.', $errors);
        }

        return [
            'data' => $data,
            'has_new_avatar' => $hasNewAvatar,
        ];
    }

    private function validateAvatar(array $file, bool $required = true): bool
    {
        $error = $file['error'] ?? null;
        if ($error === null || $error === UPLOAD_ERR_NO_FILE) {
            if (!$required) {
                return false;
            }
            throw new ApiException(422, 'Dữ liệu ảnh không hợp lệ.', [
                'avatar' => 'Hãy chọn avatar.',
            ]);
        }

        try {
            upload_validate_image_file($file, 'avatar', 'avatar');
        } catch (ApiException $exception) {
            if ($exception->status !== 422) {
                throw $exception;
            }

            $avatarError = $exception->errors['avatar'] ?? '';
            $message = (str_contains($avatarError, 'vượt quá') || str_contains($avatarError, 'vượt giới hạn'))
                ? 'Avatar không vượt quá 2MB.'
                : 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.';
            throw new ApiException(422, 'Dữ liệu ảnh không hợp lệ.', [
                'avatar' => $message,
            ]);
        }

        return true;
    }

    public function index(string $building, string $keyword, array $pagination): void
    {
        json_response(
            true,
            'Danh sách phòng học đã tải.',
            $this->model->search($building, $keyword, $pagination)
        );
    }

    public function show(int $id): void
    {
        $classroom = $this->model->find($id);
        if ($classroom === null) {
            throw new ApiException(404, 'Không tìm thấy phòng học.');
        }

        json_response(true, 'Phòng học đã tải.', $classroom);
    }

    public function destroy(int $id): void
    {
        try {
            $deleted = $this->model->delete($id);
        } catch (Throwable $exception) {
            throw classroom_write_exception($exception, $this->model->writeOutcome());
        }

        if ($deleted === null) {
            throw new ApiException(404, 'Không tìm thấy phòng học.');
        }

        $cleanup = classroom_cleanup_after_delete(
            $deleted['avatar'],
            $this->model
        );
        if ($cleanup['status'] === 'pending') {
            json_response(
                true,
                'Phòng học đã được xóa; avatar đang chờ dọn.',
                ['cleanup' => 'pending'],
                202
            );
        }

        json_response(true, 'Phòng học đã được xóa.', null);
    }
}

function classroom_write_exception(Throwable $exception, ?string $outcome = null): Throwable
{
    if ($outcome === 'unknown') {
        // Do not advertise a retry-safe 409 when a COMMIT/rollback is uncertain.
        error_log('Classroom write outcome unknown: ' . $exception->getMessage());
        return new ApiException(500, 'Chưa xác định kết quả lưu phòng học. Hãy tải lại dữ liệu để đối chiếu.');
    }
    $driverCode = $exception instanceof PDOException ? (int) ($exception->errorInfo[1] ?? 0) : 0;
    if ($exception instanceof ClassroomHistoryConflict || $driverCode === 1451) {
        return new ApiException(409, 'Phòng học đã có lịch sử mượn thiết bị, không thể xóa.');
    }
    if (in_array($driverCode, [1205, 1213], true)) {
        return new ApiException(409, 'Phòng học đang được thay đổi. Hãy tải lại dữ liệu trước khi thử lại.');
    }
    return $exception;
}

function classroom_cleanup_failed_write(string $filename, object $model, ?callable $removeAvatar = null): array
{
    // A fresh read alone cannot prove that an in-flight/unknown COMMIT failed.
    // Retain and log in that case; only confirmed rollback (or no transaction)
    // permits reference-checked cleanup. Never mask the original write error.
    if (!in_array($model->writeOutcome(), ['not_started', 'rolled_back'], true)) {
        error_log('Classroom write outcome unknown; avatar retained for reconciliation: ' . $filename);
        return ['status' => 'pending'];
    }
    return classroom_cleanup_after_delete($filename, $model, $removeAvatar);
}

function classroom_avatar_filename_is_safe(string $filename): bool
{
    return preg_match('/^[a-f0-9]{32}\\.(?:jpg|jpeg|png|gif)$/D', $filename) === 1;
}

function classroom_remove_avatar(string $filename): bool
{
    if (!classroom_avatar_filename_is_safe($filename)) {
        return false;
    }

    $target = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'web'
        . DIRECTORY_SEPARATOR . 'avatar' . DIRECTORY_SEPARATOR . $filename;

    if (!is_file($target)) {
        return false;
    }

    if (!@unlink($target)) {
        throw new RuntimeException('Không thể unlink avatar phòng học.');
    }
    return true;
}

function classroom_cleanup_after_delete(
    string $filename,
    object $model,
    ?callable $removeAvatar = null
): array
{
    if (!classroom_avatar_filename_is_safe($filename)) {
        return ['status' => 'protected'];
    }

    try {
        if ($model->avatarIsReferenced($filename)) {
            return ['status' => 'kept'];
        }
    } catch (Throwable $exception) {
        error_log('Classroom avatar reference check failed for ' . $filename . ': ' . $exception->getMessage());
        return ['status' => 'pending'];
    }

    try {
        ($removeAvatar ?? 'classroom_remove_avatar')($filename);
        return ['status' => 'removed'];
    } catch (Throwable $exception) {
        error_log('Classroom avatar cleanup failed for ' . $filename . ': ' . $exception->getMessage());
        return ['status' => 'pending'];
    }
}

function classroom_validate_query(array $query, array $allowed): void
{
    $unsupported = array_diff(array_keys($query), $allowed);
    if ($unsupported !== []) {
        throw new ApiException(422, 'Query parameters are not supported.', [
            'query' => 'Unsupported query parameter: ' . implode(', ', $unsupported) . '.',
        ]);
    }
}

function classroom_validate_post_fields(array $input, bool $isUpdate = false): void
{
    $unsupported = array_diff(array_keys($input), ['step', 'name', 'building', 'description']);
    if ($unsupported === []) {
        return;
    }

    $errors = [];
    foreach ($unsupported as $field) {
        $errors[$field] = $field === 'id'
            ? ($isUpdate ? 'Không gửi ID trong dữ liệu biểu mẫu.' : 'Không gửi ID khi tạo phòng học.')
            : 'Không gửi trường ngoài hợp đồng.';
    }

    throw new ApiException(422, 'Dữ liệu phòng học không hợp lệ.', $errors);
}

function classroom_building_filter(mixed $value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    if (!is_string($value)) {
        throw new ApiException(422, 'Bộ lọc phòng học không hợp lệ.', [
            'building' => 'Hãy chọn tòa nhà.',
        ]);
    }

    $building = trim($value);
    if ($building === '') {
        return '';
    }
    if (!in_array($building, ['A5', 'T3', 'T4', 'T5'], true)) {
        throw new ApiException(422, 'Bộ lọc phòng học không hợp lệ.', [
            'building' => 'Hãy chọn tòa nhà.',
        ]);
    }

    return $building;
}

function classroom_pagination(array $query): array
{
    $paginationQuery = $query;
    $paginationQuery['page'] ??= 1;
    $paginationQuery['per_page'] ??= 10;
    $pagination = pagination_params($paginationQuery);

    if (!in_array($pagination['per_page'], [10, 20], true)) {
        throw new ApiException(422, 'Số dòng mỗi trang không hợp lệ.', [
            'per_page' => 'Chỉ cho phép 10 hoặc 20 dòng.',
        ]);
    }

    return $pagination;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'DELETE', 'POST']);

    if ($method === 'POST') {
        upload_require_multipart_request();
        upload_require_request_within_post_limit();
        if (array_key_exists('id', $_GET)) {
            classroom_validate_query($_GET, ['id']);
        }
    } elseif ($method === 'DELETE') {
        classroom_validate_query($_GET, ['id']);
    } elseif (array_key_exists('id', $_GET)) {
        classroom_validate_query($_GET, ['id']);
    } else {
        classroom_validate_query($_GET, ['building', 'q', 'page', 'per_page']);
    }

    $db = auth_prepare_db(db());
    require_admin($db);

    if ($method === 'POST') {
        require_csrf();
        $isUpdate = array_key_exists('id', $_GET);
        $id = $isUpdate ? positive_integer($_GET['id'], 'id') : null;
        classroom_validate_post_fields($_POST, $isUpdate);
        $step = $_POST['step'] ?? null;

        $controller = new ClassroomController(new ClassroomModel($db));
        $file = $_FILES['avatar'] ?? [];

        if ($isUpdate) {
            if ($step === 'create') {
                throw new ApiException(422, 'ID không hợp lệ.', [
                    'id' => 'Không gửi ID khi tạo phòng học.',
                ]);
            }

            if (!is_string($step) || !in_array($step, ['validate', 'update'], true)) {
                throw new ApiException(422, 'Step không hợp lệ.', [
                    'step' => 'Step phải là validate hoặc update.',
                ]);
            }

            if ($step === 'validate') {
                $controller->validateUpdate($id, $_POST, $file);
            } else {
                $controller->update($id, $_POST, $file);
            }
        }

        if (!is_string($step) || !in_array($step, ['validate', 'create'], true)) {
            throw new ApiException(422, 'Step không hợp lệ.', [
                'step' => 'Step phải là validate hoặc create.',
            ]);
        }

        if ($step === 'validate') {
            $controller->validate($_POST, $file);
        } else {
            $controller->create($_POST, $file);
        }
    }

    $controller = new ClassroomController(new ClassroomModel($db));
    if ($method === 'DELETE') {
        require_csrf();
        $id = positive_integer($_GET['id'] ?? null, 'id');
        $controller->destroy($id);
    }

    if (array_key_exists('id', $_GET)) {
        $id = positive_integer($_GET['id'], 'id');
        $controller->show($id);
    }

    $building = classroom_building_filter($_GET['building'] ?? null);
    $keyword = search_keyword($_GET);
    $pagination = classroom_pagination($_GET);
    $controller->index($building, $keyword, $pagination);
}
