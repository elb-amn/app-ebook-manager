# App E-Book Manager

Application web PHP permettant de gérer une bibliothèque personnelle de livres numériques.

## Fonctionnalités

- Inscription et connexion des utilisateurs
- Gestion du profil utilisateur
- Ajout, modification et suppression de livres
- Gestion des genres
- Gestion des favoris
- Suivi du statut de lecture
- Tableau de bord avec statistiques
- Interface responsive

## Technologies utilisées

- PHP
- MySQL
- HTML5
- CSS3
- JavaScript
- Apache avec XAMPP

## Installation

1. Placer le projet dans l'un des emplacements suivants :

```text
C:\xampp\htdocs\claud_project_final\app-ebook-manager
C:\xampp\htdocs\app-ebook-manager
```

2. Démarrer Apache et MySQL depuis XAMPP.

3. Ouvrir phpMyAdmin :

```text
http://localhost/phpmyadmin
```

4. Importer le fichier `sql/schema.sql`.

5. Vérifier que la base de données s'appelle `ebook_manager`.

## Accès à l'application

Selon l'emplacement choisi :

```text
http://localhost/claud_project_final/app-ebook-manager/
http://localhost/app-ebook-manager/
```

Les liens internes sont détectés automatiquement dans les deux cas.

## Pages principales

| Page | URL |
| --- | --- |
| Dashboard | `/index.php` |
| Connexion | `/auth/login.php` |
| Inscription | `/auth/register.php` |
| Profil | `/auth/profile.php` |
| Gestion des genres | `/genres/manage.php` |
| Liste des livres | `/books/list.php` |

## Structure du projet

```text
app-ebook-manager/
├── index.php
├── config/
├── sql/
├── includes/
├── auth/
├── books/
├── genres/
└── assets/
    ├── css/
    ├── js/
    └── img/
```

## Équipe

Projet réalisé par une équipe de trois étudiants.

- Étudiant 1 : Backend et authentification
- Étudiant 2 : Gestion des livres
- Étudiant 3 : Frontend, Dashboard et design

## Branche frontend

```text
feature/frontend-dashboard-design
```

## Licence

Ce projet est réalisé dans un cadre académique.
