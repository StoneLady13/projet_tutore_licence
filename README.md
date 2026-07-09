# e-Campus — Plateforme de dématérialisation académique

Projet tutoré de Licence en Informatique. Application web PHP/MySQL centralisant la gestion académique d'un établissement : cahier de texte, appel des présences, ressources pédagogiques et publications institutionnelles.

## Fonctionnalités

- **Authentification** multi-rôles (directeur, enseignant, étudiant, surveillant) — bcrypt, sessions durcies, CSRF, XSS/SQLi.
- **e-Academie** — années académiques, classes, matières, enseignements, emplois du temps.
- **e-TextBook** — planification, ouverture, contenu et clôture des séances.
- **e-Presence** — cahier d'appel avec états présent/absent/justifié, motif de justification, tableau de bord des taux d'assiduité.
- **e-Babillard** — publications ciblées (campus / classe / matière / profil), pièces jointes, filtrage automatique selon l'audience.
- **Ressources pédagogiques** — documents et liens attachés à un enseignement.
- **Mon profil** — mise à jour des informations et changement de mot de passe pour tous les utilisateurs.
- **Gestion des utilisateurs** — CRUD complet, recherche, filtre par rôle, réinitialisation de mot de passe (directeur).

## Prérequis

- Serveur Apache 2.4+
- PHP 7.4+ (compatible 8.x)
- MySQL / MariaDB 5.7+
- Environnement WAMP / LAMP / XAMPP

## Installation

1. Cloner le dépôt dans le répertoire `www` du serveur (ex. `C:\wamp64\www\ecampus`).
2. Démarrer Apache et MySQL.
3. Ouvrir dans un navigateur : `http://localhost/ecampus/install.php`.
4. Supprimer `install.php` une fois l'installation terminée.
5. Se connecter via `http://localhost/ecampus/index.php`.

## Comptes de démonstration

Mot de passe pour tous : `admin123`

| Rôle | Email |
|---|---|
| Directeur | directeur@ecampus.local |
| Enseignant | jean.kouassi@ecampus.local |
| Enseignant | awa.diallo@ecampus.local |
| Étudiant | ibrahim.traore@ecampus.local |
| Étudiant | marie.bamba@ecampus.local |
| Étudiant | ali.ouattara@ecampus.local |
| Surveillant | fatou.kone@ecampus.local |

## Structure du projet

```
ecampus/
├── accueil.php              Routeur principal après connexion
├── index.php                Page de connexion
├── signup.php               Inscription publique (étudiants)
├── logout.php               Déconnexion
├── install.php              Installateur BDD + jeu de démo
├── config/
│   └── database.php         Constantes PDO
├── includes/
│   ├── security.php         Sessions, CSRF, authentification
│   ├── header.php           En-tête + menu latéral
│   ├── footer.php           Pied de page
│   └── db_init.sql          Schéma SQL complet
├── pages/                   Vues des modules
├── api/                     Points d'entrée POST/JSON
├── assets/
│   ├── css/style.css
│   └── js/app.js
├── uploads/                 Pièces jointes
└── docs/
    └── rapport.md           Rapport de projet (Markdown → PDF via Pandoc)
```

## Sécurité

- Requêtes préparées PDO (protection SQL injection)
- `htmlspecialchars` systématique via helper `e()` (XSS)
- Token CSRF vérifié par `hash_equals` sur toutes les APIs
- `session_regenerate_id` après connexion (anti-fixation)
- Cookies `HttpOnly` + `SameSite=Lax`
- Upload : whitelist d'extension + nom régénéré + limite de taille

## Rapport de projet

Le rapport détaillé est dans `docs/rapport.md`. Pour générer le PDF :

```bash
cd docs
pandoc rapport.md -o rapport.pdf --pdf-engine=xelatex --toc --number-sections
```

Voir `docs/GENERER_PDF.md` pour les instructions détaillées (installation Pandoc + MiKTeX).

## Licence

Projet académique — Licence Informatique.
