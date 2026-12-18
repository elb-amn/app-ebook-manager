<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/book_helpers.php';
require_once __DIR__ . '/../config/database.php';

$userId = (int) $_SESSION['user_id'];
$bookId = request_int($_GET, 'id');
$book   = find_user_book($pdo, $bookId, $userId);

if (!$book) {
    set_flash('danger', 'Livre introuvable.');
    redirect('/books/list.php');
}

$pageTitle = $book['title'] . ' - E-Book Manager';
$returnTo  = '/books/detail.php?id=' . (int) $book['id'];

$flash = get_flash();

require_once __DIR__ . '/../includes/header.php';
?>

<section class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title"><?= e($book['title']) ?></h1>
            <p class="page-subtitle">par <?= e($book['author']) ?></p>
        </div>

        <a href="list.php" class="btn btn-secondary">← Retour à mes livres</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert <?= e(flash_class($flash)) ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <div class="card-grid book-detail">
        <!-- Résumé -->
        <article class="card book-summary">
            <div class="book-cover">
                <span class="book-cover-icon">📖</span>
                <span class="book-cover-format"><?= e(book_format_label($book['file_format'])) ?></span>
            </div>

            <div class="book-badges">
                <span class="badge <?= e(book_status_class($book['status'])) ?>">
                    <?= e(book_status_label($book['status'])) ?>
                </span>

                <?php if ($book['genre_nom'] !== null): ?>
                    <span
                        class="badge"
                        style="background-color: <?= e(genre_color($book['genre_couleur'])) ?>;"
                    >
                        <?= e($book['genre_nom']) ?>
                    </span>
                <?php else: ?>
                    <span class="badge badge-muted">Sans genre</span>
                <?php endif; ?>
            </div>

            <form method="post" action="toggle_favorite.php" class="book-fav-form">
                <?= csrf_field() ?>
                <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">
                <input type="hidden" name="redirect_to" value="<?= e($returnTo) ?>">

                <button
                    type="submit"
                    class="btn <?= $book['is_favorite'] ? 'btn-warning' : 'btn-secondary' ?>"
                >
                    <?= $book['is_favorite'] ? '★ Retirer des favoris' : '☆ Ajouter aux favoris' ?>
                </button>
            </form>
        </article>

        <!-- Informations -->
        <article class="card">
            <h2>Informations</h2>

            <dl class="detail-list">
                <div>
                    <dt>Titre</dt>
                    <dd><?= e($book['title']) ?></dd>
                </div>

                <div>
                    <dt>Auteur</dt>
                    <dd><?= e($book['author']) ?></dd>
                </div>

                <div>
                    <dt>Genre</dt>
                    <dd><?= $book['genre_nom'] !== null ? e($book['genre_nom']) : 'Aucun genre' ?></dd>
                </div>

                <div>
                    <dt>Format</dt>
                    <dd><?= e(book_format_label($book['file_format'])) ?></dd>
                </div>
                <div>
                    <dt>Fichier</dt>
                    <dd><?= !empty($book['file_path']) ? e($book['original_filename'] ?? 'Livre importé') : 'Aucun fichier importé' ?></dd>
                </div>
                <div>
                    <dt>Taille</dt>
                    <dd><?= !empty($book['file_size']) ? e(book_file_size_label((int) $book['file_size'])) : '—' ?></dd>
                </div>

                <div>
                    <dt>Favori</dt>
                    <dd><?= $book['is_favorite'] ? 'Oui ⭐' : 'Non' ?></dd>
                </div>

                <div>
                    <dt>Ajouté le</dt>
                    <dd><?= e(format_date($book['created_at'])) ?></dd>
                </div>

                <div>
                    <dt>Dernière modification</dt>
                    <dd><?= e(format_date($book['updated_at'])) ?></dd>
                </div>
            </dl>

            <?php if (!empty($book['file_path'])): ?>
                <div class="form-actions" style="margin-top: 20px;">
                    <?php if (in_array($book['file_format'], ['PDF', 'EPUB', 'TXT'], true)): ?>
                        <a href="reader.php?id=<?= (int) $book['id'] ?>" class="btn btn-primary">📖 Lire le livre</a>
                    <?php endif; ?>
                    <a href="download.php?id=<?= (int) $book['id'] ?>" class="btn btn-secondary">⬇ Télécharger</a>
                </div>
                <?php if ($book['file_format'] === 'MOBI'): ?>
                    <p class="page-subtitle">Le format MOBI n'est pas pris en charge nativement par les navigateurs. Téléchargez le fichier pour le lire avec une application compatible.</p>
                <?php endif; ?>
            <?php endif; ?>

            <h2 style="margin-top: 24px;">Description</h2>
            <?php if (!empty($book['description'])): ?>
                <p class="book-description"><?= nl2br(e($book['description'])) ?></p>
            <?php else: ?>
                <p class="page-subtitle">Aucune description renseignée.</p>
            <?php endif; ?>

            <h2 style="margin-top: 24px;">Statut de lecture</h2>

            <form
                method="post"
                action="update_status.php"
                class="status-form"
            >
                <?= csrf_field() ?>
                <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">
                <input type="hidden" name="redirect_to" value="<?= e($returnTo) ?>">

                <select name="status" class="form-control" aria-label="Statut de lecture">
                    <?php foreach (BOOK_STATUSES as $value => $label): ?>
                        <option
                            value="<?= e($value) ?>"
                            <?= $book['status'] === $value ? 'selected' : '' ?>
                        >
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="btn btn-primary">Mettre à jour</button>
            </form>

            <div class="form-actions" style="margin-top: 28px;">
                <a href="edit.php?id=<?= (int) $book['id'] ?>" class="btn btn-warning">
                    Modifier
                </a>

                <form
                    method="post"
                    action="delete.php"
                    class="inline-form"
                    data-confirm="Voulez-vous vraiment supprimer « <?= e($book['title']) ?> » ?"
                >
                    <?= csrf_field() ?>
                    <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">

                    <button type="submit" class="btn btn-danger">Supprimer</button>
                </form>
            </div>
        </article>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
