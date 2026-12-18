<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Détecter le dossier racine du projet, même si son nom change
// (app-ebook-manager, application-ebook-manager, etc.).
if (!defined('BASE_URL')) {
    $scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $scriptDirectory = rtrim(str_replace('\\', '/', dirname($scriptPath)), '/');
    $lastDirectory = basename($scriptDirectory);
    $moduleDirectories = ['books', 'auth', 'genres'];

    $baseUrl = in_array($lastDirectory, $moduleDirectories, true)
        ? dirname($scriptDirectory)
        : $scriptDirectory;

    if ($baseUrl === '.' || $baseUrl === '/') {
        $baseUrl = '';
    }

    define('BASE_URL', rtrim($baseUrl, '/'));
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
