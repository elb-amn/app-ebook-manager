<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/book_helpers.php';
require_once __DIR__ . '/../config/database.php';

// Suppression : POST uniquement, avec jeton CSRF
require_valid_post();

$userId = (int) $_SESSION['user_id'];
$bookId = request_int($_POST, 'book_id');
$book   = find_user_book($pdo, $bookId, $userId);

if (!$book) {
    set_flash('danger', 'Livre introuvable.');
    redirect('/books/list.php');
}

try {
    $stmt = $pdo->prepare('DELETE FROM books WHERE id = ? AND user_id = ?');
    $stmt->execute([$bookId, $userId]);

    set_flash('success', 'Le livre « ' . $book['title'] . ' » a été supprimé.');
} catch (PDOException $e) {
    set_flash('danger', 'Une erreur est survenue lors de la suppression du livre.');
}

redirect('/books/list.php');
