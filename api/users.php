<?php
require_once __DIR__ . '/../includes/security.php';
require_role(['directeur']);

if (!csrf_check($_POST['csrf_token'] ?? null)) json_error('CSRF invalide', 403);

$action = $_POST['action'] ?? '';
$pdo = db();
$P = fn($k, $d='') => trim($_POST[$k] ?? $d);
$I = fn($k, $d=0)  => (int)($_POST[$k] ?? $d);

try {
    switch ($action) {
        case 'create':
            $email = $P('email');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_error('Email invalide');
            $role = $P('role');
            if (!in_array($role, ['directeur','enseignant','etudiant','surveillant'], true)) json_error('Rôle invalide');
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email=?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) json_error('Email déjà utilisé');
            $pass = $P('password');
            if (strlen($pass) < 6) json_error('Mot de passe trop court');
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $pdo->prepare('INSERT INTO users (nom, prenom, email, password, role, telephone) VALUES (?,?,?,?,?,?)')
                ->execute([$P('nom'), $P('prenom'), $email, $hash, $role, $P('telephone') ?: null]);
            json_ok(['id' => $pdo->lastInsertId()]);

        case 'update':
            $id = $I('id');
            if (!$id) json_error('ID manquant');
            $email = $P('email');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_error('Email invalide');
            $role = $P('role');
            if (!in_array($role, ['directeur','enseignant','etudiant','surveillant'], true)) json_error('Rôle invalide');
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email=? AND id<>?');
            $stmt->execute([$email, $id]);
            if ($stmt->fetch()) json_error('Email déjà utilisé');
            $pdo->prepare('UPDATE users SET nom=?, prenom=?, email=?, role=?, telephone=? WHERE id=?')
                ->execute([$P('nom'), $P('prenom'), $email, $role, $P('telephone') ?: null, $id]);
            json_ok();

        case 'reset_password':
            $id = $I('id');
            $pass = $P('password');
            if (!$id) json_error('ID manquant');
            if (strlen($pass) < 6) json_error('Mot de passe trop court');
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([$hash, $id]);
            json_ok();

        case 'toggle':
            $pdo->prepare('UPDATE users SET actif = 1 - actif WHERE id=?')->execute([$I('id')]);
            json_ok();

        case 'delete':
            $me = current_user();
            $target = $I('id');
            if ($target === (int)$me['id']) json_error('Vous ne pouvez pas supprimer votre propre compte', 400);
            $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$target]);
            json_ok();

        case 'inscrire':
            $etu = $I('etudiant_id');
            $cls = $I('classe_id');
            $an  = $I('annee_id');
            $q = $pdo->prepare('SELECT id FROM etudiants_classes WHERE etudiant_id=? AND annee_id=?');
            $q->execute([$etu, $an]);
            if ($existing = $q->fetch()) {
                $pdo->prepare('UPDATE etudiants_classes SET classe_id=? WHERE id=?')->execute([$cls, $existing['id']]);
            } else {
                $pdo->prepare('INSERT INTO etudiants_classes (etudiant_id, classe_id, annee_id) VALUES (?,?,?)')->execute([$etu, $cls, $an]);
            }
            json_ok();

        default:
            json_error("Action inconnue : $action");
    }
} catch (Throwable $e) {
    json_error($e->getMessage(), 500);
}
