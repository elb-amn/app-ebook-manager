<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/book_helpers.php';

$userId = (int) $_SESSION['user_id'];
$errors = [];

$stmt = $pdo->prepare("SELECT id, username, email, created_at FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    redirect('/auth/logout.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid()) {
        $errors[] = 'Session expirée ou requête invalide. Veuillez réessayer.';
    }
    $newUsername = trim($_POST['username'] ?? '');
    $newEmail = trim($_POST['email'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    if ($newUsername === '' || strlen($newUsername) < 3) {
        $errors[] = "Le nom d'utilisateur doit contenir au moins 3 caractères.";
    }
    if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'adresse e-mail n'est pas valide.";
    }
    if ($newPassword !== '' && strlen($newPassword) < 6) {
        $errors[] = "Le nouveau mot de passe doit contenir au moins 6 caractères.";
    }
    if (text_length($newUsername) > 100) $errors[] = "Le nom d'utilisateur ne doit pas dépasser 100 caractères.";
    if (text_length($newEmail) > 150) $errors[] = "L'adresse e-mail ne doit pas dépasser 150 caractères.";

    if (empty($errors)) {
        $check = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $check->execute([$newUsername, $newEmail, $userId]);
        if ($check->fetch()) {
            $errors[] = "Ce nom d'utilisateur ou cet e-mail est déjà pris.";
        } else {
            if ($newPassword !== '') {
                $upd = $pdo->prepare("UPDATE users SET username = ?, email = ?, password = ? WHERE id = ?");
                $upd->execute([$newUsername, $newEmail, password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
            } else {
                $upd = $pdo->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
                $upd->execute([$newUsername, $newEmail, $userId]);
            }
            $_SESSION['username'] = $newUsername;
            set_flash('success', 'Profil mis à jour avec succès.');
            redirect('/auth/profile.php');
        }
    }
}
$flash = get_flash();
$flashClass = 'alert-info';

if ($flash) {
    $flashClass = $flash['type'] === 'success'
        ? 'alert-success'
        : 'alert-danger';
}

$pageTitle = 'Mon profil - E-Book Manager';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Mon profil</h1>
            <p class="page-subtitle">
                Gérez vos informations personnelles et votre compte.
            </p>
        </div>

        <a
            href="<?= e(BASE_URL . '/auth/logout.php') ?>"
            class="btn btn-danger"
        >
            Déconnexion
        </a>
    </div>

    <?php if ($flash): ?>
        <div class="alert <?= e($flashClass) ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card-grid profile-layout">
        <article class="card profile-summary">
            <div class="profile-avatar">
                <?= e(strtoupper(substr($user['username'], 0, 1))) ?>
            </div>

            <h2><?= e($user['username']) ?></h2>
            <p class="page-subtitle"><?= e($user['email']) ?></p>

            <div class="profile-meta">
                <span>Compte créé le</span>
                <strong><?= e($user['created_at']) ?></strong>
            </div>

            <a href="<?= e(BASE_URL . '/index.php') ?>" class="btn btn-secondary">
                Retour au dashboard
            </a>
        </article>

        <article class="card">
            <h2>Modifier mes informations</h2>
            <p class="page-subtitle">
                Les champs marqués sont nécessaires pour enregistrer les changements.
            </p>

            <form method="post" style="margin-top: 20px;">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="username" class="form-label">
                        Nom d'utilisateur
                    </label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control"
                        value="<?= e($user['username']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">
                        Adresse e-mail
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        value="<?= e($user['email']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="new_password" class="form-label">
                        Nouveau mot de passe
                    </label>

                    <input
                        type="password"
                        id="new_password"
                        name="new_password"
                        class="form-control"
                        placeholder="Laisser vide pour ne pas changer"
                    >
                </div>

                <button type="submit" class="btn btn-primary">
                    Enregistrer les modifications
                </button>
            </form>
        </article>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
