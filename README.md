# BALIGH+ — Plateforme citoyenne de signalement urbain

Plateforme web **multilingue (العربية / Français / English, avec affichage RTL)** permettant aux citoyens de signaler des problèmes urbains (voirie, éclairage, déchets, eau…) et à l'administration de les suivre et de les traiter.

> Projet de fin d'études — Master 2 ISIL, Université Akli Mohand Oulhadj, Bouira (2026).

## Aperçu

<!-- Ajoutez vos captures d'écran dans le dossier /screenshots puis décommentez : -->
<!-- ![Accueil](screenshots/home.png) -->
<!-- ![Carte](screenshots/map.png) -->
<!-- ![Tableau de bord admin](screenshots/dashboard.png) -->

## Fonctionnalités

**Citoyens**
- Inscription / connexion, profil, liste de mes signalements
- Création de signalement avec **jusqu'à 6 photos** (5 Mo max par image)
- **Géolocalisation** automatique (Geolocation API) et choix de la **wilaya / commune** (58 wilayas)
- Signalement anonyme possible
- **Carte interactive** (Leaflet) avec regroupement des marqueurs
- Votes et commentaires sur les signalements
- Historique des statuts et notifications
- Numéro de référence automatique par wilaya (ex. `2026/10/0001`)
- Interface en arabe (RTL), français et anglais

**Administration**
- Tableau de bord avec **statistiques et graphiques** (Chart.js)
- Gestion des signalements (changement de statut) et des utilisateurs
- **Export CSV**

**Sécurité**
- Mots de passe hachés (`password_hash` / `password_verify`)
- Requêtes préparées **PDO** (injections SQL)
- Échappement des sorties (XSS) et en-têtes de sécurité HTTP
- Validation des images téléversées (extension, taille, `getimagesize`) et noms de fichiers aléatoires
- Sessions sécurisées (cookie `httponly`, `SameSite=Strict`, expiration après 2 h d'inactivité)

## Technologies

| Couche | Technologies |
|---|---|
| Back end | PHP 8 (PDO), sessions PHP, API JSON |
| Base de données | MySQL (utf8mb4) |
| Front end | HTML5, CSS3, JavaScript (Fetch API, Geolocation API), Bootstrap 5, Bootstrap Icons |
| Cartographie | Leaflet, Leaflet.markercluster |
| Graphiques | Chart.js |
| Environnement local | XAMPP / WAMP |

## Installation

1. Installez [XAMPP](https://www.apachefriends.org/) (PHP 8+ et MySQL) et démarrez **Apache** et **MySQL**.
2. Copiez le dossier du projet dans `C:\xampp\htdocs\balligh`.
3. Ouvrez `http://localhost/phpmyadmin`, créez une base nommée **`balligh_db`** (interclassement `utf8mb4_unicode_ci`), puis importez `balligh.sql`.
4. Vérifiez les paramètres de connexion dans `config.php` (par défaut : `localhost`, utilisateur `root`, mot de passe vide).
5. Créez le dossier `uploads/` s'il n'existe pas (il est créé automatiquement au premier envoi de photo).
6. Ouvrez `http://localhost/balligh/`.

### Compte administrateur
`balligh.sql` crée un compte administrateur `admin@balligh.dz`. **Changez immédiatement son mot de passe** (générez un nouveau hash avec `password_hash()` et mettez à jour la table `users`) avant tout déploiement.

## Structure du projet

```
balligh/
├── index.php, reports.php, report_detail.php   # Pages publiques
├── create_report.php, my_reports.php, profile.php
├── map.php                                      # Carte interactive
├── dashboard.php                                # Espace administrateur
├── login.php, logout.php
├── api.php                                      # Endpoints JSON (communes, votes, export CSV…)
├── config.php                                   # Connexion PDO, session, helpers
├── header.php, footer.php
├── assets/ (style.css, script.js)
├── uploads/                                     # Photos téléversées (non versionnées)
└── balligh.sql                                  # Schéma + compte admin
```

Tables : `users`, `reports`, `report_images`, `report_votes`, `report_history`, `comments`, `notifications`.

## Pistes d'amélioration

- Jeton CSRF sur les formulaires
- Notifications par e-mail
- Docker Compose (PHP + MySQL) pour un déploiement reproductible
- Tests automatisés

## Auteur

[Prénom NOM](https://github.com/votre-profil) — Master 2 ISIL
