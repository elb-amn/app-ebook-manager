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
require_once __DIR__ . '/../includes/header.php';
?>
<section class="container reader-page">
    <div class="page-header">
        <div>
            <h1 class="page-title">📚 E-Book Manager</h1>
            <p class="page-subtitle"><?= e($book['title']) ?> — <?= e($book['author']) ?></p>
        </div>
        <a href="detail.php?id=<?= (int) $bookId ?>" class="btn btn-secondary">← Retour aux détails</a>
    </div>
    <div class="reader-toolbar">
        <strong><?= e($book['original_filename'] ?? $book['title']) ?></strong>
        <span><?= e(book_format_label($book['file_format'])) ?></span>
        <a class="btn btn-secondary" href="download.php?id=<?= (int) $bookId ?>&download=1">Télécharger</a>
    </div>
    <?php if ($book['file_format'] === 'PDF'): ?>
        <iframe class="book-reader-frame" title="Lecteur PDF" src="download.php?id=<?= (int) $bookId ?>"></iframe>
    <?php elseif ($book['file_format'] === 'TXT'): ?>
        <article class="txt-reader"><?php
            $text = file_get_contents($path);
            echo nl2br(e($text === false ? '' : $text));
        ?></article>
    <?php elseif ($book['file_format'] === 'EPUB'): ?>
        <div class="epub-controls">
            <button type="button" class="btn btn-secondary" id="epub-prev">← Précédent</button>
            <span id="epub-status" aria-live="polite">Chargement du livre…</span>
            <button type="button" class="btn btn-secondary" id="epub-next">Suivant →</button>
        </div>
        <div id="epub-viewer" class="epub-viewer"></div>
        <script src="https://cdn.jsdelivr.net/npm/epubjs@0.3.93/dist/epub.min.js"></script>
        <script>
        (async function () {
            const status = document.getElementById('epub-status');
            try {
                const response = await fetch('download.php?id=<?= (int) $bookId ?>', {credentials: 'same-origin'});
                if (!response.ok) throw new Error('Impossible de charger le fichier EPUB.');
                const buffer = await response.arrayBuffer();
                const book = ePub(buffer);
                const rendition = book.renderTo('epub-viewer', {width: '100%', height: '100%', spread: 'auto'});
                await rendition.display();
                document.getElementById('epub-prev').addEventListener('click', () => rendition.prev());
                document.getElementById('epub-next').addEventListener('click', () => rendition.next());
                status.textContent = 'Utilisez les boutons pour naviguer dans le livre.';
                document.addEventListener('keyup', event => {
                    if (event.key === 'ArrowRight') rendition.next();
                    if (event.key === 'ArrowLeft') rendition.prev();
                });
            } catch (error) {
                status.textContent = error.message || 'Erreur de lecture EPUB.';
            }
        })();
        </script>
    <?php else: ?>
        <div class="alert alert-warning">Ce format ne dispose pas de lecteur intégré.</div>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
