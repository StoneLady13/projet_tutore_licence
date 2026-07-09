<?php
require_once __DIR__ . '/../includes/security.php';
require_login();

if (!csrf_check($_POST['csrf_token'] ?? null)) json_error('CSRF invalide', 403);

$action = $_POST['action'] ?? '';
$pdo = db();
$u = current_user();

try {
    switch ($action) {
        case 'create':
            if (!in_array($u['role'], ['directeur','enseignant'], true)) json_error('Non autorisé', 403);
            $titre    = trim($_POST['titre'] ?? '');
            $contenu  = trim($_POST['contenu'] ?? '');
            $cType    = $_POST['cible_type'] ?? 'tous';
            if (!in_array($cType, ['tous','classe','matiere','role'], true)) json_error('Cible invalide');
            if ($titre === '' || $contenu === '') json_error('Titre et contenu requis');

            $cId = null; $cRole = null;
            if ($cType === 'classe')  $cId = (int)($_POST['cible_id_classe'] ?? 0);
            if ($cType === 'matiere') $cId = (int)($_POST['cible_id_matiere'] ?? 0);
            if ($cType === 'role')    $cRole = $_POST['cible_role'] ?? null;

            // Upload optionnel
            $fichier = null;
            if (!empty($_FILES['fichier']['name']) && $_FILES['fichier']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION));
                $allowed = ['pdf','doc','docx','png','jpg','jpeg'];
                if (!in_array($ext, $allowed, true)) json_error('Type de fichier non autorisé');
                if ($_FILES['fichier']['size'] > 5*1024*1024) json_error('Fichier trop volumineux (max 5 Mo)');
                $safeName = bin2hex(random_bytes(8)) . '.' . $ext;
                $dest = __DIR__ . '/../uploads/babillard/' . $safeName;
                if (!move_uploaded_file($_FILES['fichier']['tmp_name'], $dest)) json_error('Impossible d\'enregistrer le fichier');
                $fichier = $safeName;
            }

            $pdo->prepare('INSERT INTO babillard_posts (titre, contenu, fichier, auteur_id, cible_type, cible_id, cible_role) VALUES (?,?,?,?,?,?,?)')
                ->execute([$titre, $contenu, $fichier, $u['id'], $cType, $cId, $cRole]);
            json_ok(['id' => $pdo->lastInsertId()]);

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            $s = $pdo->prepare('SELECT auteur_id, fichier FROM babillard_posts WHERE id=?');
            $s->execute([$id]);
            $post = $s->fetch();
            if (!$post) json_error('Introuvable', 404);
            if ($u['role'] !== 'directeur' && $post['auteur_id'] != $u['id']) json_error('Non autorisé', 403);
            if ($post['fichier']) {
                $p = __DIR__ . '/../uploads/babillard/' . $post['fichier'];
                if (is_file($p)) @unlink($p);
            }
            $pdo->prepare('DELETE FROM babillard_posts WHERE id=?')->execute([$id]);
            json_ok();

        default:
            json_error("Action inconnue : $action");
    }
} catch (Throwable $e) {
    json_error($e->getMessage(), 500);
}
