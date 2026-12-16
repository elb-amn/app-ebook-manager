
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['user_id']);

$userName = $_SESSION['username']
    ?? $_SESSION['user_name']
    ?? $_SESSION['user']['name']
    ?? 'Utilisateur';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle ?? 'App E-Book Manager') ?></title>

    <link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL) ?>/assets/css/style.css">
</head>
<body>

<header class="site-header">
    <div class="container">
        <nav class="navbar">
            <a
                href="<?= htmlspecialchars(BASE_URL) ?>/index.php"
                class="logo"
                aria-label="Accueil E-Book Manager"
            >
                <span class="logo-mark">📚</span>
                <span>E-Book Manager</span>
            </a>

            <ul class="nav-links">
                <?php if ($isLoggedIn): ?>
                    <li>
                        <a href="<?= htmlspecialchars(BASE_URL) ?>/index.php">
                            Dashboard
                        </a>
                    </li>

                    <li>
                        <a href="<?= htmlspecialchars(BASE_URL) ?>/books/list.php">
                            Mes livres
                        </a>
                    </li>

                    <li>
                        <a href="<?= htmlspecialchars(BASE_URL) ?>/books/add.php">
                            Ajouter un livre
                        </a>
                    </li>

                    <li>
                        <a href="<?= htmlspecialchars(BASE_URL) ?>/genres/manage.php">
                            Genres
                        </a>
                    </li>

                    <li>
                        <a href="<?= htmlspecialchars(BASE_URL) ?>/auth/profile.php">
                            <?= htmlspecialchars($userName) ?>
                        </a>
                    </li>

                    <li>
                        <a href="<?= htmlspecialchars(BASE_URL) ?>/auth/logout.php">
                            Déconnexion
                        </a>
                    </li>
                <?php else: ?>
                    <li>
                        <a href="<?= htmlspecialchars(BASE_URL) ?>/auth/login.php">
                            Connexion
                        </a>
                    </li>

                    <li>
                        <a href="<?= htmlspecialchars(BASE_URL) ?>/auth/register.php">
                            Inscription
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main class="main-content">
