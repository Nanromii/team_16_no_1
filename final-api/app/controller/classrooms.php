<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/classroom.php';

class ClassroomController
{
    private ClassroomModel $model;

    public function __construct(ClassroomModel $model)
    {
        $this->model = $model;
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
        $classroom = $this->model->find($id);
        if ($classroom === null) {
            throw new ApiException(404, 'Không tìm thấy phòng học.');
        }

        if ($this->model->hasHistory($id)) {
            throw new ApiException(
                409,
                'Phòng học đã có lịch sử mượn thiết bị, không thể xóa.'
            );
        }

        try {
            $deleted = $this->model->delete($id);
        } catch (PDOException $exception) {
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);
            if ($driverCode === 1451) {
                throw new ApiException(
                    409,
                    'Phòng học đã có lịch sử mượn thiết bị, không thể xóa.'
                );
            }
            throw $exception;
        }

        if (!$deleted) {
            throw new ApiException(404, 'Không tìm thấy phòng học.');
        }

        if (!$this->model->avatarIsReferenced($classroom['avatar'])) {
            classroom_remove_avatar($classroom['avatar']);
        }

        json_response(true, 'Phòng học đã được xóa.', null);
    }

}

function classroom_remove_avatar(string $filename): void
{
    if (!preg_match('/^[a-f0-9]{32}\.(?:jpg|jpeg|png|gif)$/', $filename)) {
        return;
    }

    $target = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'web'
        . DIRECTORY_SEPARATOR . 'avatar' . DIRECTORY_SEPARATOR . $filename;

    if (!is_file($target)) {
        return;
    }

    if (!unlink($target)) {
        error_log('Classroom avatar cleanup failed.');
        throw new ApiException(500, 'Không thể dọn avatar phòng học.');
    }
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
    $method = require_method(['GET', 'DELETE']);

    $db = auth_prepare_db(db());
    require_admin($db);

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
