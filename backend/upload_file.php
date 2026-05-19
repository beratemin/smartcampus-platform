<?php
/**
 * upload_file.php - Upload file, list files, download by id
 */

require_once __DIR__ . '/config.php';

requireLogin();
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

$allowedExtensions = ['pdf', 'doc', 'docx', 'txt', 'png', 'jpg', 'jpeg', 'gif', 'zip', 'ppt', 'pptx', 'xls', 'xlsx'];
$allowedMimes = [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'text/plain',
    'image/png',
    'image/jpeg',
    'image/gif',
    'application/zip',
    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
];

if ($method === 'GET') {
    $downloadId = (int) ($_GET['download'] ?? 0);

    if ($downloadId > 0) {
        try {
            $stmt = $pdo->prepare(
                'SELECT filename, original_name, mime_type FROM uploaded_files WHERE id = ?'
            );
            $stmt->execute([$downloadId]);
            $file = $stmt->fetch();
            if (!$file) {
                jsonResponse(['success' => false, 'message' => 'Dosya bulunamadı.'], 404);
            }

            $path = UPLOAD_DIR . $file['filename'];
            if (!is_file($path)) {
                jsonResponse(['success' => false, 'message' => 'Dosya diskte yok.'], 404);
            }

            header('Content-Type: ' . ($file['mime_type'] ?: 'application/octet-stream'));
            header('Content-Disposition: attachment; filename="' . basename($file['original_name']) . '"');
            header('Content-Length: ' . filesize($path));
            readfile($path);
            exit;
        } catch (PDOException $e) {
            jsonResponse(['success' => false, 'message' => 'İndirme hatası.'], 500);
        }
    }

    try {
        $stmt = $pdo->query(
            'SELECT f.id, f.original_name, f.file_size, f.mime_type, f.uploaded_at,
                    u.username AS uploader_name, u.role AS uploader_role
             FROM uploaded_files f
             INNER JOIN users u ON u.id = f.uploader_id
             ORDER BY f.uploaded_at DESC'
        );
        jsonResponse(['success' => true, 'files' => $stmt->fetchAll()]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => 'Dosyalar yüklenemedi.'], 500);
    }
}

if ($method === 'POST') {
    if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['success' => false, 'message' => 'Dosya yüklenemedi.'], 400);
    }

    $file = $_FILES['file'];
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        jsonResponse(['success' => false, 'message' => 'Dosya 10 MB sınırını aşıyor.'], 400);
    }

    $originalName = basename($file['name']);
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExtensions, true)) {
        jsonResponse(['success' => false, 'message' => 'Bu dosya türüne izin verilmiyor.'], 400);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: 'application/octet-stream';
    if (!in_array($mime, $allowedMimes, true) && strpos($mime, 'image/') !== 0) {
        jsonResponse(['success' => false, 'message' => 'Geçersiz dosya içeriği.'], 400);
    }

    $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = UPLOAD_DIR . $storedName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        jsonResponse(['success' => false, 'message' => 'Dosya kaydedilemedi.'], 500);
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO uploaded_files (filename, original_name, file_size, mime_type, uploader_id)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $storedName,
            $originalName,
            (int) $file['size'],
            $mime,
            (int) $_SESSION['user_id'],
        ]);
        jsonResponse(['success' => true, 'message' => 'Dosya yüklendi.', 'id' => (int) $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        @unlink($destination);
        jsonResponse(['success' => false, 'message' => 'Veritabanı kaydı başarısız.'], 500);
    }
}

jsonResponse(['success' => false, 'message' => 'Geçersiz istek.'], 405);
