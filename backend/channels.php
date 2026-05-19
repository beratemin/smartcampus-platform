<?php
/**
 * channels.php - List all chat channels
 */

require_once __DIR__ . '/config.php';

requireLogin();

try {
    $pdo = getDB();
    $stmt = $pdo->query('SELECT id, name, description, created_at FROM channels ORDER BY name ASC');
    $channels = $stmt->fetchAll();

    jsonResponse(['success' => true, 'channels' => $channels]);
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'message' => 'Kanallar yüklenemedi.'], 500);
}
