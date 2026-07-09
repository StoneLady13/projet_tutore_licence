---
title: "e-Campus — Plateforme de Dématérialisation Académique"
subtitle: "Rapport de projet"
author: "Projet tutoré — Licence Informatique"
date: "Année académique 2025-2026"
lang: fr
documentclass: report
geometry:
  - margin=2.5cm
  - a4paper
fontsize: 11pt
linestretch: 1.25
colorlinks: true
linkcolor: RoyalBlue
urlcolor: RoyalBlue
toc: true
toc-depth: 2
numbersections: true
header-includes:
  - \usepackage{fancyhdr}
  - \pagestyle{fancy}
  - \fancyhead[L]{e-Campus}
  - \fancyhead[R]{Rapport de projet}
  - \fancyfoot[C]{\thepage}
---

\newpage

# Introduction

## Présentation générale

**e-Campus** est une plateforme web de dématérialisation de la vie académique développée dans le cadre d'un projet tutoré de Licence en Informatique. Elle centralise en un seul point d'entrée les principaux flux d'information d'un établissement d'enseignement supérieur : gestion des utilisateurs, planification des enseignements, tenue du cahier de texte, appel des présences et diffusion d'informations institutionnelles.

L'application vise à remplacer les circuits papier et les échanges dispersés (courriels, tableaux d'affichage physiques, feuilles d'émargement) par un système unifié, sécurisé et accessible depuis n'importe quel navigateur.

## Objectifs du projet

Les objectifs pédagogiques et fonctionnels du projet sont :

- Concevoir une application web complète appliquant les bonnes pratiques du génie logiciel.
- Modéliser une base de données relationnelle normalisée pour un domaine métier réel.
- Mettre en œuvre les mécanismes de sécurité fondamentaux d'une application web (authentification, autorisation, protection contre les attaques courantes).
- Proposer une expérience utilisateur claire et adaptée à quatre profils distincts : administrateur, enseignant, étudiant, parent.
- Livrer une solution installable sur un serveur WAMP/LAMP standard, sans dépendance externe complexe.

## Structure du document

Ce rapport est organisé comme suit. Le chapitre 2 décrit le contexte du projet et la problématique adressée. Le chapitre 3 présente l'analyse des besoins et la spécification des cas d'usage. Le chapitre 4 détaille la conception de l'application (architecture, modèle de données). Le chapitre 5 documente la réalisation technique. Le chapitre 6 est consacré à la sécurité. Le chapitre 7 présente la stratégie de tests, et le chapitre 8 conclut sur les perspectives d'évolution.

\newpage

# Contexte et problématique

## Contexte

Les établissements d'enseignement supérieur manipulent quotidiennement de grands volumes d'informations : emplois du temps, listes de présence, contenus de cours, ressources pédagogiques, annonces administratives. Traditionnellement, ces flux transitent par plusieurs supports hétérogènes :

- Feuilles d'émargement papier photocopiées puis archivées.
- Cahiers de texte manuscrits tenus par les enseignants.
- Panneaux d'affichage physiques dans les couloirs.
- Courriels individuels ou groupes de discussion informels.
- Fichiers bureautiques envoyés en pièce jointe.

Cette fragmentation pose plusieurs difficultés opérationnelles.

## Problématique

Les principaux problèmes identifiés sont :

1. **Perte d'information.** Les documents papier se dégradent, se perdent ou deviennent difficiles à consulter a posteriori. Le suivi de l'assiduité d'un étudiant sur une année complète nécessite de retrouver et de dépouiller manuellement des dizaines de feuilles.
2. **Manque de temps réel.** Une annonce affichée physiquement n'atteint que les étudiants présents sur le campus. Un changement d'emploi du temps annoncé le matin peut ne pas être vu par les concernés avant le cours.
3. **Absence de traçabilité.** L'historique des séances effectuées, des présences et des contenus enseignés est difficile à reconstituer pour un audit pédagogique.
4. **Cloisonnement des données.** Les informations liées à un enseignement (contenu, présences, ressources) sont dispersées entre plusieurs supports et acteurs, sans vue consolidée.
5. **Charge administrative.** La saisie manuelle et les recopies successives mobilisent du temps d'enseignants et d'administratifs sur des tâches à faible valeur ajoutée.

## Solution proposée

e-Campus répond à cette problématique en proposant une plateforme web unique, articulée autour de quatre modules fonctionnels complémentaires :

- **e-Academie** : référentiel des années académiques, classes, matières, enseignements et emplois du temps.
- **e-TextBook** : cahier de texte électronique permettant de planifier, ouvrir, remplir et clôturer chaque séance de cours.
- **e-Presence** : cahier d'appel numérique et tableau de bord des absences par classe.
- **e-Babillard** : publication d'annonces ciblées (campus entier, classe, matière, profil).

Un module transverse de **gestion des utilisateurs** permet au directeur de créer, activer, désactiver et inscrire les comptes.

\newpage

# Analyse des besoins

## Acteurs du système

Le système reconnaît quatre profils d'utilisateurs, chacun disposant de droits distincts.

| Rôle | Description | Périmètre principal |
|---|---|---|
| **Directeur** | Responsable de l'établissement, configuration globale | Tous les modules, gestion des utilisateurs, référentiels |
| **Enseignant** | Dispense un ou plusieurs enseignements | Cahier de texte, présences, publications |
| **Étudiant** | Inscrit dans une classe pour une année | Consultation des cours, ressources, absences le concernant |
| **Surveillant** | Chargé du suivi de l'assiduité et de la discipline | Cahier d'appel, consultation des emplois du temps et publications |

## Besoins fonctionnels

Les besoins fonctionnels ont été regroupés par module.

### Authentification et gestion des comptes

- L'utilisateur peut se connecter avec un email et un mot de passe.
- Un étudiant peut créer son compte via un formulaire d'inscription publique.
- L'administrateur peut créer manuellement un compte (utile pour les enseignants et parents).
- Un compte peut être désactivé sans être supprimé, pour bloquer temporairement l'accès.
- L'utilisateur peut se déconnecter à tout moment.

### e-Academie

- Créer, activer et supprimer une année académique.
- Créer et supprimer des classes rattachées à une année.
- Créer et supprimer des matières identifiées par un code unique.
- Affecter une matière à une classe et à un enseignant pour une année (enseignement).
- Définir les créneaux hebdomadaires d'emploi du temps.

### e-TextBook

- Programmer une séance à une date et un horaire donnés.
- Ouvrir une séance planifiée le jour du cours.
- Renseigner le contenu effectivement traité et les activités pour la séance suivante.
- Clôturer une séance et incrémenter automatiquement le compteur d'heures effectuées.

### e-Presence

- Sélectionner une séance ouverte pour lancer l'appel.
- Marquer chaque étudiant de la classe comme *présent*, *absent* ou *justifié*.
- Consulter un tableau de bord d'assiduité par classe avec taux calculé.

### e-Babillard

- Rédiger une publication avec titre, contenu et pièce jointe optionnelle.
- Cibler la publication vers l'ensemble du campus, une classe, une matière ou un profil.
- Supprimer sa propre publication (ou toute publication si administrateur).

## Besoins non fonctionnels

- **Sécurité.** L'application doit résister aux attaques web classiques : injections SQL, XSS, CSRF, détournement de session.
- **Ergonomie.** L'interface doit être responsive et utilisable sur mobile pour permettre l'appel des présences en salle de cours.
- **Portabilité.** L'application doit fonctionner sur toute pile WAMP/LAMP standard (Apache, MySQL, PHP 8.0+) sans configuration serveur particulière.
- **Simplicité de déploiement.** L'installation doit se faire via un unique script exécutable dans le navigateur.
- **Internationalisation.** L'interface est intégralement en français.

\newpage

# Conception

## Architecture générale

L'application suit une architecture web classique en trois couches, sans framework lourd, afin de garder le code lisible et pédagogique.

```
+-----------------------------------+
|  Navigateur (HTML/CSS/JS vanilla) |
+-----------------------------------+
             |
             |  HTTP (POST/GET)
             v
+-----------------------------------+
|  Serveur Apache + PHP 8.1          |
|  ---------------------------------|
|  - Pages (rendu HTML côté serveur) |
|  - APIs internes (JSON)            |
|  - Couche sécurité (session, CSRF) |
+-----------------------------------+
             |
             |  PDO
             v
+-----------------------------------+
|  MySQL / MariaDB (base ecampus)   |
+-----------------------------------+
```

- La **couche présentation** est constituée de pages PHP produisant du HTML, complétées de JavaScript vanilla pour les interactions asynchrones (modales, appel AJAX).
- La **couche métier** est répartie entre les scripts PHP des dossiers `pages/` (rendu) et `api/` (traitements POST retournant du JSON).
- La **couche accès aux données** utilise PDO avec requêtes préparées.

## Modèle conceptuel de données

Le schéma relationnel comporte dix tables principales. Les entités clés sont :

- **users** : compte utilisateur unifié, indépendamment du rôle.
- **annees_academiques** : périmètre temporel de rattachement.
- **classes** : groupe pédagogique d'étudiants pour une année.
- **matieres** : discipline enseignée, identifiée par un code.
- **enseignements** : table associative reliant matière, classe, enseignant et année. C'est la brique centrale du modèle : elle matérialise « qui enseigne quoi à qui ».
- **etudiants_classes** : inscription d'un étudiant dans une classe pour une année.
- **emplois_temps** : créneaux hebdomadaires récurrents.
- **seances** : instance concrète d'un cours à une date donnée.
- **presences** : marquage individuel des étudiants pour une séance.
- **babillard_posts** : publications de la messagerie institutionnelle.

## Diagramme relationnel simplifié

```
users ────< enseignements >──── matieres
  │              │
  │              └──── classes ────< etudiants_classes
  │              │
  │         annees_academiques
  │              │
  └────< presences >──── seances ────> enseignements
                                          │
                              emplois_temps
```

## Choix de conception notables

### Rôle unifié dans une seule table `users`

Plutôt que de créer une table par profil (`etudiants`, `enseignants`, `admins`), une colonne `role` de type `ENUM` distingue les profils. Cela simplifie la gestion des sessions, des jointures et des cas où un utilisateur change de rôle. La contrepartie est de devoir vérifier explicitement le rôle sur les actions sensibles.

### Table pivot `enseignements`

L'enseignement est modélisé comme une entité à part entière plutôt que comme une simple relation matière-classe. Cela permet d'y attacher des attributs propres (volume horaire prévu, heures effectuées, enseignant responsable) et de rattacher toutes les autres entités (séances, ressources, emploi du temps) à cet enseignement plutôt qu'à des couples (matière, classe) éparpillés.

### États explicites des séances

Chaque séance passe par trois états — `planifiee`, `ouverte`, `cloturee` — modélisés par un `ENUM`. Cette machine à états simple garantit qu'on ne peut faire l'appel que sur une séance ouverte et que la clôture est un événement irréversible qui déclenche le décompte des heures effectuées.

### Ciblage flexible du babillard

La table `babillard_posts` utilise un `cible_type` (`tous`, `classe`, `matiere`, `role`) combiné à un `cible_id` ou `cible_role`, ce qui évite d'introduire une table de jointure par type de cible. Le compromis est que la contrainte d'intégrité est portée par le code applicatif plutôt que par le SGBD.

\newpage

# Réalisation

## Environnement technique

| Composant | Version | Rôle |
|---|---|---|
| PHP | 8.1 | Langage serveur |
| MySQL / MariaDB | 5.7+ | Base de données relationnelle |
| Apache | 2.4 | Serveur HTTP (fourni par WAMP) |
| WAMP | 64 bits | Environnement de développement local |
| HTML5 / CSS3 | — | Interface utilisateur |
| JavaScript | ES2020 | Interactions client (vanilla, sans framework) |

Aucun gestionnaire de paquets (Composer, npm) n'est requis. Le projet fonctionne dès son extraction dans le répertoire `www` de WAMP.

## Arborescence du projet

```
ecampus/
├── accueil.php              Routeur principal après connexion
├── index.php                Page de connexion
├── signup.php               Inscription publique (étudiants)
├── logout.php               Déconnexion
├── install.php              Installateur (schéma + jeu de démo)
├── config/
│   └── database.php         Constantes et helper PDO
├── includes/
│   ├── security.php         Sessions, CSRF, auth, helpers rôle
│   ├── header.php           En-tête commun + menu latéral
│   ├── footer.php           Pied de page + inclusion JS
│   └── db_init.sql          Schéma SQL complet + seed
├── pages/                   Vues (une par module)
│   ├── dashboard.php
│   ├── academie.php
│   ├── textbook.php
│   ├── presence.php
│   ├── babillard.php
│   └── users.php
├── api/                     Points d'entrée POST/JSON
│   ├── academie.php
│   ├── textbook.php
│   ├── presence.php
│   ├── babillard.php
│   └── users.php
├── assets/
│   ├── css/style.css
│   └── js/app.js
└── uploads/                 Pièces jointes du babillard
```

## Séparation pages / APIs

Chaque module expose deux fichiers :

- `pages/<module>.php` : rendu HTML côté serveur, appelé via une navigation classique (`accueil.php?page=<module>`).
- `api/<module>.php` : point d'entrée pour les opérations d'écriture, invoqué en `POST` par le JavaScript client, qui répond en JSON.

Cette séparation permet de conserver un rendu initial rapide et référençable, tout en offrant une expérience réactive pour les créations, mises à jour et suppressions.

## Routage et contrôle d'accès

Le fichier `accueil.php` joue le rôle de contrôleur frontal après connexion :

```php
$page = $_GET['page'] ?? 'dashboard';
$allowed = ['dashboard','academie','textbook','presence','babillard','users'];
if (!in_array($page, $allowed, true)) $page = 'dashboard';
```

Ce filtrage par liste blanche empêche toute inclusion arbitraire de fichier. Chaque page inclut ensuite `require_login()` ou `require_role([...])` pour bloquer les accès non autorisés.

## Interaction client-serveur

Le JavaScript client s'appuie sur un utilitaire `api()` (défini dans `assets/js/app.js`) qui encapsule les appels `fetch` avec le token CSRF :

```javascript
async function api(module, action, data) {
    const fd = new FormData();
    fd.append('action', action);
    fd.append('csrf_token', csrfToken);
    for (const k in data) fd.append(k, data[k]);
    const res = await fetch(`api/${module}.php`, { method: 'POST', body: fd });
    const json = await res.json();
    if (!json.success) throw new Error(json.error);
    return json;
}
```

Le token CSRF est injecté dans une balise `<meta name="csrf-token">` par le header commun, garantissant qu'aucun appel ne peut être forgé depuis un autre domaine.

## Focus sur les modules

### e-Academie

Ce module réalise une gestion CRUD complète des cinq entités du référentiel académique (années, classes, matières, enseignements, emplois du temps). L'interface utilise un système d'onglets (`tabs`) pour naviguer entre les entités sans recharger la page. Les créations passent par des modales ouvertes en JavaScript et les suppressions par un bouton avec confirmation.

### e-TextBook

Le cahier de texte matérialise le cycle de vie d'une séance. La transition `planifiee → ouverte` est déclenchée par un simple bouton « Ouvrir la séance ». Une fois ouverte, l'enseignant peut renseigner le contenu et les activités à préparer via une modale dédiée. La clôture met à jour l'état et incrémente `heures_effectuees` de l'enseignement par le calcul de la durée entre `heure_debut` et `heure_fin`.

### e-Presence

L'appel se fait en deux temps : l'utilisateur sélectionne d'abord une séance dans la liste des séances actives, puis coche pour chaque étudiant l'un des trois états (présent, absent, justifié). Chaque clic déclenche un appel AJAX vers `api/presence.php` qui persiste immédiatement l'état, autorisant les corrections sans recharger la page. Le tableau de bord agrège ensuite par classe le nombre de présences, absences justifiées et absences injustifiées, et affiche un taux d'assiduité codé par couleur (vert ≥ 80 %, orange ≥ 60 %, rouge en dessous).

### e-Babillard

Ce module gère la diffusion d'annonces internes. La particularité est le ciblage flexible : le formulaire adapte dynamiquement les champs affichés selon le type de cible sélectionné (classe, matière, profil). L'upload de pièce jointe est optionnel, limité à 5 Mo et restreint à une liste blanche d'extensions (`pdf`, `doc`, `docx`, `png`, `jpg`, `jpeg`). Le nom de fichier est régénéré aléatoirement avant enregistrement pour éviter les collisions et les tentatives de path traversal.

### Gestion des utilisateurs

Réservé à l'administrateur (`require_role(['admin'])`), ce module liste tous les comptes avec leur rôle, statut et date de création. Trois actions rapides sont disponibles : inscription d'un étudiant dans une classe, bascule actif/inactif, suppression. La création utilise la même logique que l'inscription publique mais autorise le choix du rôle.

## Installateur

Le fichier `install.php` orchestre l'initialisation complète de la base :

1. Connexion au serveur MySQL sans base sélectionnée.
2. Création de la base `ecampus` si elle n'existe pas.
3. Exécution du schéma défini dans `includes/db_init.sql`.
4. Insertion d'un jeu de démonstration (6 utilisateurs, 3 classes, 5 matières, 5 enseignements, 5 créneaux, 3 séances, 2 publications), uniquement si la table `users` est vide.
5. Régénération des hash bcrypt côté PHP pour garantir leur validité.

Un avertissement rappelle explicitement de supprimer ce fichier après installation en environnement partagé.

\newpage

# Sécurité

La sécurité a été traitée de manière transverse dès la conception, en s'appuyant sur les recommandations de l'OWASP.

## Authentification

- Les mots de passe sont stockés hachés avec **bcrypt** (`password_hash` / `password_verify`) et un facteur de coût par défaut, résistant aux attaques par dictionnaire.
- Après un login réussi, la session est régénérée (`session_regenerate_id(true)`) pour prévenir les attaques par fixation de session.
- Les comptes désactivés (`actif = 0`) sont rejetés à la connexion et déconnectés à la volée si la désactivation intervient pendant une session active.

## Sessions

Les cookies de session sont configurés avec les attributs de durcissement suivants :

```php
session_start([
    'cookie_httponly' => true,   // Inaccessible en JavaScript
    'cookie_samesite' => 'Lax',  // Anti-CSRF sur navigation cross-site
    'use_strict_mode' => true,   // Rejet des ID de session non générés côté serveur
]);
```

## Protection CSRF

Un token cryptographique est généré à l'ouverture de la session (`bin2hex(random_bytes(32))`) et injecté dans chaque formulaire via la fonction `csrf_input()`. Les APIs vérifient sa présence avec `hash_equals` (comparaison en temps constant) et refusent la requête par un code HTTP 403 si le token est absent ou invalide.

## Protection contre l'injection SQL

**Toutes les requêtes** utilisent des requêtes préparées PDO avec paramètres liés. Aucune concaténation de variable dans une chaîne SQL n'a été tolérée. L'option `PDO::ATTR_EMULATE_PREPARES => false` force l'utilisation des vraies prepared statements côté serveur MySQL.

## Protection contre le XSS

Toute donnée provenant de la base et injectée dans le HTML passe par la fonction utilitaire `e()` qui applique `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`. Les contenus multi-lignes du babillard utilisent `nl2br(e($contenu))` pour préserver les sauts de ligne sans permettre d'injection HTML.

## Contrôle d'accès

Deux fonctions garantissent le contrôle d'accès :

- `require_login()` : bloque tout utilisateur non authentifié.
- `require_role([...])` : bloque tout utilisateur dont le rôle n'est pas dans la liste passée en argument, avec un `http_response_code(403)`.

Ces fonctions sont appelées en tête de chaque page et de chaque API sensible.

## Upload de fichiers

Le module babillard applique quatre restrictions cumulatives sur les uploads :

1. Vérification que le champ `UPLOAD_ERR_OK` a été retourné par PHP.
2. Extension présente dans la liste blanche (`pdf`, `doc`, `docx`, `png`, `jpg`, `jpeg`).
3. Taille inférieure à 5 Mo.
4. Nom de fichier régénéré côté serveur avec `bin2hex(random_bytes(8))`, ce qui neutralise toute tentative de path traversal ou de collision.

## Résumé des mécanismes en place

| Menace OWASP | Mécanisme de défense |
|---|---|
| Injection SQL | PDO prepared statements + `EMULATE_PREPARES = false` |
| XSS | `htmlspecialchars` systématique via `e()` |
| CSRF | Token 32 octets vérifié par `hash_equals` |
| Fixation de session | `session_regenerate_id` après login |
| Vol de cookie | `HttpOnly` + `SameSite=Lax` |
| Path traversal (upload) | Nom généré côté serveur + extension whitelist |
| Contournement d'autorisation | `require_login` / `require_role` en tête de fichier |
| Force brute mot de passe | Bcrypt (coût par défaut) |

\newpage

# Tests

## Stratégie de tests

Compte tenu du périmètre du projet, la stratégie de test a été volontairement pragmatique et centrée sur trois axes complémentaires :

1. **Vérification statique du code.** Chaque fichier PHP est passé à `php -l` (lint natif) pour détecter les erreurs de syntaxe avant tout déploiement. Un script parcourt récursivement le projet et arrête la chaîne de livraison si le moindre fichier est en erreur.
2. **Tests fonctionnels manuels par cas d'usage.** Chaque module a été testé de bout en bout dans le navigateur, en simulant successivement chaque profil (administrateur, enseignant, étudiant) via les comptes de démonstration.
3. **Tests de sécurité ciblés.** Les points d'entrée sensibles (authentification, CSRF, upload, autorisation) ont fait l'objet de vérifications spécifiques.

## Résultats du lint statique

L'analyse a porté sur 20 fichiers PHP couvrant l'intégralité du code applicatif. Résultat obtenu avec PHP 8.1 :

```
Fichiers analysés : 20
Erreurs détectées : 0
Statut : OK
```

## Cas de tests fonctionnels

Le tableau ci-dessous récapitule un extrait représentatif des scénarios exécutés.

| # | Scénario | Résultat attendu | Statut |
|---|---|---|---|
| T01 | Connexion avec un email inconnu | Message « Identifiants incorrects » | OK |
| T02 | Connexion admin avec `admin123` | Redirection vers le tableau de bord | OK |
| T03 | Création d'un compte étudiant via `signup.php` | Compte créé, redirection vers login | OK |
| T04 | Tentative d'accès à `accueil.php?page=users` en tant qu'étudiant | HTTP 403 | OK |
| T05 | Création d'une année académique | Ligne visible dans l'onglet Années | OK |
| T06 | Activation d'une année (basculement) | Une seule année active en base | OK |
| T07 | Programmation puis ouverture d'une séance | Statut passe à « ouverte » | OK |
| T08 | Clôture d'une séance | `heures_effectuees` incrémenté | OK |
| T09 | Appel des présences sur une séance ouverte | États persistés en base | OK |
| T10 | Taux d'assiduité du tableau de bord | Calcul cohérent avec les présences saisies | OK |
| T11 | Publication d'un message ciblé sur une classe | Visible dans le fil du babillard | OK |
| T12 | Upload d'un fichier `.exe` sur le babillard | Refus « Type non autorisé » | OK |
| T13 | Upload d'un fichier de 8 Mo | Refus « Fichier trop volumineux » | OK |
| T14 | Requête POST sans token CSRF | Réponse JSON HTTP 403 | OK |
| T15 | Déconnexion puis retour arrière navigateur | Redirection vers `index.php?erreur=session` | OK |

## Tests de sécurité

- **Injection SQL.** Tentative de connexion avec `admin@ecampus.local' OR '1'='1` en email : refusée, le paramètre est encodé littéralement par la requête préparée.
- **XSS.** Publication d'un message contenant `<script>alert(1)</script>` : le contenu est affiché en texte, aucune balise n'est exécutée.
- **CSRF.** Formulaire hébergé sur un domaine externe soumettant une action `users/create` : bloqué par la vérification du token.
- **Session.** Modification manuelle du cookie de session : la session est invalidée par `use_strict_mode`.

## Limites reconnues

Le projet ne dispose pas de tests automatisés unitaires (PHPUnit) ni de tests d'intégration continus. Cet ajout constitue l'une des perspectives d'amélioration prioritaires.

\newpage

# Conclusion et perspectives

## Bilan

Le projet e-Campus a permis de concevoir et réaliser une plateforme fonctionnelle de gestion académique couvrant les quatre besoins identifiés : gestion du référentiel pédagogique, cahier de texte électronique, cahier d'appel numérique et diffusion d'annonces internes. L'application est utilisable dès l'installation, dispose d'une interface soignée et applique les bonnes pratiques de sécurité web.

Sur le plan pédagogique, le projet a permis de mettre en pratique :

- La modélisation d'une base de données relationnelle réelle avec ses contraintes d'intégrité.
- L'architecture d'une application web multi-rôles.
- L'application concrète des principes de sécurité de l'OWASP.
- La séparation entre rendu HTML et API JSON.
- La conception d'une interface utilisateur cohérente et responsive sans framework front.

## Perspectives d'évolution

Plusieurs pistes d'évolution ont été identifiées pour une version future :

1. **Notation et évaluations.** Ajouter un module de saisie et de calcul de moyennes par matière, avec bulletins imprimables au format PDF.
2. **Notifications.** Alerter par email ou notification web les étudiants concernés lors d'une nouvelle publication ciblée ou d'un changement d'emploi du temps.
3. **API mobile.** Exposer une API REST authentifiée par jeton (JWT) pour permettre le développement d'une application mobile compagnon.
4. **Tests automatisés.** Introduire une suite PHPUnit couvrant au moins les APIs, et une intégration continue via GitHub Actions.
5. **Import de masse.** Permettre à l'administrateur d'importer une promotion complète depuis un fichier CSV plutôt qu'une saisie manuelle.
6. **Rôle parent enrichi.** Compléter le profil parent d'une relation explicite parent-enfant et de tableaux de bord dédiés.
7. **Signature électronique du cahier de texte.** Ajouter une signature numérique horodatée à la clôture des séances pour renforcer la valeur probante.
8. **Journalisation.** Enregistrer un journal d'audit des actions sensibles (créations, suppressions, désactivations) pour la traçabilité administrative.

## Conclusion

e-Campus démontre qu'une plateforme académique complète peut être réalisée avec les technologies web fondamentales, sans framework lourd, tout en respectant les standards de qualité et de sécurité attendus d'une application en production. Le socle mis en place est extensible et se prête aisément aux évolutions listées ci-dessus. Il constitue une base solide pour un déploiement pilote au sein d'un établissement partenaire.

\newpage

# Annexes

## Annexe A — Comptes de démonstration

| Rôle | Email | Mot de passe |
|---|---|---|
| Directeur | directeur@ecampus.local | admin123 |
| Enseignant | jean.kouassi@ecampus.local | admin123 |
| Enseignant | awa.diallo@ecampus.local | admin123 |
| Étudiant | ibrahim.traore@ecampus.local | admin123 |
| Étudiant | marie.bamba@ecampus.local | admin123 |
| Étudiant | ali.ouattara@ecampus.local | admin123 |
| Surveillant | fatou.kone@ecampus.local | admin123 |

## Annexe B — Procédure d'installation

1. Extraire le projet dans `C:\wamp64\www\ecampus`.
2. Démarrer WAMP (Apache + MySQL en vert).
3. Ouvrir dans un navigateur : `http://localhost/ecampus/install.php`.
4. Vérifier que toutes les étapes sont marquées comme réussies.
5. Supprimer `install.php` du répertoire.
6. Se connecter via `http://localhost/ecampus/index.php` avec les identifiants de démonstration.

## Annexe C — Résumé des tables

| Table | Rôle | Cardinalité (démo) |
|---|---|---|
| users | Comptes utilisateurs | 6 |
| annees_academiques | Années scolaires | 2 |
| classes | Groupes pédagogiques | 3 |
| matieres | Disciplines | 5 |
| enseignements | Affectations matière×classe×prof | 5 |
| etudiants_classes | Inscriptions | 3 |
| emplois_temps | Créneaux hebdomadaires | 5 |
| seances | Séances datées | 3 |
| presences | Marquages présents/absents | 0 |
| babillard_posts | Publications | 2 |
