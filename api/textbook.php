<?php
require_once __DIR__ . '/../includes/security.php';
require_role(['directeur','enseignant']);

if (!csrf_check($_POST['csrf_token'] ?? null)) json_error('CSRF invalide', 403);

$action = $_POST['action'] ?? '';
$pdo = db();
$P = fn($k, $d='') => trim($_POST[$k] ?? $d);
$I = fn($k, $d=0)  => (int)($_POST[$k] ?? $d);

try {
    switch ($action) {
        case 'seance_create':
            $pdo->prepare('INSERT INTO seances (enseignement_id, date_seance, heure_debut, heure_fin, salle) VALUES (?,?,?,?,?)')
                ->execute([$I('enseignement_id'), $P('date_seance'), $P('heure_debut'), $P('heure_fin'), $P('salle')]);
            json_ok();

        case 'seance_ouvrir':
            $pdo->prepare('UPDATE seances SET statut="ouverte", ouvert_le=NOW() WHERE id=? AND statut="planifiee"')
                ->execute([$I('id')]);
            json_ok();

        case 'seance_contenu':
            $pdo->prepare('UPDATE seances SET contenu=?, activites_prochaines=? WHERE id=?')
                ->execute([$P('contenu'), $P('activites_prochaines'), $I('id')]);
            json_ok();

        case 'seance_cloturer':
            $pdo->beginTransaction();
            $s = $pdo->prepare('SELECT * FROM seances WHERE id=?');
            $s->execute([$I('id')]);
            $seance = $s->fetch();
            if (!$seance) { $pdo->rollBack(); json_error('Séance introuvable', 404); }

            // Calculer heures effectuées
            $duree = (strtotime($seance['heure_fin']) - strtotime($seance['heure_debut'])) / 3600;
            $pdo->prepare('UPDATE seances SET statut="cloturee", cloture_le=NOW() WHERE id=?')->execute([$I('id')]);
            $pdo->prepare('UPDATE enseignements SET heures_effectuees = heures_effectuees + ? WHERE id=?')
                ->execute([$duree, (int)$seance['enseignement_id']]);
            $pdo->commit();
            json_ok();

        case 'seance_delete':
            $pdo->prepare('DELETE FROM seances WHERE id=?')->execute([$I('id')]);
            json_ok();

        default:
            json_error("Action inconnue : $action");
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_error($e->getMessage(), 500);
}
