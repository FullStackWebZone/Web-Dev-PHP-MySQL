<?php
// POST {"email": "...", "password": "..."}  ->  {"token": "..."}
require_once 'helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Use POST.'], 405);

$d = json_body();
$st = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$st->execute([isset($d['email']) ? $d['email'] : '']);
$u = $st->fetch();
if (!$u || !password_verify(isset($d['password']) ? $d['password'] : '', $u['password'])) {
    json_out(['error' => 'Wrong email or password.'], 401);
}
$token = bin2hex(random_bytes(32));
$pdo->prepare("UPDATE users SET api_token = ? WHERE id = ?")->execute([$token, $u['id']]);
json_out(['token' => $token, 'name' => $u['name'], 'role' => $u['role']]);
