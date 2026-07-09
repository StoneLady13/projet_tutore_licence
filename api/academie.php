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
        case 'annee_create':
            $stmt = $pdo->prepare('INSERT INTO annees_academiques (libelle, date_debut, date_fin, actif) VALUES (?,?,?,?)');
            $actif = isset($_POST['actif']) ? 1 : 0;
            if ($actif) $pdo->exec('UPDATE annees_academiques SET actif=0');
            $stmt->execute([$P('libelle'), $P('date_debut'), $P('date_fin'), $actif]);
            json_ok(['id' => $pdo->lastInsertId()]);

        case 'annee_activer':
            $pdo->exec('UPDATE annees_academiques SET actif=0');
            $pdo->prepare('UPDATE annees_academiques SET actif=1 WHERE id=?')->execute([$I('id')]);
            json_ok();

        case 'annee_delete':
            $pdo->prepare('DELETE FROM annees_academiques WHERE id=?')->execute([$I('id')]);
            json_ok();

        case 'classe_create':
            $pdo->prepare('INSERT INTO classes (nom, niveau, annee_id, effectif_max) VALUES (?,?,?,?)')
                ->execute([$P('nom'), $P('niveau'), $I('annee_id'), $I('effectif_max', 60)]);
            json_ok();

        case 'classe_delete':
            $pdo->prepare('DELETE FROM classes WHERE id=?')->execute([$I('id')]);
            json_ok();

        case 'matiere_create':
            $pdo->prepare('INSERT INTO matieres (libelle, code, credits, description) VALUES (?,?,?,?)')
                ->execute([$P('libelle'), $P('code'), $I('credits', 3), $P('description')]);
            json_ok();

        case 'matiere_delete':
            $pdo->prepare('DELETE FROM matieres WHERE id=?')->execute([$I('id')]);
            json_ok();

        case 'enseignement_create':
            $pdo->prepare('INSERT INTO enseignements (matiere_id, classe_id, enseignant_id, annee_id, volume_horaire) VALUES (?,?,?,?,?)')
                ->execute([$I('matiere_id'), $I('classe_id'), $I('enseignant_id'), $I('annee_id'), $I('volume_horaire', 30)]);
            json_ok();

        case 'enseignement_delete':
            $pdo->prepare('DELETE FROM enseignements WHERE id=?')->execute([$I('id')]);
            json_ok();

        case 'edt_create':
            $pdo->prepare('INSERT INTO emplois_temps (enseignement_id, jour_semaine, heure_debut, heure_fin, salle) VALUES (?,?,?,?,?)')
                ->execute([$I('enseignement_id'), $P('jour_semaine'), $P('heure_debut'), $P('heure_fin'), $P('salle')]);
            json_ok();

        case 'edt_delete':
            $pdo->prepare('DELETE FROM emplois_temps WHERE id=?')->execute([$I('id')]);
            json_ok();

        default:
            json_error("Action inconnue : $action");
    }
} catch (Throwable $e) {
    json_error($e->getMessage(), 500);
}
