<?php
/**
 * Fonctions et constantes partagées par le module « livres » (books/).
 */
require_once __DIR__ . '/functions.php';

// Valeurs possibles (identiques aux ENUM de la table books)
const BOOK_STATUSES = [
    'TO_READ'   => 'À lire',
    'READING'   => 'En cours de lecture',
    'COMPLETED' => 'Terminé',
];

const BOOK_FORMATS = [
    'PDF'   => 'PDF',
    'EPUB'  => 'EPUB',
    'MOBI'  => 'MOBI',
    'OTHER' => 'Autre',
];

const BOOK_DEFAULT_GENRE_COLOR = '#1f4e78';

/* ------------------------------------------------------------------ */
/* Affichage                                                           */
/* ------------------------------------------------------------------ */

function book_status_label(string $status): string
{
    return BOOK_STATUSES[$status] ?? $status;
}

function book_status_class(string $status): string
{
    return 'badge-status-' . strtolower($status);
}

function book_format_label(string $format): string
{
    return BOOK_FORMATS[$format] ?? $format;
}

// Couleur de genre sûre (évite d'injecter une valeur invalide dans un style)
function genre_color(?string $color): string
{
    return preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $color)
        ? $color
        : BOOK_DEFAULT_GENRE_COLOR;
}

function format_date(?string $date): string
{
    $timestamp = $date ? strtotime($date) : false;

    return $timestamp ? date('d/m/Y à H:i', $timestamp) : '—';
}

// Classe CSS d'un message flash
function flash_class(?array $flash): string
{
    if (!$flash) {
        return 'alert-info';
    }

    $classes = [
        'success' => 'alert-success',
        'warning' => 'alert-warning',
        'danger'  => 'alert-danger',
    ];

    return $classes[$flash['type']] ?? 'alert-info';
}

/* ------------------------------------------------------------------ */
/* Lecture sécurisée des paramètres GET / POST                         */
/* ------------------------------------------------------------------ */

// Retourne une chaîne (ou '' si absent ou si la valeur est un tableau)
function request_string(array $source, string $key): string
{
    $value = $source[$key] ?? '';

    return is_string($value) ? $value : '';
}

// Retourne un entier (ou 0 si absent ou invalide)
function request_int(array $source, string $key): int
{
    $value = $source[$key] ?? null;

    if (!is_string($value) && !is_int($value)) {
        return 0;
    }

    $int = filter_var($value, FILTER_VALIDATE_INT);

    return $int === false ? 0 : (int) $int;
}

function text_length(string $text): int
{
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
}

/* ------------------------------------------------------------------ */
/* Protection CSRF et redirections                                     */
/* ------------------------------------------------------------------ */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_is_valid(): bool
{
    $sent = $_POST['csrf_token'] ?? '';

    return is_string($sent)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $sent);
}

// N'autorise que des redirections internes connues (pas de redirection ouverte)
function safe_redirect_target($path, string $default = '/books/list.php'): string
{
    if (!is_string($path)) {
        return $default;
    }

    $pattern = '#^/(books/(list|detail|edit|add)\.php|index\.php)(\?[A-Za-z0-9_=&%.+\-]*)?$#D';

    return preg_match($pattern, $path) ? $path : $default;
}

// Pour les scripts d'action : exige une requête POST avec un jeton CSRF valide
function require_valid_post(string $fallback = '/books/list.php'): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        set_flash('warning', 'Action non autorisée.');
        redirect($fallback);
    }

    if (!csrf_is_valid()) {
        set_flash('danger', 'Session expirée ou requête invalide. Veuillez réessayer.');
        redirect(safe_redirect_target($_POST['redirect_to'] ?? null, $fallback));
    }
}

/* ------------------------------------------------------------------ */
/* Accès aux données                                                   */
/* ------------------------------------------------------------------ */

function fetch_genres(PDO $pdo): array
{
    return $pdo->query('SELECT id, nom, couleur FROM genres ORDER BY nom ASC')->fetchAll();
}

// Récupère un livre (avec son genre) uniquement s'il appartient à l'utilisateur
function find_user_book(PDO $pdo, int $bookId, int $userId): ?array
{
    if ($bookId <= 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT b.*, g.nom AS genre_nom, g.couleur AS genre_couleur
         FROM books b
         LEFT JOIN genres g ON g.id = b.genre_id
         WHERE b.id = ? AND b.user_id = ?'
    );
    $stmt->execute([$bookId, $userId]);

    $book = $stmt->fetch();

    return $book ?: null;
}

// Un même titre + auteur ne doit pas être enregistré deux fois par un utilisateur
function book_already_exists(
    PDO $pdo,
    int $userId,
    string $title,
    string $author,
    int $excludeId = 0
): bool {
    $stmt = $pdo->prepare(
        'SELECT id FROM books
         WHERE user_id = ? AND title = ? AND author = ? AND id <> ?
         LIMIT 1'
    );
    $stmt->execute([$userId, $title, $author, $excludeId]);

    return (bool) $stmt->fetch();
}

/* ------------------------------------------------------------------ */
/* Validation du formulaire livre (ajout / modification)               */
/* ------------------------------------------------------------------ */

/**
 * @return array{0: string[], 1: array} [erreurs, données nettoyées]
 */
function validate_book_input(array $input, array $genres): array
{
    $errors = [];

    $title       = trim(request_string($input, 'title'));
    $author      = trim(request_string($input, 'author'));
    $genreId     = request_int($input, 'genre_id');
    $format      = request_string($input, 'file_format');
    $status      = request_string($input, 'status');
    $description = trim(request_string($input, 'description'));
    $isFavorite  = isset($input['is_favorite']) ? 1 : 0;

    if ($title === '') {
        $errors[] = 'Le titre est obligatoire.';
    } elseif (text_length($title) > 200) {
        $errors[] = 'Le titre ne doit pas dépasser 200 caractères.';
    }

    if ($author === '') {
        $errors[] = "Le nom de l'auteur est obligatoire.";
    } elseif (text_length($author) > 150) {
        $errors[] = "Le nom de l'auteur ne doit pas dépasser 150 caractères.";
    }

    $validGenreIds = array_map('intval', array_column($genres, 'id'));
    if ($genreId > 0 && !in_array($genreId, $validGenreIds, true)) {
        $errors[] = 'Le genre sélectionné est invalide.';
    }

    if (!isset(BOOK_FORMATS[$format])) {
        $errors[] = 'Le format du fichier est invalide.';
    }

    if (!isset(BOOK_STATUSES[$status])) {
        $errors[] = 'Le statut de lecture est invalide.';
    }

    if (text_length($description) > 5000) {
        $errors[] = 'La description ne doit pas dépasser 5000 caractères.';
    }

    $data = [
        'title'       => $title,
        'author'      => $author,
        'genre_id'    => $genreId > 0 ? $genreId : null,
        'file_format' => $format,
        'status'      => $status,
        'description' => $description === '' ? null : $description,
        'is_favorite' => $isFavorite,
    ];

    return [$errors, $data];
}
