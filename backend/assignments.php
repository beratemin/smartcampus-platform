<?php
/**
 * assignments.php - List/create/delete assignments (teacher/admin create)
 */

require_once __DIR__ . '/config.php';

requireLogin();
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$role = $_SESSION['role'] ?? '';

if ($method === 'GET') {
    try {
        $stmt = $pdo->query(
            'SELECT a.id, a.title, a.description, a.deadline, a.created_at,
                    u.username AS teacher_name
             FROM assignments a
             INNER JOIN users u ON u.id = a.teacher_id
             ORDER BY a.deadline ASC'
        );
        jsonResponse([
            'success' => true,
            'assignments' => $stmt->fetchAll(),
            'can_create' => in_array($role, ['teacher', 'admin'], true),
        ]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => 'Ödevler yüklenemedi.'], 500);
    }
}

if ($method === 'POST') {
    requireRole(['teacher', 'admin']);

    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $title = trim($input['title'] ?? '');
    $description = trim($input['description'] ?? '');
    $deadline = trim($input['deadline'] ?? '');

    if ($title === '' || $description === '' || $deadline === '') {
        jsonResponse(['success' => false, 'message' => 'Tüm alanları doldurun.'], 400);
    }

    $deadlineDt = DateTime::createFromFormat('Y-m-d\TH:i', $deadline)
        ?: DateTime::createFromFormat('Y-m-d H:i:s', $deadline)
        ?: DateTime::createFromFormat('Y-m-d', $deadline);

    if (!$deadlineDt) {
        jsonResponse(['success' => false, 'message' => 'Geçersiz son teslim tarihi.'], 400);
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO assignments (title, description, teacher_id, deadline) VALUES (?, ?, ?, ?)');
        $stmt->execute([
            $title,
            $description,
            (int) $_SESSION['user_id'],
            $deadlineDt->format('Y-m-d H:i:s'),
        ]);
        jsonResponse(['success' => true, 'message' => 'Ödev eklendi.', 'id' => (int) $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => 'Ödev eklenemedi.'], 500);
    }
}

if ($method === 'DELETE') {
    requireRole(['teacher', 'admin']);
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'message' => 'Geçersiz ödev.'], 400);
    }

    try {
        if ($role === 'admin') {
            $stmt = $pdo->prepare('DELETE FROM assignments WHERE id = ?');
            $stmt->execute([$id]);
        } else {
            $stmt = $pdo->prepare('DELETE FROM assignments WHERE id = ? AND teacher_id = ?');
            $stmt->execute([$id, (int) $_SESSION['user_id']]);
        }
        jsonResponse(['success' => true, 'message' => 'Ödev silindi.']);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => 'Ödev silinemedi.'], 500);
    }
}

jsonResponse(['success' => false, 'message' => 'Geçersiz istek.'], 405);
