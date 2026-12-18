<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/book_helpers.php';

if (!empty($_SESSION['user_id'])) {
    redirect('/auth/profile.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid()) $error = 'Session expirée ou requête invalide. Veuillez réessayer.';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT id, username, password FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    if (!$error && $user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        set_flash('success', 'Connexion réussie !');
        redirect('/index.php');
    } elseif (!$error) {
        $error = "Identifiants incorrects.";
    }
}
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - EBook Manager</title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body style="display:grid;place-items:center;padding:32px 0;">
<div class="container mt-5" style="max-width: 440px;">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h2 class="mb-4 text-center">Connexion</h2>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Nom d'utilisateur ou e-mail</label>
                    <input type="text" name="username" class="form-control" value="<?= e($username) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Mot de passe</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Se connecter</button>
            </form>
            <p style="text-align:center;margin-top:20px;font-size:.88rem;">
                Pas encore de compte ? <a href="register.php" style="color:var(--terra);font-weight:700;">S'inscrire</a>
            </p>
        </div>
    </div>
</div>
</body>
</html>
