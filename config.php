<?php
define('DB_PATH', __DIR__ . '/matriculas.db');
define('APP_NAME', 'Matrículas DGES');
define('AUTH_USER', 'admin');
define('AUTH_PASS', 'dges2026');
define('SESSION_NM', 'matriculas_sess');

function getDB(): PDO {
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . DB_PATH);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('PRAGMA journal_mode = WAL');
    }
    return $db;
}

function requireAuth(): void {
    session_name(SESSION_NM);
    session_start();
    if (empty($_SESSION['ok'])) {
        header('Location: /matriculas/login.php');
        exit;
    }
}

function json_out($data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_err(string $msg, int $code = 400): never {
    json_out(['error' => $msg], $code);
}

function get_body(): array {
    $body = file_get_contents('php://input');
    return json_decode($body, true) ?? [];
}
