<?php
/**
 * Formulaire livre partagé par books/add.php et books/edit.php.
 *
 * Variables attendues :
 *   $formData    données du formulaire (title, author, genre_id, file_format, status, description, is_favorite)
 *   $genres      liste des genres (id, nom, couleur)
 *   $formAction  URL de soumission
 *   $submitLabel texte du bouton principal
 *   $cancelUrl   URL du bouton « Annuler »
 *   $bookId      (optionnel) identifiant du livre en cours de modification
 */
if (!isset($formData, $genres, $formAction, $submitLabel, $cancelUrl)) {
    exit;
}
?>

<form method="post" action="<?= e($formAction) ?>" class="book-form">
    <?= csrf_field() ?>

    <?php if (!empty($bookId)): ?>
        <input type="hidden" name="id" value="<?= (int) $bookId ?>">
    <?php endif; ?>

    <div class="form-group">
        <label for="title" class="form-label">Titre *</label>
        <input
            type="text"
            id="title"
            name="title"
            class="form-control"
            maxlength="200"
            placeholder="Exemple : Clean Code"
            value="<?= e($formData['title']) ?>"
            required
        >
    </div>

    <div class="form-group">
        <label for="author" class="form-label">Auteur *</label>
        <input
            type="text"
            id="author"
            name="author"
            class="form-control"
            maxlength="150"
            placeholder="Exemple : Robert C. Martin"
            value="<?= e($formData['author']) ?>"
            required
        >
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="genre_id" class="form-label">Genre</label>
            <select id="genre_id" name="genre_id" class="form-control">
                <option value="">— Aucun genre —</option>
                <?php foreach ($genres as $genre): ?>
                    <option
                        value="<?= (int) $genre['id'] ?>"
                        <?= (int) $formData['genre_id'] === (int) $genre['id'] ? 'selected' : '' ?>
                    >
                        <?= e($genre['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="file_format" class="form-label">Format du fichier</label>
            <select id="file_format" name="file_format" class="form-control">
                <?php foreach (BOOK_FORMATS as $value => $label): ?>
                    <option
                        value="<?= e($value) ?>"
                        <?= $formData['file_format'] === $value ? 'selected' : '' ?>
                    >
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="status" class="form-label">Statut de lecture</label>
            <select id="status" name="status" class="form-control">
                <?php foreach (BOOK_STATUSES as $value => $label): ?>
                    <option
                        value="<?= e($value) ?>"
                        <?= $formData['status'] === $value ? 'selected' : '' ?>
                    >
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="form-group">
        <label for="description" class="form-label">Description</label>
        <textarea
            id="description"
            name="description"
            class="form-control"
            rows="5"
            maxlength="5000"
            placeholder="Résumé ou notes personnelles sur ce livre (facultatif)"
        ><?= e($formData['description']) ?></textarea>
    </div>

    <div class="form-group">
        <label class="form-check">
            <input
                type="checkbox"
                name="is_favorite"
                value="1"
                <?= !empty($formData['is_favorite']) ? 'checked' : '' ?>
            >
            <span>⭐ Ajouter ce livre à mes favoris</span>
        </label>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">
            <?= e($submitLabel) ?>
        </button>

        <a href="<?= e($cancelUrl) ?>" class="btn btn-secondary">
            Annuler
        </a>
    </div>
</form>
