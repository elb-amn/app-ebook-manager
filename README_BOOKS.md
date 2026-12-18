# Documentation technique — Module Books

## 1. Périmètre

Le module `books/` conserve les fonctionnalités de gestion déjà présentes (liste, ajout, détail, modification, suppression, favoris et statut de lecture) et ajoute l'importation locale de fichiers PDF, EPUB, TXT et MOBI.

- PDF : affichage dans le lecteur PDF natif du navigateur.
- EPUB : affichage avec epub.js chargé depuis jsDelivr (connexion Internet nécessaire au chargement de la bibliothèque JavaScript).
- TXT : affichage du texte échappé côté PHP.
- MOBI : téléchargement uniquement. Les navigateurs ne disposent pas d'un lecteur MOBI natif ; aucune lecture intégrée n'est annoncée.

Le stockage est local dans `uploads/books/`. Aucun compte Google, aucune API Google Drive et aucun Composer ne sont nécessaires.

## 2. Fichiers ajoutés ou modifiés

| Chemin | Modification | Rôle |
|---|---|---|
| `sql/schema.sql` | Modifié | Ajoute TXT et les métadonnées de fichier pour les nouvelles installations. |
| `sql/migration_books_files.sql` | Ajouté | Migration à exécuter une seule fois sur une base existante. |
| `includes/functions.php` | Modifié | Détection dynamique de BASE_URL, compatible avec les noms de dossier `app-ebook-manager` et `application-ebook-manager`. |
| `includes/book_helpers.php` | Modifié | Validation, stockage aléatoire, résolution de chemin et suppression sécurisée des fichiers. |
| `includes/book_form.php` | Modifié | Formulaire multipart avec champ fichier ; le format est déterminé par l'extension validée côté serveur. |
| `books/add.php` | Modifié | Ajoute le livre et ses métadonnées de fichier. |
| `books/edit.php` | Modifié | Remplace le fichier si un nouveau fichier est fourni ; sinon conserve l'ancien. |
| `books/detail.php` | Modifié | Affiche le fichier, sa taille, les actions Lire et Télécharger. |
| `books/delete.php` | Modifié | Supprime le fichier local après suppression réussie de la ligne SQL. |
| `books/reader.php` | Ajouté | Lecteur PDF, EPUB et TXT ; redirige MOBI vers le détail avec explication. |
| `books/download.php` | Ajouté | Sert le fichier après contrôle de connexion, propriété et chemin. |
| `assets/css/style.css` | Modifié | Styles du lecteur et du champ d'importation. |
| `uploads/books/.htaccess` | Ajouté | Bloque l'accès HTTP direct au dossier des fichiers. |
| `.gitignore` | Modifié | Empêche l'envoi des livres personnels sur Git. |

## 3. Installation sur une base existante

1. Faire une sauvegarde du dossier du projet et de la base `ebook_manager`.
2. Démarrer Apache et MySQL dans XAMPP.
3. Ouvrir phpMyAdmin et sélectionner `ebook_manager`.
4. Ouvrir l'onglet SQL et exécuter le contenu de `sql/migration_books_files.sql` une seule fois.
5. Copier les fichiers du projet livré dans le dossier de l'application, en conservant les fichiers de configuration locaux.
6. Vérifier que `uploads/books/` existe et que le compte Apache/PHP peut y écrire.
7. Tester une importation depuis `books/add.php`.

Pour une nouvelle base, utiliser le `sql/schema.sql` mis à jour à la place de la migration. Ne pas exécuter les deux pour la même base.

## 4. Configuration PHP / XAMPP

La limite applicative est fixée à 20 Mo. PHP doit accepter au moins cette taille. Dans `C:\xampp\php\php.ini`, vérifier par exemple :

```ini
file_uploads = On
upload_max_filesize = 20M
post_max_size = 22M
max_file_uploads = 20
```

Redémarrer Apache après modification de `php.ini`. La configuration réellement chargée par Apache peut être vérifiée avec une page temporaire `phpinfo()` (à supprimer après vérification).

Extensions PHP utilisées : `fileinfo` pour identifier le type MIME. Les fonctions `finfo` et `random_bytes` sont requises. Le code utilise `str_starts_with`, donc PHP 8.0 ou supérieur est recommandé.

## 5. Flux d'importation

1. Le formulaire envoie `multipart/form-data`.
2. `store_book_upload()` vérifie le code d'erreur, la taille, l'extension et une signature simple du contenu.
3. Le nom d'origine est conservé en base pour l'affichage ; le fichier physique reçoit un nom aléatoire de 48 caractères hexadécimaux.
4. Le fichier est placé dans `uploads/books/`.
5. `books/add.php` ou `books/edit.php` enregistre `file_path`, `original_filename`, `mime_type`, `file_size` et `file_format` dans MySQL.
6. En modification, l'ancien fichier n'est supprimé qu'après l'enregistrement réussi du nouveau.

Formats acceptés : `.pdf`, `.epub`, `.txt`, `.mobi`. Taille maximale : 20 Mo par fichier.

## 6. Sécurité mise en place

- Les pages et points d'accès de fichier exigent une session authentifiée.
- Les requêtes SQL sont préparées avec PDO.
- `find_user_book()` limite la récupération au propriétaire (`user_id`).
- `download.php` et `reader.php` vérifient la propriété avant d'accéder au fichier.
- Le nom de stockage est aléatoire ; le nom fourni par l'utilisateur n'est jamais utilisé comme chemin.
- Le chemin est contrôlé par expression régulière et `realpath()` avant lecture/suppression.
- `.htaccess` interdit l'accès direct HTTP à `uploads/books/` ; les fichiers sont servis par PHP après contrôle.
- Les formulaires conservent la protection CSRF existante.
- Les fichiers importés ne sont pas versionnés par Git.

Déployer derrière Apache avec `AllowOverride` activé pour que `.htaccess` soit appliqué. Vérifier également que le dossier `uploads/books/` n'est pas servi par un autre alias Apache.

## 7. Lecture

- `reader.php?id=ID` vérifie l'utilisateur et le fichier.
- PDF : iframe qui appelle `download.php?id=ID` ; le navigateur fournit son lecteur PDF intégré.
- EPUB : epub.js télécharge le contenu via `download.php` (session incluse) puis affiche le livre avec navigation précédente/suivante et flèches clavier.
- TXT : le contenu est lu côté serveur et échappé avec `e()` avant affichage.
- MOBI : pas de lecteur navigateur ; bouton de téléchargement proposé.

La bibliothèque epub.js est référencée depuis jsDelivr. Pour un environnement sans Internet, télécharger et héberger localement la distribution epub.js puis modifier la balise `<script>` dans `books/reader.php`.

## 8. Tests fonctionnels à effectuer

| Test | Résultat attendu |
|---|---|
| Ajouter un livre sans fichier | Le livre est enregistré, sans chemin de fichier. |
| Importer un PDF valide | Le fichier est stocké et le bouton Lire ouvre le lecteur du navigateur. |
| Importer un EPUB valide | Le lecteur EPUB affiche le contenu et les boutons de navigation fonctionnent. |
| Importer un TXT | Le texte s'affiche ; les balises HTML éventuelles sont affichées comme texte, pas exécutées. |
| Importer un MOBI valide | Le fichier est stocké et téléchargeable ; la lecture intégrée n'est pas proposée. |
| Importer un fichier `.exe` renommé `.pdf` | Refusé par la vérification de signature PDF. |
| Importer un fichier de plus de 20 Mo | Refusé (si la limite PHP est correctement configurée). |
| Modifier un livre sans sélectionner de fichier | L'ancien fichier est conservé. |
| Remplacer le fichier d'un livre | Le nouveau fichier est utilisé et l'ancien est supprimé après succès SQL. |
| Supprimer un livre | La ligne SQL et le fichier local correspondant sont supprimés. |
| Ouvrir le fichier d'un autre utilisateur | Refus / 404, aucun contenu n'est servi. |

## 9. Limites et points de déploiement

- La lecture MOBI n'est pas prise en charge dans le navigateur ; prévoir une conversion en EPUB/PDF ou un lecteur externe si cette exigence devient obligatoire.
- EPUB.js dépend actuellement d'un CDN externe.
- La validation du type de fichier réduit les risques mais ne remplace pas un antivirus ni une analyse approfondie des documents importés.
- Le quota de 20 Mo peut être modifié dans `BOOK_UPLOAD_MAX_BYTES` et doit rester cohérent avec `php.ini`.
- Les fichiers uploadés sont exclus de Git ; prévoir une stratégie de sauvegarde des données `uploads/books/` en production.
- La migration SQL ajoute les colonnes sans supprimer les données existantes. Elle doit être exécutée une seule fois.

## 10. URLs locales de test

En supposant que le dossier du projet s'appelle `app-ebook-manager` :

- `http://localhost/app-ebook-manager/books/list.php`
- `http://localhost/app-ebook-manager/books/add.php`
- `http://localhost/app-ebook-manager/books/reader.php?id=ID_DU_LIVRE`

Le nom du dossier dans l'URL doit correspondre exactement au dossier placé sous `C:\xampp\htdocs\`.
