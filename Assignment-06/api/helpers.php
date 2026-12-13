<?php
// api/helpers.php - small helpers for the REST endpoints (JSON in, JSON out)
require_once __DIR__ . '/../db.php';
header('Content-Type: application/json; charset=utf-8');

function json_out($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit;
}

function json_body() {
    $d = json_decode(file_get_contents('php://input'), true);
    return is_array($d) ? $d : $_POST;
}

// reads "Authorization: Bearer <token>" and returns the user row (or stops with 401)
function api_user() {
    global $pdo;
    $h = '';
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) $h = $_SERVER['HTTP_AUTHORIZATION'];
    elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) $h = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    if (!preg_match('/Bearer\s+([a-f0-9]{64})/i', $h, $m)) {
        json_out(['error' => 'Missing or invalid token. Login at /api/token.php first.'], 401);
    }
    $st = $pdo->prepare("SELECT * FROM users WHERE api_token = ?");
    $st->execute([$m[1]]);
    $u = $st->fetch();
    if (!$u) json_out(['error' => 'Invalid token.'], 401);
    return $u;
}
