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
                try {
                    upload_remove_image($filename, 'avatar');
                } catch (Throwable $cleanupException) {
                    error_log('Classroom avatar cleanup failed: ' . $cleanupException);
                    throw new ApiException(500, 'Không thể dọn tệp ảnh sau khi lưu thất bại.');
                }
            }
            throw $exception;
        }

        json_response(true, 'Phòng học đã được đăng ký.', $classroom, 201);
    }

    public function validate(array $input, array $file): void
    {
        $errors = [];

        try {
            validate_classroom_input($input);
        } catch (ApiException $exception) {
            if ($exception->status !== 422) {
                throw $exception;
            }
            $errors = array_merge($errors, $exception->errors);
        }

        try {
            $this->validateAvatar($file);
        } catch (ApiException $exception) {
            if ($exception->status !== 422) {
                throw $exception;
            }
            $errors = array_merge($errors, $exception->errors);
        }

        if ($errors !== []) {
            throw new ApiException(422, 'Dữ liệu phòng học không hợp lệ.', $errors);
        }

        json_response(true, 'Dữ liệu phòng học hợp lệ.', ['valid' => true], 200);
    }

    private function validateAvatar(array $file): void
    {
        $error = $file['error'] ?? null;
        if (!is_array($file) || $error === null || $error === UPLOAD_ERR_NO_FILE) {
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
            $message = str_contains($avatarError, 'vượt quá')
                ? 'Avatar không vượt quá 2MB.'
                : 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.';
            throw new ApiException(422, 'Dữ liệu ảnh không hợp lệ.', [
                'avatar' => $message,
            ]);
        }
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    upload_require_multipart_request();
    upload_require_request_within_post_limit();

    $db = auth_prepare_db(db());
    require_admin($db);
    require_csrf();

    if (array_key_exists('id', $_GET)) {
        throw new ApiException(422, 'Tạo phòng học không nhận ID.', [
            'id' => 'Không gửi ID khi tạo phòng học.',
        ]);
    }

    $step = $_POST['step'] ?? null;
    if (!is_string($step) || !in_array($step, ['validate', 'create'], true)) {
        throw new ApiException(422, 'Step không hợp lệ.', [
            'step' => 'Step phải là validate hoặc create.',
        ]);
    }

    $controller = new ClassroomController(new ClassroomModel($db));
    $file = $_FILES['avatar'] ?? [];
    if ($step === 'validate') {
        $controller->validate($_POST, $file);
    } else {
        $controller->create($_POST, $file);
    }
}
