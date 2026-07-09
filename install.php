<?php
/**
 * Installateur e-Campus.
 * Exécuter UNE FOIS : http://localhost/ecampus/install.php
 * - Crée la base "ecampus" et toutes les tables
 * - Insère les données de démarrage
 * - Génère les vrais hash bcrypt pour les comptes de démonstration
 *
 * À SUPPRIMER après installation en environnement partagé.
 */

require_once __DIR__ . '/config/database.php';

$errors = [];
$steps = [];

try {
    // 1) Connexion au serveur MySQL (sans DB sélectionnée)
    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $steps[] = "Connexion au serveur MySQL réussie.";

    // 2) Création de la base
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $steps[] = 'Base <code>' . DB_NAME . '</code> créée / vérifiée.';
    $pdo->exec('USE `' . DB_NAME . '`');

    // 3) Exécution du schéma (sans les INSERT — on va gérer les mots de passe correctement)
    $sqlFile = __DIR__ . '/includes/db_init.sql';
    if (!is_file($sqlFile)) throw new Exception("Fichier includes/db_init.sql introuvable.");
    $sql = file_get_contents($sqlFile);

    // On coupe avant la partie SEED pour la refaire proprement
    $seedMark = '-- SEED : données de démarrage';
    $schemaPart = $sql;
    if (($pos = strpos($sql, $seedMark)) !== false) {
        $schemaPart = substr($sql, 0, $pos);
    }

    // Exécuter le schéma sans CREATE DATABASE / USE (déjà faits)
    $schemaPart = preg_replace('/CREATE DATABASE.*?;/s', '', $schemaPart);
    $schemaPart = preg_replace('/USE\s+`?\w+`?\s*;/s', '', $schemaPart);
    $pdo->exec($schemaPart);
    $steps[] = "Schéma de tables créé.";

    // 3bis) Migration éventuelle : ancien schéma avec role='admin'/'parent'
    $col = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
    if ($col && strpos($col['Type'], "'admin'") !== false) {
        // Élargir l'ENUM pour permettre les 2 anciens et les 2 nouveaux
        $pdo->exec("ALTER TABLE users MODIFY role ENUM('admin','enseignant','etudiant','parent','directeur','surveillant') NOT NULL DEFAULT 'etudiant'");
        $pdo->exec("UPDATE users SET role='directeur' WHERE role='admin'");
        $pdo->exec("UPDATE users SET role='surveillant' WHERE role='parent'");
        $pdo->exec("ALTER TABLE users MODIFY role ENUM('directeur','enseignant','etudiant','surveillant') NOT NULL DEFAULT 'etudiant'");

        $pdo->exec("ALTER TABLE babillard_posts MODIFY cible_role ENUM('admin','enseignant','etudiant','parent','directeur','surveillant') DEFAULT NULL");
        $pdo->exec("UPDATE babillard_posts SET cible_role='directeur' WHERE cible_role='admin'");
        $pdo->exec("UPDATE babillard_posts SET cible_role='surveillant' WHERE cible_role='parent'");
        $pdo->exec("ALTER TABLE babillard_posts MODIFY cible_role ENUM('directeur','enseignant','etudiant','surveillant') DEFAULT NULL");

        // Renommer l'ancien email 'admin@ecampus.local' -> 'directeur@ecampus.local' s'il existe
        $pdo->exec("UPDATE users SET email='directeur@ecampus.local', nom='Directeur' WHERE email='admin@ecampus.local'");
        $steps[] = "Migration effectuée : admin → directeur, parent → surveillant.";
    }

    // 4) Seed : n'insérer que si la table users est vide
    $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count === 0) {
        $hash = password_hash('admin123', PASSWORD_BCRYPT);
        $ins = $pdo->prepare('INSERT INTO users (nom, prenom, email, password, role) VALUES (?,?,?,?,?)');
        $users = [
            ['Directeur','Système','directeur@ecampus.local','directeur'],
            ['Kouassi','Jean','jean.kouassi@ecampus.local','enseignant'],
            ['Diallo','Awa','awa.diallo@ecampus.local','enseignant'],
            ['Traoré','Ibrahim','ibrahim.traore@ecampus.local','etudiant'],
            ['Bamba','Marie','marie.bamba@ecampus.local','etudiant'],
            ['Ouattara','Ali','ali.ouattara@ecampus.local','etudiant'],
            ['Koné','Fatou','fatou.kone@ecampus.local','surveillant'],
        ];
        foreach ($users as $u) $ins->execute([$u[0], $u[1], $u[2], $hash, $u[3]]);
        $steps[] = count($users) . " utilisateurs de démonstration créés (mot de passe : <code>admin123</code>).";

        // Années
        $pdo->exec("INSERT INTO annees_academiques (libelle, date_debut, date_fin, actif) VALUES
            ('2025-2026','2025-10-01','2026-07-31',1),
            ('2024-2025','2024-10-01','2025-07-31',0)");

        // Classes
        $pdo->exec("INSERT INTO classes (nom, niveau, annee_id, effectif_max) VALUES
            ('Licence 1 Informatique','L1',1,60),
            ('Licence 2 Informatique','L2',1,50),
            ('Licence 3 Informatique','L3',1,40)");

        // Matières
        $pdo->exec("INSERT INTO matieres (libelle, code, credits, description) VALUES
            ('Algorithmique et Programmation','INFO101',6,'Bases de l''algorithmique et introduction à la programmation C.'),
            ('Base de Données','INFO201',5,'Conception et manipulation de bases de données relationnelles.'),
            ('Programmation Web','INFO202',4,'HTML, CSS, JavaScript, PHP.'),
            ('Réseaux et Sécurité','INFO301',5,'Fondements des réseaux et sécurité informatique.'),
            ('Génie Logiciel','INFO302',4,'Cycle de vie logiciel, UML, gestion de projet.')");

        // Enseignements
        $pdo->exec("INSERT INTO enseignements (matiere_id, classe_id, enseignant_id, annee_id, volume_horaire) VALUES
            (1,1,2,1,40),(3,2,3,1,30),(2,2,2,1,35),(4,3,3,1,30),(5,3,2,1,25)");

        // Inscriptions
        $pdo->exec("INSERT INTO etudiants_classes (etudiant_id, classe_id, annee_id) VALUES (4,1,1),(5,2,1),(6,2,1)");

        // Emplois du temps
        $pdo->exec("INSERT INTO emplois_temps (enseignement_id, jour_semaine, heure_debut, heure_fin, salle) VALUES
            (1,'Lundi','08:00:00','10:00:00','A101'),
            (1,'Mercredi','10:00:00','12:00:00','A101'),
            (2,'Mardi','14:00:00','16:00:00','B202'),
            (3,'Jeudi','08:00:00','10:00:00','B202'),
            (4,'Vendredi','10:00:00','12:00:00','C303')");

        // Séances
        $pdo->exec("INSERT INTO seances (enseignement_id, date_seance, heure_debut, heure_fin, salle, statut, contenu) VALUES
            (1,'2026-07-06','08:00:00','10:00:00','A101','cloturee','Introduction aux structures de contrôle. Exercices d''application.'),
            (1,'2026-07-08','10:00:00','12:00:00','A101','ouverte','TP sur les tableaux en langage C.'),
            (2,'2026-07-07','14:00:00','16:00:00','B202','planifiee',NULL)");

        // Babillard
        $pdo->exec("INSERT INTO babillard_posts (titre, contenu, auteur_id, cible_type) VALUES
            ('Bienvenue sur e-Campus','La plateforme e-Campus est désormais opérationnelle. Vous pouvez consulter vos cours, ressources et absences depuis votre espace.',1,'tous'),
            ('Rentrée académique 2025-2026','La rentrée est officiellement lancée. Bonne année à toutes et à tous !',1,'tous')");

        $steps[] = "Données de démonstration insérées.";
    } else {
        $steps[] = "Table users déjà remplie ($count utilisateurs) — seed ignoré.";
    }

} catch (Throwable $e) {
    $errors[] = $e->getMessage();
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Installation e-Campus</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="install-page">
<div class="install-card">
    <h1>Installation e-Campus</h1>
    <?php if ($errors): ?>
        <div class="alert alert-error">
            <strong>Erreur :</strong>
            <ul><?php foreach ($errors as $er) echo '<li>' . htmlspecialchars($er) . '</li>'; ?></ul>
        </div>
    <?php else: ?>
        <div class="alert alert-success">Installation terminée avec succès.</div>
    <?php endif; ?>

    <h3>Étapes :</h3>
    <ul class="install-steps">
        <?php foreach ($steps as $s) echo '<li>' . $s . '</li>'; ?>
    </ul>

    <?php if (!$errors): ?>
    <div class="credentials">
        <h3>Comptes de démonstration</h3>
        <p>Mot de passe pour tous : <code>admin123</code></p>
        <table>
            <tr><th>Rôle</th><th>Email</th></tr>
            <tr><td>Directeur</td><td>directeur@ecampus.local</td></tr>
            <tr><td>Enseignant</td><td>jean.kouassi@ecampus.local</td></tr>
            <tr><td>Étudiant</td><td>ibrahim.traore@ecampus.local</td></tr>
            <tr><td>Surveillant</td><td>fatou.kone@ecampus.local</td></tr>
        </table>
        <p class="warning">⚠️ Supprimez ce fichier <code>install.php</code> après installation.</p>
        <a href="index.php" class="btn btn-primary">Aller à la connexion →</a>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
