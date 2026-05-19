<?php
/**
 * check_session.php - Return current logged-in user or 401
 */

require_once __DIR__ . '/config.php';

startSession();

if (empty($_SESSION['user_id'])) {
    jsonResponse(['success' => false, 'logged_in' => false], 401);
}

jsonResponse([
    'success' => true,
    'logged_in' => true,
    'user' => currentUser(),
]);
