<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/book_helpers.php';
require_once __DIR__ . '/../config/database.php';

$userId = (int) $_SESSION['user_id'];
$bookId = request_int($_GET, 'id');
$book = find_user_book($pdo, $bookId, $userId);
if (!$book || empty($book['file_path'])) {
    http_response_code(404);
    exit('Fichier introuvable.');
}
$path = book_file_absolute_path($book);
if (!$path) {
    http_response_code(404);
    exit('Le fichier demandé est indisponible.');
}
$download = isset($_GET['download']) && $_GET['download'] === '1';
$mime = $book['mime_type'] ?: 'application/octet-stream';
$filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $book['original_filename'] ?: 'livre.' . strtolower($book['file_format']));
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . $filename . '"');
readfile($path);
exit;
