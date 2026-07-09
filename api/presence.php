<?php
require_once __DIR__ . '/../includes/security.php';
require_role(['directeur','enseignant','surveillant']);

if (!csrf_check($_POST['csrf_token'] ?? null)) json_error('CSRF invalide', 403);

$action = $_POST['action'] ?? '';
$pdo = db();

try {
    switch ($action) {
        case 'set':
            $seanceId  = (int)($_POST['seance_id'] ?? 0);
            $etudId    = (int)($_POST['etudiant_id'] ?? 0);
            $etat      = $_POST['etat'] ?? '';
            $motif     = trim((string)($_POST['motif'] ?? '')) ?: null;
            $present = 0; $justifie = 0;
            if ($etat === 'present') { $present = 1; $motif = null; }
            elseif ($etat === 'justif') { $justifie = 1; }
            elseif ($etat === 'absent') { $motif = null; }
            else { json_error('État invalide'); }

            $q = $pdo->prepare('SELECT id FROM presences WHERE seance_id=? AND etudiant_id=?');
            $q->execute([$seanceId, $etudId]);
            if ($q->fetch()) {
                $pdo->prepare('UPDATE presences SET present=?, justifie=?, motif=? WHERE seance_id=? AND etudiant_id=?')
                    ->execute([$present, $justifie, $motif, $seanceId, $etudId]);
            } else {
                $pdo->prepare('INSERT INTO presences (seance_id, etudiant_id, present, justifie, motif) VALUES (?,?,?,?,?)')
                    ->execute([$seanceId, $etudId, $present, $justifie, $motif]);
            }
            json_ok();

        default:
            json_error("Action inconnue : $action");
    }
} catch (Throwable $e) {
    json_error($e->getMessage(), 500);
}
