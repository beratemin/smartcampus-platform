<?php
/**
 * announcements.php - List/create/delete announcements (role-based)
 */

require_once __DIR__ . '/config.php';

requireLogin();
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$role = $_SESSION['role'] ?? '';

if ($method === 'GET') {
    try {
        $stmt = $pdo->query(
            'SELECT a.id, a.title, a.content, a.created_at, u.username AS author_name, u.role AS author_role
             FROM announcements a
             INNER JOIN users u ON u.id = a.author_id
             ORDER BY a.created_at DESC'
        );
        jsonResponse([
            'success' => true,
            'announcements' => $stmt->fetchAll(),
            'can_create' => in_array($role, ['teacher', 'admin'], true),
        ]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => 'Duyurular yüklenemedi.'], 500);
    }
}

if ($method === 'POST') {
    requireRole(['teacher', 'admin']);

    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $title = trim($input['title'] ?? '');
    $content = trim($input['content'] ?? '');

    if ($title === '' || $content === '') {
        jsonResponse(['success' => false, 'message' => 'Başlık ve içerik gerekli.'], 400);
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO announcements (title, content, author_id) VALUES (?, ?, ?)');
        $stmt->execute([$title, $content, (int) $_SESSION['user_id']]);
        jsonResponse(['success' => true, 'message' => 'Duyuru eklendi.', 'id' => (int) $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => 'Duyuru eklenemedi.'], 500);
    }
}

if ($method === 'DELETE') {
    requireRole(['teacher', 'admin']);
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'message' => 'Geçersiz duyuru.'], 400);
    }

    try {
        if ($role === 'admin') {
            $stmt = $pdo->prepare('DELETE FROM announcements WHERE id = ?');
            $stmt->execute([$id]);
        } else {
            $stmt = $pdo->prepare('DELETE FROM announcements WHERE id = ? AND author_id = ?');
            $stmt->execute([$id, (int) $_SESSION['user_id']]);
        }
        jsonResponse(['success' => true, 'message' => 'Duyuru silindi.']);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => 'Duyuru silinemedi.'], 500);
    }
}

jsonResponse(['success' => false, 'message' => 'Geçersiz istek.'], 405);
