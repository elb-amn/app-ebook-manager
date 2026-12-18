<?php
$pageTitle = 'Ajouter un livre - E-Book Manager';

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/book_helpers.php';
require_once __DIR__ . '/../config/database.php';

$userId = (int) $_SESSION['user_id'];
$genres = fetch_genres($pdo);
$errors = [];

// Valeurs par défaut du formulaire
$formData = [
    'title'       => '',
    'author'      => '',
    'genre_id'    => null,
    'file_format' => 'PDF',
    'status'      => 'TO_READ',
    'description' => '',
    'is_favorite' => 0,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid()) {
        $errors[] = 'Session expirée ou requête invalide. Veuillez réessayer.';
    }

    [$validationErrors, $data] = validate_book_input($_POST, $genres);
    $errors   = array_merge($errors, $validationErrors);
    $formData = $data;

    if (empty($errors) && book_already_exists($pdo, $userId, $data['title'], $data['author'])) {
        $errors[] = 'Ce livre (même titre et même auteur) existe déjà dans votre bibliothèque.';
    }

    if (empty($errors)) {
        $storedFile = null;
        try {
            $storedFile = store_book_upload($_FILES['book_file'] ?? null);
            if ($storedFile !== null) {
                $data['file_format'] = $storedFile['file_format'];
            }

            $stmt = $pdo->prepare(
                'INSERT INTO books
                    (user_id, genre_id, title, author, file_format, file_path, original_filename, mime_type, file_size, status, description, is_favorite)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId, $data['genre_id'], $data['title'], $data['author'], $data['file_format'],
                $storedFile['file_path'] ?? null,
                $storedFile['original_filename'] ?? null,
                $storedFile['mime_type'] ?? null,
                $storedFile['file_size'] ?? null,
                $data['status'], $data['description'], $data['is_favorite'],
            ]);

            $newId = (int) $pdo->lastInsertId();
            set_flash('success', 'Le livre a été ajouté avec succès.');
            redirect('/books/detail.php?id=' . $newId);
        } catch (RuntimeException $e) {
            if ($storedFile) delete_book_file($storedFile['file_path']);
            $errors[] = $e->getMessage();
        } catch (Throwable $e) {
            if ($storedFile) delete_book_file($storedFile['file_path']);
            $errors[] = "Une erreur est survenue lors de l'enregistrement du livre.";
        }
    }
}

$flash = get_flash();

$formAction  = 'add.php';
$submitLabel = 'Ajouter le livre';
$cancelUrl   = 'list.php';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Ajouter un livre</h1>
            <p class="page-subtitle">
                Renseignez les informations du livre à ajouter à votre bibliothèque.
            </p>
        </div>

        <a href="list.php" class="btn btn-secondary">← Retour à mes livres</a>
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
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
