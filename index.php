
<?php
$pageTitle = 'Dashboard - E-Book Manager';

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/book_helpers.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';

$userId = (int) $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(status = 'COMPLETED'), 0) AS completed, COALESCE(SUM(is_favorite = 1), 0) AS favorites FROM books WHERE user_id = ?");
$stmt->execute([$userId]);
$stats = $stmt->fetch();
$stmt = $pdo->prepare("SELECT b.title, b.author, b.status, g.nom AS genre_nom FROM books b LEFT JOIN genres g ON g.id = b.genre_id WHERE b.user_id = ? ORDER BY b.created_at DESC, b.id DESC LIMIT 5");
$stmt->execute([$userId]);
$recentBooks = $stmt->fetchAll();
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Bonjour' : ($hour < 18 ? 'Bon après-midi' : 'Bonsoir');
?>

<section class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Tableau de bord</h1>
            <p class="page-subtitle">
                <?= e($greeting) ?>, <?= e($_SESSION['username'] ?? 'lecteur') ?>. Voici votre bibliothèque en un coup d’œil.
            </p>
        </div>

        <a href="books/add.php" class="btn btn-primary">
            Ajouter un livre
        </a>
    </div>

    <div class="card-grid">
        <article class="card stat-card">
            <div>
                <h3>Total des livres</h3>
                <strong><?= (int) $stats['total'] ?></strong>
            </div>

            <div class="stat-icon">📚</div>
        </article>

        <article class="card stat-card">
            <div>
                <h3>Livres terminés</h3>
                <strong><?= (int) $stats['completed'] ?></strong>
            </div>

            <div class="stat-icon">✅</div>
        </article>

        <article class="card stat-card">
            <div>
                <h3>Favoris</h3>
                <strong><?= (int) $stats['favorites'] ?></strong>
            </div>

            <div class="stat-icon">⭐</div>
        </article>
    </div>

    <div class="card" style="margin-top: 24px;">
        <div class="page-header">
            <div>
                <h2>Livres récemment ajoutés</h2>
                <p class="page-subtitle">
                    Retrouvez ici vos derniers livres ajoutés.
                </p>
            </div>

            <a href="books/list.php" class="btn btn-secondary">
                Voir tous les livres
            </a>
        </div>

        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Titre</th>
                        <th>Auteur</th>
                        <th>Genre</th>
                        <th>Statut</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($recentBooks)): ?>
                        <tr><td colspan="4">Aucun livre disponible pour le moment.</td></tr>
                    <?php else: foreach ($recentBooks as $book): ?>
                        <tr>
                            <td><?= e($book['title']) ?></td>
                            <td><?= e($book['author']) ?></td>
                            <td><?= e($book['genre_nom'] ?? 'Sans genre') ?></td>
                            <td><?= e(book_status_label($book['status'])) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-grid" style="margin-top: 24px;">
        <article class="card">
            <h2>Actions rapides</h2>
            <p class="page-subtitle">
                Gérez rapidement votre bibliothèque.
            </p>

            <div style="margin-top: 18px;">
                <a href="books/add.php" class="btn btn-primary">
                    Ajouter un livre
                </a>

                <a href="genres/manage.php" class="btn btn-secondary">
                    Gérer les genres
                </a>
            </div>
        </article>

        <article class="card">
            <h2>Conseil</h2>
            <p class="page-subtitle">
                Ajoutez vos livres préférés et suivez votre progression
                de lecture depuis votre tableau de bord.
            </p>
        </article>

        <article class="card">
            <h2>Votre bibliothèque</h2>
            <p class="page-subtitle">
                Organisez vos livres par genre et par statut de lecture.
            </p>
        </article>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
