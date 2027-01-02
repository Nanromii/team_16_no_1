<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/history.php';
require_once __DIR__ . '/history.php';

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['GET']);
    $pdo = auth_prepare_db(db());
    require_admin($pdo);
    // Long read-only exports must not block logout or other requests for this session.
    session_write_close();

    $controller = new HistoryController(new HistoryModel($pdo));
    $controller->export($_GET);
}
