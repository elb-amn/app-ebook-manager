<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/book_helpers.php';
require_once __DIR__ . '/../config/database.php';

// Ajout / retrait d'un favori : POST uniquement, avec jeton CSRF
require_valid_post();

$userId     = (int) $_SESSION['user_id'];
$bookId     = request_int($_POST, 'book_id');
$redirectTo = safe_redirect_target($_POST['redirect_to'] ?? null);

$book = find_user_book($pdo, $bookId, $userId);

if (!$book) {
    set_flash('danger', 'Livre introuvable.');
    redirect('/books/list.php');
}

$newValue = $book['is_favorite'] ? 0 : 1;

try {
    $stmt = $pdo->prepare('UPDATE books SET is_favorite = ? WHERE id = ? AND user_id = ?');
    $stmt->execute([$newValue, $bookId, $userId]);

    set_flash(
        'success',
        $newValue
            ? '« ' . $book['title'] . ' » a été ajouté à vos favoris.'
            : '« ' . $book['title'] . ' » a été retiré de vos favoris.'
    );
} catch (PDOException $e) {
    set_flash('danger', 'Impossible de modifier le favori pour le moment.');
}

redirect($redirectTo);
