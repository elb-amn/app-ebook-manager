
<?php
$pageTitle = 'Gestion des genres - E-Book Manager';

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/book_helpers.php';
require_once __DIR__ . '/../config/database.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid()) {
        $errors[] = 'Session expirée ou requête invalide. Veuillez réessayer.';
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $nom = trim($_POST['nom'] ?? '');
        $couleur = trim($_POST['couleur'] ?? '#1f4e78');

        if ($nom === '') {
            $errors[] = 'Le nom du genre est obligatoire.';
        } elseif (text_length($nom) > 100) {
            $errors[] = 'Le nom du genre ne doit pas dépasser 100 caractères.';
        }

        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $couleur)) {
            $errors[] = 'La couleur sélectionnée est invalide.';
        }

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO genres (nom, couleur) VALUES (?, ?)'
                );

                $stmt->execute([$nom, $couleur]);

                set_flash('success', 'Le genre a été ajouté avec succès.');
                redirect('/genres/manage.php');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors[] = 'Ce genre existe déjà.';
                } else {
                    $errors[] = 'Une erreur est survenue lors de l’ajout.';
                }
            }
        }
    }

    if ($action === 'delete' && empty($errors)) {
        $genreId = (int) ($_POST['genre_id'] ?? 0);

        if ($genreId > 0) {
            $stmt = $pdo->prepare('DELETE FROM genres WHERE id = ?');
            $stmt->execute([$genreId]);

            set_flash('success', 'Le genre a été supprimé avec succès.');
        }

        redirect('/genres/manage.php');
    }
}

$stmt = $pdo->query(
    'SELECT id, nom, couleur FROM genres ORDER BY nom ASC'
);

$genres = $stmt->fetchAll();

$flash = get_flash();
$flashClass = 'alert-info';

if ($flash) {
    $flashClass = $flash['type'] === 'success'
        ? 'alert-success'
        : 'alert-danger';
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Gestion des genres</h1>
            <p class="page-subtitle">
                Ajoutez, consultez et supprimez les genres de votre bibliothèque.
            </p>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert <?= htmlspecialchars($flashClass) ?>">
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

    <div class="card-grid genres-layout">
        <div class="card">
            <h2>Ajouter un genre</h2>
            <p class="page-subtitle">
                Créez un nouveau genre pour organiser vos livres.
            </p>

            <form method="post" style="margin-top: 20px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">

                <div class="form-group">
                    <label for="nom" class="form-label">
                        Nom du genre
                    </label>

                    <input
                        type="text"
                        id="nom"
                        name="nom"
                        class="form-control"
                        placeholder="Exemple : Roman"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="couleur" class="form-label">
                        Couleur
                    </label>

                    <input
                        type="color"
                        id="couleur"
                        name="couleur"
                        value="#1f4e78"
                        class="form-control"
                    >
                </div>

                <button type="submit" class="btn btn-primary">
                    Ajouter le genre
                </button>
            </form>
        </div>

        <div class="card">
            <h2>Genres disponibles</h2>
            <p class="page-subtitle">
                <?= count($genres) ?> genre(s) enregistré(s).
            </p>

            <div class="table-wrapper" style="margin-top: 20px;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Couleur</th>
                            <th>Nom</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($genres)): ?>
                            <tr>
                                <td colspan="3">
                                    Aucun genre disponible.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($genres as $genre): ?>
                                <tr>
                                    <td>
                                        <span
                                            style="
                                                display: inline-block;
                                                width: 22px;
                                                height: 22px;
                                                border-radius: 50%;
                                                background-color:
                                                    <?= e($genre['couleur']) ?>;
                                            "
                                        ></span>
                                    </td>

                                    <td>
                                        <?= e($genre['nom']) ?>
                                    </td>

                                    <td>
                                        <form
                                            method="post"
                                            data-confirm="Voulez-vous supprimer ce genre ?"
                                        >
                                            <?= csrf_field() ?>
                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="genre_id"
                                                value="<?= (int) $genre['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn btn-danger"
                                            >
                                                Supprimer
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
