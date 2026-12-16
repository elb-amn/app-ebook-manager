
<?php
$pageTitle = 'Dashboard - E-Book Manager';

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Tableau de bord</h1>
            <p class="page-subtitle">
                Bienvenue dans votre espace E-Book Manager.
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
                <strong>0</strong>
            </div>

            <div class="stat-icon">📚</div>
        </article>

        <article class="card stat-card">
            <div>
                <h3>Livres terminés</h3>
                <strong>0</strong>
            </div>

            <div class="stat-icon">✅</div>
        </article>

        <article class="card stat-card">
            <div>
                <h3>Favoris</h3>
                <strong>0</strong>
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
                    <tr>
                        <td colspan="4">
                            Aucun livre disponible pour le moment.
                        </td>
                    </tr>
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