<?php
/**
 * register.php - New user registration with hashed password
 */

require_once __DIR__ . '/config.php';

header('Access-Control-Allow-Methods: POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Geçersiz istek.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$username = trim($input['username'] ?? '');
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';
$role = $input['role'] ?? 'student';

$allowedRoles = ['student', 'teacher', 'admin'];
if (!in_array($role, $allowedRoles, true)) {
    $role = 'student';
}

if ($username === '' || $email === '' || $password === '') {
    jsonResponse(['success' => false, 'message' => 'Tüm alanları doldurun.'], 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Geçerli bir e-posta girin.'], 400);
}

if (strlen($password) < 6) {
    jsonResponse(['success' => false, 'message' => 'Şifre en az 6 karakter olmalı.'], 400);
}

try {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1');
    $stmt->execute([$email, $username]);
    if ($stmt->fetch()) {
        jsonResponse(['success' => false, 'message' => 'E-posta veya kullanıcı adı zaten kayıtlı.'], 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)');
    $insert->execute([$username, $email, $hash, $role]);

    jsonResponse([
        'success' => true,
        'message' => 'Kayıt başarılı. Giriş yapabilirsiniz.',
    ]);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'message' => 'Kayıt sırasında hata oluştu.'], 500);
}
