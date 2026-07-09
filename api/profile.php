<?php
require_once __DIR__ . '/../includes/security.php';
require_login();

if (!csrf_check($_POST['csrf_token'] ?? null)) json_error('CSRF invalide', 403);

$action = $_POST['action'] ?? '';
$pdo = db();
$u = current_user();

try {
    switch ($action) {
        case 'update':
            $nom       = trim($_POST['nom'] ?? '');
            $prenom    = trim($_POST['prenom'] ?? '');
            $email     = trim($_POST['email'] ?? '');
            $telephone = trim($_POST['telephone'] ?? '');
            if ($nom==='' || $prenom==='' || $email==='') json_error('Nom, prénom et email requis');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_error('Email invalide');
            $q = $pdo->prepare('SELECT id FROM users WHERE email=? AND id<>?');
            $q->execute([$email, $u['id']]);
            if ($q->fetch()) json_error('Cet email est déjà utilisé');
            $pdo->prepare('UPDATE users SET nom=?, prenom=?, email=?, telephone=? WHERE id=?')
                ->execute([$nom, $prenom, $email, $telephone ?: null, $u['id']]);
            json_ok();

        case 'password':
            $current = $_POST['current'] ?? '';
            $nouveau = $_POST['nouveau'] ?? '';
            if (strlen($nouveau) < 6) json_error('Mot de passe trop court (min. 6)');
            $q = $pdo->prepare('SELECT password FROM users WHERE id=?');
            $q->execute([$u['id']]);
            $row = $q->fetch();
            if (!$row || !password_verify($current, $row['password'])) json_error('Mot de passe actuel incorrect', 400);
            $hash = password_hash($nouveau, PASSWORD_BCRYPT);
            $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([$hash, $u['id']]);
            json_ok();

        default:
            json_error("Action inconnue : $action");
    }
} catch (Throwable $e) {
    json_error($e->getMessage(), 500);
}
