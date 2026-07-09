<?php
require_once __DIR__ . '/security.php';
require_login();
$u = current_user();
$pageActive = $pageActive ?? 'dashboard';
$pageTitle  = $pageTitle  ?? 'Tableau de bord';
$annee = annee_active();

$menu = [
    ['key'=>'dashboard', 'label'=>'Tableau de bord','icon'=>'📊','href'=>'accueil.php','roles'=>['directeur','enseignant','etudiant','surveillant']],
    ['key'=>'academie',  'label'=>'e-Academie',     'icon'=>'🎓','href'=>'accueil.php?page=academie','roles'=>['directeur','enseignant','etudiant','surveillant']],
    ['key'=>'textbook',  'label'=>'e-TextBook',     'icon'=>'📖','href'=>'accueil.php?page=textbook','roles'=>['directeur','enseignant','etudiant','surveillant']],
    ['key'=>'ressources','label'=>'Ressources',    'icon'=>'📚','href'=>'accueil.php?page=ressources','roles'=>['directeur','enseignant','etudiant','surveillant']],
    ['key'=>'presence',  'label'=>'e-Presence',     'icon'=>'✅','href'=>'accueil.php?page=presence','roles'=>['directeur','enseignant','etudiant','surveillant']],
    ['key'=>'babillard', 'label'=>'e-Babillard',    'icon'=>'📌','href'=>'accueil.php?page=babillard','roles'=>['directeur','enseignant','etudiant','surveillant']],
    ['key'=>'users',     'label'=>'Utilisateurs',   'icon'=>'👥','href'=>'accueil.php?page=users','roles'=>['directeur']],
];
?><!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> — e-Campus</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
</head>
<body class="app-shell">
<aside class="sidebar">
    <div class="brand">
        <span class="brand-mark-mini">e·C</span>
        <span class="brand-name">e-Campus</span>
    </div>
    <nav class="side-nav">
        <?php foreach ($menu as $m): if (!in_array($u['role'], $m['roles'], true)) continue; ?>
            <a href="<?= e($m['href']) ?>" class="side-item <?= $pageActive === $m['key'] ? 'active' : '' ?>">
                <span class="icon"><?= $m['icon'] ?></span>
                <span><?= e($m['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="side-footer">
        <div class="year-pill"><?= $annee ? e($annee['libelle']) : 'Aucune année' ?></div>
    </div>
</aside>
<div class="main">
    <header class="topbar">
        <div>
            <h1 class="page-title"><?= e($pageTitle) ?></h1>
            <p class="page-sub"><?= e(date('l d F Y')) ?></p>
        </div>
        <div class="topbar-right">
            <?= role_badge($u['role']) ?>
            <a href="accueil.php?page=profile" class="user-chip" title="Mon profil" style="text-decoration:none;color:inherit">
                <div class="avatar"><?= strtoupper(substr($u['prenom'],0,1) . substr($u['nom'],0,1)) ?></div>
                <div class="user-name">
                    <strong><?= e($u['prenom'] . ' ' . $u['nom']) ?></strong>
                    <small><?= e($u['email']) ?></small>
                </div>
            </a>
            <a href="logout.php" class="btn btn-ghost">Déconnexion</a>
        </div>
    </header>
    <main class="content">
