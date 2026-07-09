<?php
require_once __DIR__ . '/includes/security.php';
require_login();

$page = $_GET['page'] ?? 'dashboard';
$allowed = ['dashboard','academie','textbook','presence','babillard','users','ressources','profile'];
if (!in_array($page, $allowed, true)) $page = 'dashboard';

// Routing
if ($page === 'dashboard') {
    $pageActive = 'dashboard';
    $pageTitle = 'Tableau de bord';
    require __DIR__ . '/includes/header.php';
    require __DIR__ . '/pages/dashboard.php';
    require __DIR__ . '/includes/footer.php';
} else {
    $pageActive = $page;
    $titres = [
        'academie'   => 'e-Academie · Suivi pédagogique',
        'textbook'   => 'e-TextBook · Cahier de texte',
        'presence'   => 'e-Presence · Cahier d\'appel',
        'babillard'  => 'e-Babillard · Publications',
        'users'      => 'Gestion des utilisateurs',
        'ressources' => 'Ressources pédagogiques',
        'profile'    => 'Mon profil',
    ];
    $pageTitle = $titres[$page] ?? 'e-Campus';
    require __DIR__ . '/includes/header.php';
    require __DIR__ . '/pages/' . $page . '.php';
    require __DIR__ . '/includes/footer.php';
}
