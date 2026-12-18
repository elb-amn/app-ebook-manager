<?php
$pageTitle = 'Modifier un livre - E-Book Manager';

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/book_helpers.php';
require_once __DIR__ . '/../config/database.php';

$userId = (int) $_SESSION['user_id'];
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

$bookId = request_int($isPost ? $_POST : $_GET, 'id');
$book   = find_user_book($pdo, $bookId, $userId);

if (!$book) {
    set_flash('danger', 'Livre introuvable.');
    redirect('/books/list.php');
}

$genres = fetch_genres($pdo);
$errors = [];

// Valeurs actuelles du livre
$currentBookFile = $book['original_filename'] ?? null;

$formData = [
    'title'       => $book['title'],
    'author'      => $book['author'],
    'genre_id'    => $book['genre_id'],
    'file_format' => $book['file_format'],
    'status'      => $book['status'],
    'description' => $book['description'],
    'is_favorite' => (int) $book['is_favorite'],
];

if ($isPost) {
    if (!csrf_is_valid()) {
        $errors[] = 'Session expirée ou requête invalide. Veuillez réessayer.';
    }

    [$validationErrors, $data] = validate_book_input($_POST, $genres);
    $errors   = array_merge($errors, $validationErrors);
    $formData = $data;

    if (empty($errors) && book_already_exists($pdo, $userId, $data['title'], $data['author'], $bookId)) {
        $errors[] = 'Un autre livre avec le même titre et le même auteur existe déjà dans votre bibliothèque.';
    }

    if (empty($errors)) {
        $newStoredFile = null;
        try {
            $newStoredFile = store_book_upload($_FILES['book_file'] ?? null);
            $fileData = $newStoredFile ?: [
                'file_path' => $book['file_path'] ?? null,
                'original_filename' => $book['original_filename'] ?? null,
                'mime_type' => $book['mime_type'] ?? null,
                'file_size' => $book['file_size'] ?? null,
                'file_format' => $book['file_format'],
            ];

            $stmt = $pdo->prepare(
                'UPDATE books
                 SET genre_id = ?, title = ?, author = ?, file_format = ?, file_path = ?,
                     original_filename = ?, mime_type = ?, file_size = ?, status = ?,
                     description = ?, is_favorite = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([
                $data['genre_id'], $data['title'], $data['author'], $fileData['file_format'],
                $fileData['file_path'], $fileData['original_filename'], $fileData['mime_type'], $fileData['file_size'],
                $data['status'], $data['description'], $data['is_favorite'], $bookId, $userId,
            ]);

            if ($newStoredFile && !empty($book['file_path'])) {
                delete_book_file($book['file_path']);
            }
            set_flash('success', 'Le livre a été modifié avec succès.');
            redirect('/books/detail.php?id=' . $bookId);
        } catch (RuntimeException $e) {
            if ($newStoredFile) delete_book_file($newStoredFile['file_path']);
            $errors[] = $e->getMessage();
        } catch (Throwable $e) {
            if ($newStoredFile) delete_book_file($newStoredFile['file_path']);
            $errors[] = 'Une erreur est survenue lors de la modification du livre.';
        }
    }
}

$flash = get_flash();

$formAction  = 'edit.php?id=' . $bookId;
$submitLabel = 'Enregistrer les modifications';
$cancelUrl   = 'detail.php?id=' . $bookId;

require_once __DIR__ . '/../includes/header.php';
?>

<section class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Modifier un livre</h1>
            <p class="page-subtitle">
                Mettez à jour les informations de « <?= e($book['title']) ?> ».
            </p>
        </div>

        <a href="detail.php?id=<?= (int) $bookId ?>" class="btn btn-secondary">
            ← Retour au livre
        </a>
    </div>

    <?php if ($flash): ?>
        <div class="alert <?= e(flash_class($flash)) ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card form-card">
        <?php require __DIR__ . '/../includes/book_form.php'; ?>

        <div class="edit-danger-zone">
            <p class="form-help">Cette action supprimera définitivement ce livre de votre bibliothèque.</p>
            <form
                method="post"
                action="<?= e(BASE_URL . '/books/delete.php') ?>"
                class="inline-form"
                data-confirm="Voulez-vous vraiment supprimer « <?= e($book['title']) ?> » ?"
            >
                <?= csrf_field() ?>
                <input type="hidden" name="book_id" value="<?= (int) $bookId ?>">
                <button type="submit" class="btn btn-danger">Supprimer ce livre</button>
            </form>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
