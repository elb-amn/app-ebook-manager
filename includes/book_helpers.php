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
    'TXT'   => 'TXT',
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


/* ------------------------------------------------------------------ */
/* Importation et stockage local des fichiers de livres                */
/* ------------------------------------------------------------------ */

const BOOK_UPLOAD_MAX_BYTES = 20 * 1024 * 1024; // 20 Mo
const BOOK_ALLOWED_EXTENSIONS = ['pdf', 'epub', 'txt', 'mobi'];

function book_upload_directory(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'books';
}

/**
 * Valide et stocke un fichier téléversé. Retourne les métadonnées à enregistrer.
 * Le fichier est conservé sous un nom aléatoire, jamais sous son nom d'origine.
 */
function store_book_upload(?array $upload): ?array
{
    if (!$upload || !isset($upload['error']) || $upload['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($upload['error'] !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'Le fichier dépasse la limite autorisée par PHP.',
            UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la taille maximale du formulaire.',
            UPLOAD_ERR_PARTIAL => 'Le fichier a été envoyé partiellement.',
            UPLOAD_ERR_NO_TMP_DIR => 'Le dossier temporaire PHP est introuvable.',
            UPLOAD_ERR_CANT_WRITE => 'Impossible d’écrire le fichier sur le serveur.',
            UPLOAD_ERR_EXTENSION => 'Une extension PHP a interrompu l’envoi.',
        ];
        throw new RuntimeException($messages[$upload['error']] ?? 'Erreur pendant l’envoi du fichier.');
    }

    if (!isset($upload['tmp_name'], $upload['name'], $upload['size'])
        || !is_uploaded_file($upload['tmp_name'])) {
        throw new RuntimeException('Le fichier envoyé n’est pas valide.');
    }

    if ((int) $upload['size'] <= 0 || (int) $upload['size'] > BOOK_UPLOAD_MAX_BYTES) {
        throw new RuntimeException('Le fichier doit avoir une taille comprise entre 1 octet et 20 Mo.');
    }

    $originalName = basename(str_replace('\\', '/', (string) $upload['name']));
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($extension, BOOK_ALLOWED_EXTENSIONS, true)) {
        throw new RuntimeException('Format non autorisé. Formats acceptés : PDF, EPUB, TXT et MOBI.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($upload['tmp_name']) ?: 'application/octet-stream';
    $head = file_get_contents($upload['tmp_name'], false, null, 0, 4096);
    $format = strtoupper($extension);

    $valid = false;
    if ($extension === 'pdf') {
        $valid = is_string($head) && str_starts_with($head, '%PDF-');
        $mime = 'application/pdf';
    } elseif ($extension === 'epub') {
        // Un EPUB est une archive ZIP ; epub.js vérifiera ensuite sa structure.
        $valid = is_string($head) && str_starts_with($head, "PK\x03\x04");
        $mime = 'application/epub+zip';
    } elseif ($extension === 'mobi') {
        // Les fichiers MOBI sont des bases Palm : le marqueur peut être décalé
        // selon les enregistrements. On recherche BOOKMOBI dans l'en-tête initial.
        $mobiHead = file_get_contents($upload['tmp_name'], false, null, 0, 1024 * 1024);
        $valid = is_string($mobiHead) && strpos($mobiHead, 'BOOKMOBI') !== false;
        $mime = 'application/x-mobipocket-ebook';
    } elseif ($extension === 'txt') {
        $valid = is_string($head) && strpos($head, "\0") === false;
        $mime = 'text/plain';
    }

    if (!$valid) {
        throw new RuntimeException('Le contenu du fichier ne correspond pas à son extension.');
    }

    $directory = book_upload_directory();
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Impossible de créer le dossier de stockage des livres.');
    }

    $storedName = bin2hex(random_bytes(24)) . '.' . $extension;
    $destination = $directory . DIRECTORY_SEPARATOR . $storedName;
    if (!move_uploaded_file($upload['tmp_name'], $destination)) {
        throw new RuntimeException('Impossible de déplacer le fichier vers le stockage.');
    }

    @chmod($destination, 0640);

    return [
        'file_path' => 'uploads/books/' . $storedName,
        'original_filename' => mb_substr_safe($originalName, 255),
        'mime_type' => $mime,
        'file_size' => (int) $upload['size'],
        'file_format' => $format,
    ];
}

function mb_substr_safe(string $value, int $length): string
{
    return function_exists('mb_substr')
        ? mb_substr($value, 0, $length, 'UTF-8')
        : substr($value, 0, $length);
}

/** Supprime uniquement un fichier généré dans uploads/books/. */
function delete_book_file(?string $relativePath): void
{
    if (!$relativePath || !preg_match('#^uploads/books/[a-f0-9]{48}\\.(pdf|epub|txt|mobi)$#i', $relativePath)) {
        return;
    }
    $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    if (is_file($path)) {
        @unlink($path);
    }
}

function book_file_absolute_path(array $book): ?string
{
    $relative = $book['file_path'] ?? '';
    if (!is_string($relative) || !preg_match('#^uploads/books/[a-f0-9]{48}\\.(pdf|epub|txt|mobi)$#i', $relative)) {
        return null;
    }
    $base = realpath(book_upload_directory());
    $path = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
    if (!$base || !$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) {
        return null;
    }
    return $path;
}

function book_file_size_label(?int $bytes): string
{
    if (!$bytes || $bytes < 0) return '—';
    $units = ['o', 'Ko', 'Mo', 'Go'];
    $size = (float) $bytes;
    $unit = 0;
    while ($size >= 1024 && $unit < count($units) - 1) { $size /= 1024; $unit++; }
    return number_format($size, $unit === 0 ? 0 : 1, ',', ' ') . ' ' . $units[$unit];
}
