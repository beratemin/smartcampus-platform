<?php
/**
 * ai_assistant.php - Rule-based answers (no external API)
 */

require_once __DIR__ . '/config.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Geçersiz istek.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$question = trim($input['question'] ?? '');

if ($question === '') {
    jsonResponse(['success' => false, 'message' => 'Lütfen bir soru yazın.'], 400);
}

$normalized = mb_strtolower($question, 'UTF-8');

$answers = [
    'sql' => 'SQL (Structured Query Language), ilişkisel veritabanlarında veri sorgulamak, eklemek, güncellemek ve silmek için kullanılan standart bir dildir. SELECT, INSERT, UPDATE ve DELETE temel komutlarıdır.',
    'html' => 'HTML (HyperText Markup Language), web sayfalarının yapısını tanımlayan işaretleme dilidir. Başlıklar, paragraflar, bağlantılar ve formlar gibi öğeleri etiketlerle oluşturur.',
    'css' => 'CSS (Cascading Style Sheets), HTML öğelerinin görünümünü kontrol eder: renkler, yazı tipleri, düzen, animasyonlar ve responsive tasarım CSS ile yapılır.',
    'javascript' => 'JavaScript, tarayıcıda ve Node.js ile sunucuda çalışan dinamik bir programlama dilidir. Etkileşimli arayüzler, API çağrıları ve modern web uygulamaları için kullanılır.',
    'php' => 'PHP, sunucu tarafında çalışan bir programlama dilidir. Web siteleri, REST API\'ler ve MySQL gibi veritabanlarıyla entegrasyon için yaygındır; XAMPP ile kolayca geliştirilir.',
];

$response = null;
$matched = null;

foreach ($answers as $keyword => $answer) {
    if (strpos($normalized, $keyword) !== false) {
        $response = $answer;
        $matched = $keyword;
        break;
    }
}

if ($response === null) {
    if (preg_match('/merhaba|selam|hello|hi/u', $normalized)) {
        $response = 'Merhaba! Ben SmartCampus AI yardımcısıyım. SQL, HTML, CSS, JavaScript veya PHP hakkında soru sorabilirsiniz.';
        $matched = 'greeting';
    } elseif (preg_match('/teşekkür|sağol|thanks/u', $normalized)) {
        $response = 'Rica ederim! Başka bir konuda yardımcı olabilirim.';
        $matched = 'thanks';
    } else {
        $response = 'Bu soru için hazır bir cevabım yok. Şunları deneyin: "What is SQL?", "What is HTML?", "What is CSS?", "What is JavaScript?", "What is PHP?"';
        $matched = 'unknown';
    }
}

jsonResponse([
    'success' => true,
    'question' => $question,
    'answer' => $response,
    'topic' => $matched,
]);
