<?php
$pageTitle = 'Mes livres - E-Book Manager';

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/book_helpers.php';
require_once __DIR__ . '/../config/database.php';

$userId  = (int) $_SESSION['user_id'];
$perPage = 10;

/* ------------------------------------------------------------------ */
/* Filtres (recherche, genre, statut, favoris, tri, page)              */
/* ------------------------------------------------------------------ */

$q             = trim(request_string($_GET, 'q'));
$genreFilter   = request_int($_GET, 'genre_id');
$statusFilter  = request_string($_GET, 'status');
$favoritesOnly = request_string($_GET, 'fav') === '1';
$sort          = request_string($_GET, 'sort');
$page          = max(1, request_int($_GET, 'page'));

if (!isset(BOOK_STATUSES[$statusFilter])) {
    $statusFilter = '';
}

$sortOptions = [
    'recent'    => ['Plus récents',        'b.created_at DESC, b.id DESC'],
    'oldest'    => ['Plus anciens',        'b.created_at ASC, b.id ASC'],
    'title'     => ['Titre (A → Z)',       'b.title ASC, b.id ASC'],
    'author'    => ['Auteur (A → Z)',      'b.author ASC, b.title ASC'],
    'favorites' => ['Favoris en premier',  'b.is_favorite DESC, b.title ASC'],
];

if (!isset($sortOptions[$sort])) {
    $sort = 'recent';
}

// Construit une URL de la liste en conservant les filtres actuels
$buildUrl = function (array $overrides = []) use ($q, $genreFilter, $statusFilter, $favoritesOnly, $sort): string {
    $params = array_merge([
        'q'        => $q,
        'genre_id' => $genreFilter > 0 ? $genreFilter : '',
        'status'   => $statusFilter,
        'fav'      => $favoritesOnly ? '1' : '',
        'sort'     => $sort === 'recent' ? '' : $sort,
    ], $overrides);

    $params = array_filter($params, function ($value) {
        return $value !== '' && $value !== null;
    });

    $queryString = http_build_query($params);

    return 'list.php' . ($queryString !== '' ? '?' . $queryString : '');
};

/* ------------------------------------------------------------------ */
/* Compteurs globaux (pastilles de statut)                             */
/* ------------------------------------------------------------------ */

$stmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'TO_READ'), 0)   AS to_read,
        COALESCE(SUM(status = 'READING'), 0)   AS reading,
        COALESCE(SUM(status = 'COMPLETED'), 0) AS completed,
        COALESCE(SUM(is_favorite = 1), 0)      AS favorites
     FROM books
     WHERE user_id = ?"
);
$stmt->execute([$userId]);
$counts = $stmt->fetch();

$totalLibrary = (int) $counts['total'];

/* ------------------------------------------------------------------ */
/* Requête filtrée                                                     */
/* ------------------------------------------------------------------ */

$where  = ['b.user_id = :user_id'];
$params = [':user_id' => $userId];

if ($q !== '') {
    $like = '%' . addcslashes($q, '\\%_') . '%';
    $where[] = '(b.title LIKE :q_title OR b.author LIKE :q_author)';
    $params[':q_title']  = $like;
    $params[':q_author'] = $like;
}

if ($genreFilter > 0) {
    $where[] = 'b.genre_id = :genre_id';
    $params[':genre_id'] = $genreFilter;
}

if ($statusFilter !== '') {
    $where[] = 'b.status = :status';
    $params[':status'] = $statusFilter;
}

if ($favoritesOnly) {
    $where[] = 'b.is_favorite = 1';
}

$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM books b WHERE $whereSql");
$stmt->execute($params);
$totalFound = (int) $stmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalFound / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;
$orderSql   = $sortOptions[$sort][1];

$stmt = $pdo->prepare(
    "SELECT b.*, g.nom AS genre_nom, g.couleur AS genre_couleur
     FROM books b
     LEFT JOIN genres g ON g.id = b.genre_id
     WHERE $whereSql
     ORDER BY $orderSql
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$books = $stmt->fetchAll();

$genres  = fetch_genres($pdo);
$hasFilters = ($q !== '' || $genreFilter > 0 || $statusFilter !== '' || $favoritesOnly);

// URL de retour utilisée par les actions rapides (favori, statut)
$returnTo = '/books/' . $buildUrl(['page' => $page > 1 ? $page : '']);

$flash = get_flash();

require_once __DIR__ . '/../includes/header.php';
?>

<section class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Mes livres</h1>
            <p class="page-subtitle">
                Recherchez, filtrez et organisez votre bibliothèque numérique.
            </p>
        </div>

        <a href="add.php" class="btn btn-primary">Ajouter un livre</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert <?= e(flash_class($flash)) ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <!-- Pastilles de statut -->
    <div class="chips">
        <a href="<?= e($buildUrl(['status' => '', 'page' => ''])) ?>"
           class="chip <?= $statusFilter === '' ? 'active' : '' ?>">
            Tous <span><?= $totalLibrary ?></span>
        </a>

        <a href="<?= e($buildUrl(['status' => 'TO_READ', 'page' => ''])) ?>"
           class="chip <?= $statusFilter === 'TO_READ' ? 'active' : '' ?>">
            À lire <span><?= (int) $counts['to_read'] ?></span>
        </a>

        <a href="<?= e($buildUrl(['status' => 'READING', 'page' => ''])) ?>"
           class="chip <?= $statusFilter === 'READING' ? 'active' : '' ?>">
            En cours <span><?= (int) $counts['reading'] ?></span>
        </a>

        <a href="<?= e($buildUrl(['status' => 'COMPLETED', 'page' => ''])) ?>"
           class="chip <?= $statusFilter === 'COMPLETED' ? 'active' : '' ?>">
            Terminés <span><?= (int) $counts['completed'] ?></span>
        </a>

        <a href="<?= e($buildUrl(['fav' => $favoritesOnly ? '' : '1', 'page' => ''])) ?>"
           class="chip <?= $favoritesOnly ? 'active' : '' ?>">
            ⭐ Favoris <span><?= (int) $counts['favorites'] ?></span>
        </a>
    </div>

    <!-- Recherche et filtres -->
    <div class="card" style="margin-bottom: 24px;">
        <form method="get" action="list.php" class="filters-form">
            <?php if ($favoritesOnly): ?>
                <input type="hidden" name="fav" value="1">
            <?php endif; ?>

            <div class="form-group">
                <label for="q" class="form-label">Recherche</label>
                <input
                    type="search"
                    id="q"
                    name="q"
                    class="form-control"
                    placeholder="Titre ou auteur…"
                    value="<?= e($q) ?>"
                >
            </div>

            <div class="form-group">
                <label for="genre_id" class="form-label">Genre</label>
                <select id="genre_id" name="genre_id" class="form-control">
                    <option value="">Tous les genres</option>
                    <?php foreach ($genres as $genre): ?>
                        <option
                            value="<?= (int) $genre['id'] ?>"
                            <?= $genreFilter === (int) $genre['id'] ? 'selected' : '' ?>
                        >
                            <?= e($genre['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="status" class="form-label">Statut</label>
                <select id="status" name="status" class="form-control">
                    <option value="">Tous les statuts</option>
                    <?php foreach (BOOK_STATUSES as $value => $label): ?>
                        <option
                            value="<?= e($value) ?>"
                            <?= $statusFilter === $value ? 'selected' : '' ?>
                        >
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="sort" class="form-label">Trier par</label>
                <select id="sort" name="sort" class="form-control">
                    <?php foreach ($sortOptions as $value => $option): ?>
                        <option
                            value="<?= e($value) ?>"
                            <?= $sort === $value ? 'selected' : '' ?>
                        >
                            <?= e($option[0]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Filtrer</button>

                <?php if ($hasFilters || $sort !== 'recent'): ?>
                    <a href="list.php" class="btn btn-secondary">Réinitialiser</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Résultats -->
    <div class="card">
        <h2>
            <?= $hasFilters ? 'Résultats' : 'Bibliothèque' ?>
        </h2>
        <p class="page-subtitle">
            <?= $totalFound ?> livre(s) trouvé(s).
        </p>

        <?php if (empty($books)): ?>
            <div class="empty-state">
                <?php if ($totalLibrary === 0): ?>
                    <p>📚 Votre bibliothèque est vide pour le moment.</p>
                    <a href="add.php" class="btn btn-primary">Ajouter mon premier livre</a>
                <?php else: ?>
                    <p>Aucun livre ne correspond à votre recherche.</p>
                    <a href="list.php" class="btn btn-secondary">Réinitialiser les filtres</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-wrapper" style="margin-top: 20px;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Favori</th>
                            <th>Titre</th>
                            <th>Auteur</th>
                            <th>Genre</th>
                            <th>Format</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($books as $book): ?>
                            <tr>
                                <td>
                                    <form
                                        method="post"
                                        action="<?= e(BASE_URL . '/books/toggle_favorite.php') ?>"
                                        class="inline-form"
                                    >
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">
                                        <input type="hidden" name="redirect_to" value="<?= e($returnTo) ?>">

                                        <button
                                            type="submit"
                                            class="fav-btn <?= $book['is_favorite'] ? 'is-active' : '' ?>"
                                            title="<?= $book['is_favorite'] ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>"
                                            aria-label="<?= $book['is_favorite'] ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>"
                                        >
                                            <?= $book['is_favorite'] ? '★' : '☆' ?>
                                        </button>
                                    </form>
                                </td>

                                <td>
                                    <a
                                        href="detail.php?id=<?= (int) $book['id'] ?>"
                                        class="book-link"
                                    >
                                        <?= e($book['title']) ?>
                                    </a>
                                </td>

                                <td><?= e($book['author']) ?></td>

                                <td>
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
                                </td>

                                <td>
                                    <span class="badge badge-format">
                                        <?= e(book_format_label($book['file_format'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <form
                                        method="post"
                                        action="<?= e(BASE_URL . '/books/update_status.php') ?>"
                                        class="inline-form"
                                    >
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">
                                        <input type="hidden" name="redirect_to" value="<?= e($returnTo) ?>">

                                        <select
                                            name="status"
                                            class="form-control status-select <?= e(book_status_class($book['status'])) ?>"
                                            aria-label="Statut de lecture"
                                            onchange="this.form.submit()"
                                        >
                                            <?php foreach (BOOK_STATUSES as $value => $label): ?>
                                                <option
                                                    value="<?= e($value) ?>"
                                                    <?= $book['status'] === $value ? 'selected' : '' ?>
                                                >
                                                    <?= e($label) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <noscript>
                                            <button type="submit" class="btn btn-secondary btn-sm">OK</button>
                                        </noscript>
                                    </form>
                                </td>

                                <td>
                                    <div class="row-actions">
                                        <a
                                            href="detail.php?id=<?= (int) $book['id'] ?>"
                                            class="btn btn-secondary btn-sm"
                                        >
                                            Voir
                                        </a>

                                        <a
                                            href="edit.php?id=<?= (int) $book['id'] ?>"
                                            class="btn btn-warning btn-sm"
                                        >
                                            Modifier
                                        </a>

                                        <form
                                            method="post"
                                            action="<?= e(BASE_URL . '/books/delete.php') ?>"
                                            class="inline-form"
                                            data-confirm="Voulez-vous vraiment supprimer « <?= e($book['title']) ?> » ?"
                                        >
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">

                                            <button type="submit" class="btn btn-danger btn-sm">
                                                Supprimer
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Pagination">
                    <?php if ($page > 1): ?>
                        <a href="<?= e($buildUrl(['page' => $page - 1])) ?>" class="btn btn-secondary btn-sm">
                            ← Précédent
                        </a>
                    <?php endif; ?>

                    <span class="pagination-info">
                        Page <?= $page ?> sur <?= $totalPages ?>
                    </span>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= e($buildUrl(['page' => $page + 1])) ?>" class="btn btn-secondary btn-sm">
                            Suivant →
                        </a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
