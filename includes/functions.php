<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Adaptez ce chemin si le dossier dans htdocs/www porte un autre nom
if (!defined('BASE_URL')) {
    define('BASE_URL', '/claud_project_final/app-ebook-manager');
}

// Échappement HTML contre les failles XSS
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Enregistrer un message flash (success, danger, warning, info)
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

// Récupérer et supprimer le message flash
function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Redirection simple
function redirect(string $path): void {
    header('Location: ' . BASE_URL . $path);
    exit;
}
