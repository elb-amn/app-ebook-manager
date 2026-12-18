<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/book_helpers.php';
require_once __DIR__ . '/../config/database.php';

// Changement de statut : POST uniquement, avec jeton CSRF
require_valid_post();

$userId     = (int) $_SESSION['user_id'];
$bookId     = request_int($_POST, 'book_id');
$newStatus  = request_string($_POST, 'status');
$redirectTo = safe_redirect_target($_POST['redirect_to'] ?? null);

if (!isset(BOOK_STATUSES[$newStatus])) {
    set_flash('danger', 'Statut de lecture invalide.');
    redirect($redirectTo);
}

$book = find_user_book($pdo, $bookId, $userId);

if (!$book) {
    set_flash('danger', 'Livre introuvable.');
    redirect('/books/list.php');
}

try {
    if ($book['status'] !== $newStatus) {
        $stmt = $pdo->prepare('UPDATE books SET status = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$newStatus, $bookId, $userId]);
    }

    set_flash(
        'success',
        'Statut de « ' . $book['title'] . ' » : ' . book_status_label($newStatus) . '.'
    );
} catch (PDOException $e) {
    set_flash('danger', 'Impossible de modifier le statut pour le moment.');
}

redirect($redirectTo);
