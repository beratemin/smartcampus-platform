<?php
/**
 * messages.php - GET messages for channel, POST new message
 */

require_once __DIR__ . '/config.php';

requireLogin();
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $channelId = (int) ($_GET['channel_id'] ?? 0);
    if ($channelId <= 0) {
        jsonResponse(['success' => false, 'message' => 'Geçersiz kanal.'], 400);
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT m.id, m.content, m.created_at, u.username, u.role
             FROM messages m
             INNER JOIN users u ON u.id = m.user_id
             WHERE m.channel_id = ?
             ORDER BY m.created_at ASC
             LIMIT 200'
        );
        $stmt->execute([$channelId]);
        jsonResponse(['success' => true, 'messages' => $stmt->fetchAll()]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => 'Mesajlar yüklenemedi.'], 500);
    }
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $channelId = (int) ($input['channel_id'] ?? 0);
    $content = trim($input['content'] ?? '');

    if ($channelId <= 0 || $content === '') {
        jsonResponse(['success' => false, 'message' => 'Mesaj boş olamaz.'], 400);
    }

    if (mb_strlen($content) > 2000) {
        jsonResponse(['success' => false, 'message' => 'Mesaj çok uzun (max 2000).'], 400);
    }

    try {
        $check = $pdo->prepare('SELECT id FROM channels WHERE id = ?');
        $check->execute([$channelId]);
        if (!$check->fetch()) {
            jsonResponse(['success' => false, 'message' => 'Kanal bulunamadı.'], 404);
        }

        $userId = (int) $_SESSION['user_id'];
        $insert = $pdo->prepare('INSERT INTO messages (channel_id, user_id, content) VALUES (?, ?, ?)');
        $insert->execute([$channelId, $userId, $content]);
        $messageId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            'SELECT m.id, m.content, m.created_at, u.username, u.role
             FROM messages m
             INNER JOIN users u ON u.id = m.user_id
             WHERE m.id = ?'
        );
        $stmt->execute([$messageId]);

        jsonResponse(['success' => true, 'message' => $stmt->fetch()]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => 'Mesaj gönderilemedi.'], 500);
    }
}

jsonResponse(['success' => false, 'message' => 'Geçersiz istek.'], 405);
