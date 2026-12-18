<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/book_helpers.php';
require_once __DIR__ . '/../config/database.php';

$userId = (int) $_SESSION['user_id'];
$bookId = request_int($_GET, 'id');
$book = find_user_book($pdo, $bookId, $userId);

if (!$book || empty($book['file_path'])) {
    set_flash('warning', 'Aucun fichier de lecture n’est associé à ce livre.');
    redirect('/books/list.php');
}

$path = book_file_absolute_path($book);
if (!$path) {
    set_flash('danger', 'Le fichier du livre est introuvable sur le serveur.');
    redirect('/books/detail.php?id=' . $bookId);
}

if ($book['file_format'] === 'MOBI') {
    set_flash('info', 'Le format MOBI ne peut pas être affiché directement dans le navigateur. Vous pouvez le télécharger.');
    redirect('/books/detail.php?id=' . $bookId);
}

$pageTitle = 'Lecture : ' . $book['title'];
$initials = strtoupper(substr(preg_replace('/[^A-Za-zÀ-ÿ0-9]/u', '', $book['title']), 0, 2));
$readerFileUrl = 'download.php?id=' . (int) $bookId;
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/reader.css">
<style>.pdf-loading[hidden]{display:none!important}</style>

<section class="container reader-page" data-reader-format="<?= e($book['file_format']) ?>" data-book-id="<?= (int) $bookId ?>">
    <div class="reader-hero">
        <div class="reader-cover" aria-hidden="true">
            <span class="reader-cover-initials"><?= e($initials ?: 'BK') ?></span>
            <span class="reader-cover-title"><?= e($book['title']) ?></span>
            <span class="reader-cover-edge"></span>
        </div>

        <div class="reader-intro">
            <p class="eyebrow">Fiche de lecture</p>
            <h1 class="reader-title"><?= e($book['title']) ?></h1>
            <p class="reader-author">par <strong><?= e($book['author']) ?></strong></p>

            <div class="reader-badges">
                <span class="badge badge-format"><?= e(book_format_label($book['file_format'])) ?></span>
                <span class="badge <?= e(book_status_class($book['status'])) ?>"><?= e(book_status_label($book['status'])) ?></span>
                <?php if ($book['genre_nom'] !== null): ?>
                    <span class="badge badge-genre"><?= e($book['genre_nom']) ?></span>
                <?php endif; ?>
            </div>

            <div class="reader-meta">
                <span><?= e($book['original_filename'] ?: 'Fichier du livre') ?></span>
                <span><?= e(book_file_size_label((int) ($book['file_size'] ?? 0))) ?></span>
                <span>Ajouté le <?= e(format_date($book['created_at'])) ?></span>
            </div>

            <div class="reader-progress" aria-label="Progression de lecture">
                <div class="reader-progress-label"><span id="reader-progress-text">Chargement de la progression…</span><strong id="reader-progress-percent">0%</strong></div>
                <div class="reader-progress-track"><span id="reader-progress-bar"></span></div>
            </div>

            <div class="reader-actions">
                <?php if ($book['file_format'] === 'PDF'): ?>
                    <button type="button" class="btn btn-primary" id="open-reader">Lire maintenant</button>
                <?php else: ?>
                    <a class="btn btn-primary" href="<?= e($readerFileUrl) ?>" target="_blank" rel="noopener">Ouvrir le fichier</a>
                <?php endif; ?>
                <a class="btn btn-secondary" href="download.php?id=<?= (int) $bookId ?>&download=1">Télécharger</a>
                <a class="btn btn-secondary" href="detail.php?id=<?= (int) $bookId ?>">Retour aux détails</a>
            </div>
        </div>
    </div>

    <?php if ($book['file_format'] === 'PDF'): ?>
        <button type="button" class="reader-preview" id="open-preview" aria-label="Ouvrir le lecteur PDF">
            <span class="preview-label">Aperçu du document</span>
            <span class="preview-sheet"><canvas id="preview-canvas" style="display:block;width:100%;height:auto;" aria-label="Aperçu de la première page"></canvas></span>
            <span class="preview-cta">Cliquer pour lire en plein écran</span>
        </button>

        <div class="pdf-reader-overlay" id="pdf-reader" aria-hidden="true">
            <div class="pdf-reader-progress"><span id="pdf-reader-progress"></span></div>
            <header class="pdf-toolbar" id="pdf-toolbar">
                <div class="pdf-toolbar-title"><button type="button" class="toolbar-icon" id="close-reader" aria-label="Quitter le lecteur">×</button><strong><?= e($book['title']) ?></strong></div>
                <div class="pdf-toolbar-controls">
                    <label class="page-jump"><span class="sr-only">Numéro de page</span><input id="pdf-page-input" type="number" min="1" value="1"></label><span>/ <strong id="pdf-page-count">—</strong></span>
                    <button type="button" class="toolbar-icon" id="zoom-out" aria-label="Réduire le zoom">−</button><span id="pdf-zoom-label">100%</span><button type="button" class="toolbar-icon" id="zoom-in" aria-label="Augmenter le zoom">+</button>
                    <button type="button" class="toolbar-text" id="fit-width">Ajuster</button><button type="button" class="toolbar-text" id="toggle-thumbnails">Miniatures</button><button type="button" class="toolbar-icon" id="toggle-reader-theme" aria-label="Changer le thème de lecture">◐</button><button type="button" class="toolbar-icon" id="fullscreen-reader" aria-label="Plein écran">⛶</button><a class="toolbar-icon" href="<?= e($readerFileUrl) ?>&download=1" aria-label="Télécharger le PDF">↓</a>
                </div>
            </header>
            <aside class="pdf-thumbnails" id="pdf-thumbnails" aria-label="Miniatures des pages"></aside>
            <main class="pdf-stage" id="pdf-stage" style="overflow-y:auto;overflow-x:hidden;"><div class="pdf-loading" id="pdf-loading"><span class="loading-ring"></span><p>Préparation de votre espace de lecture…</p></div><div class="pdf-pages" id="pdf-pages"></div></main>
            <footer class="pdf-mobile-tools"><button type="button" id="mobile-prev">←</button><span id="mobile-page">1 / —</span><button type="button" id="mobile-next">→</button></footer>
        </div>
    <?php elseif ($book['file_format'] === 'TXT'): ?>
        <article class="txt-reader reader-text-preview"><?php $text = file_get_contents($path); echo nl2br(e($text === false ? '' : $text)); ?></article>
    <?php elseif ($book['file_format'] === 'EPUB'): ?>
        <div class="epub-controls reader-epub-controls"><button type="button" class="btn btn-secondary" id="epub-prev">← Précédent</button><span id="epub-status">Chargement du livre…</span><button type="button" class="btn btn-secondary" id="epub-next">Suivant →</button></div>
        <div id="epub-viewer" class="epub-viewer"></div>
        <script src="https://cdn.jsdelivr.net/npm/epubjs@0.3.93/dist/epub.min.js"></script>
        <script>
        (async function(){const status=document.getElementById('epub-status');try{const response=await fetch('<?= e($readerFileUrl) ?>',{credentials:'same-origin'});if(!response.ok)throw new Error('Impossible de charger le fichier EPUB.');const book=ePub(await response.arrayBuffer());const rendition=book.renderTo('epub-viewer',{width:'100%',height:'100%',spread:'auto'});await rendition.display();document.getElementById('epub-prev').onclick=()=>rendition.prev();document.getElementById('epub-next').onclick=()=>rendition.next();status.textContent='Utilisez les boutons pour naviguer dans le livre.'}catch(error){status.textContent=error.message||'Erreur de lecture EPUB.'}})();
        </script>
    <?php endif; ?>
</section>
<?php if ($book['file_format'] === 'PDF'): ?>
<script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
<script src="<?= e(BASE_URL) ?>/assets/vendor/pdfjs/pdf.min.js"></script>
<script>window.PDF_READER_URL = <?= json_encode($readerFileUrl) ?>;</script>
<script src="<?= e(BASE_URL) ?>/assets/js/reader.js"></script>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

