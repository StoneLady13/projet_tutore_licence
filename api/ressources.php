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
            $ensId    = (int)($_POST['enseignement_id'] ?? 0);
            $titre    = trim($_POST['titre'] ?? '');
            $desc     = trim($_POST['description'] ?? '');
            $lien     = trim($_POST['lien'] ?? '');
            if ($titre === '' || !$ensId) json_error('Titre et enseignement requis');

            // Vérifier que l'enseignant ne peut publier que sur SES enseignements
            if ($u['role'] === 'enseignant') {
                $chk = $pdo->prepare('SELECT id FROM enseignements WHERE id=? AND enseignant_id=?');
                $chk->execute([$ensId, $u['id']]);
                if (!$chk->fetch()) json_error('Cet enseignement ne vous appartient pas', 403);
            }

            $fichier = null;
            if (!empty($_FILES['fichier']['name']) && $_FILES['fichier']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION));
                $allowed = ['pdf','doc','docx','ppt','pptx','png','jpg','jpeg','zip'];
                if (!in_array($ext, $allowed, true)) json_error('Type de fichier non autorisé');
                if ($_FILES['fichier']['size'] > 10*1024*1024) json_error('Fichier trop volumineux (max 10 Mo)');
                $safeName = bin2hex(random_bytes(8)) . '.' . $ext;
                $dest = __DIR__ . '/../uploads/ressources/' . $safeName;
                if (!is_dir(dirname($dest))) @mkdir(dirname($dest), 0755, true);
                if (!move_uploaded_file($_FILES['fichier']['tmp_name'], $dest)) json_error('Impossible d\'enregistrer le fichier');
                $fichier = $safeName;
            }

            if ($lien !== '' && !filter_var($lien, FILTER_VALIDATE_URL)) json_error('URL invalide');

            $pdo->prepare('INSERT INTO ressources (enseignement_id, titre, description, fichier, lien) VALUES (?,?,?,?,?)')
                ->execute([$ensId, $titre, $desc ?: null, $fichier, $lien ?: null]);
            json_ok(['id' => $pdo->lastInsertId()]);

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            $s = $pdo->prepare('SELECT r.fichier, e.enseignant_id FROM ressources r JOIN enseignements e ON e.id=r.enseignement_id WHERE r.id=?');
            $s->execute([$id]);
            $row = $s->fetch();
            if (!$row) json_error('Introuvable', 404);
            if ($u['role'] !== 'directeur' && $row['enseignant_id'] != $u['id']) json_error('Non autorisé', 403);
            if ($row['fichier']) {
                $p = __DIR__ . '/../uploads/ressources/' . $row['fichier'];
                if (is_file($p)) @unlink($p);
            }
            $pdo->prepare('DELETE FROM ressources WHERE id=?')->execute([$id]);
            json_ok();

        default:
            json_error("Action inconnue : $action");
    }
} catch (Throwable $e) {
    json_error($e->getMessage(), 500);
}
