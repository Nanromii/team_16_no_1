<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/history.php';

class HistoryController
{
    public function __construct(private HistoryModel $model)
    {
    }

    public function index(array $query): void
    {
        $this->allowOnly($query, ['device_q', 'borrower_q', 'overdue', 'page', 'per_page']);

        $deviceQ = $query['device_q'] ?? '';
        if (!is_string($deviceQ) || !mb_check_encoding($deviceQ, 'UTF-8')) {
            throw new ApiException(422, 'Mã/tên thiết bị không hợp lệ.', ['device_q' => 'Hãy nhập tối đa 100 ký tự UTF-8.']);
        }
        $deviceQ = trim($deviceQ);
        if (mb_strlen($deviceQ, 'UTF-8') > 100) {
            throw new ApiException(422, 'Mã/tên thiết bị không hợp lệ.', ['device_q' => 'Hãy nhập tối đa 100 ký tự UTF-8.']);
        }

        $borrowerQ = $query['borrower_q'] ?? '';
        if (!is_string($borrowerQ) || !mb_check_encoding($borrowerQ, 'UTF-8')) {
            throw new ApiException(422, 'Tên/email người mượn không hợp lệ.', ['borrower_q' => 'Hãy nhập tối đa 100 ký tự UTF-8.']);
        }
        $borrowerQ = trim($borrowerQ);
        if (mb_strlen($borrowerQ, 'UTF-8') > 100) {
            throw new ApiException(422, 'Tên/email người mượn không hợp lệ.', ['borrower_q' => 'Hãy nhập tối đa 100 ký tự UTF-8.']);
        }

        $overdue = null;
        if (array_key_exists('overdue', $query)) {
            $value = $query['overdue'];
            if (!is_string($value) || !in_array($value, ['', '0', '1'], true)) {
                throw new ApiException(422, 'Bộ lọc quá hạn không hợp lệ.', ['overdue' => 'Chỉ nhận 0 hoặc 1.']);
            }
            $overdue = $value === '1' ? true : null;
        }

        $page = $this->queryInteger($query['page'] ?? '1', 'page');
        $perPage = $query['per_page'] ?? '10';
        if (!in_array($perPage, ['10', '20'], true)) {
            throw new ApiException(422, 'Số dòng không hợp lệ.', ['per_page' => 'Hãy chọn 10 hoặc 20 dòng.']);
        }
        $pagination = pagination_params(['page' => $page, 'per_page' => $perPage]);

        json_response(true, 'Đã tải lịch sử mượn.', $this->model->search(
            $deviceQ, $borrowerQ, $overdue, $pagination
        ));
    }

    public function show(array $query): void
    {
        $this->allowOnly($query, ['id']);
        $item = $this->model->find($this->queryInteger($query['id'] ?? null, 'id'));
        if ($item === null) {
            throw new ApiException(404, 'Không tìm thấy lượt mượn.');
        }
        json_response(true, 'Đã tải lượt mượn.', $item);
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
    require_method(['GET']);
    $pdo = auth_prepare_db(db());
    require_admin($pdo);

    $controller = new HistoryController(new HistoryModel($pdo));
    isset($_GET['id']) ? $controller->show($_GET) : $controller->index($_GET);
}
