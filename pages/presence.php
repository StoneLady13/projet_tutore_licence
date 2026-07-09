<?php
require_once __DIR__ . '/../includes/security.php';
require_login();
$u = current_user();
$pdo = db();

// Séance sélectionnée pour l'appel
$seanceId = (int)($_GET['seance'] ?? 0);
$seance = null;
$etudiants = [];
$presences = [];

if ($seanceId) {
    $st = $pdo->prepare("
        SELECT s.*, m.libelle AS matiere, m.code AS matcode, c.nom AS classe, c.id AS classe_id,
               CONCAT(p.prenom,' ',p.nom) AS enseignant
        FROM seances s
        JOIN enseignements e ON e.id=s.enseignement_id
        JOIN matieres m ON m.id=e.matiere_id
        JOIN classes c ON c.id=e.classe_id
        JOIN users p ON p.id=e.enseignant_id
        WHERE s.id=?");
    $st->execute([$seanceId]);
    $seance = $st->fetch();

    if ($seance) {
        $st = $pdo->prepare("SELECT u.id, u.prenom, u.nom, u.email FROM etudiants_classes ec
            JOIN users u ON u.id = ec.etudiant_id
            WHERE ec.classe_id = ? ORDER BY u.nom, u.prenom");
        $st->execute([$seance['classe_id']]);
        $etudiants = $st->fetchAll();

        $st = $pdo->prepare('SELECT * FROM presences WHERE seance_id=?');
        $st->execute([$seanceId]);
        foreach ($st->fetchAll() as $p) $presences[$p['etudiant_id']] = $p;
    }
}

// Dashboard absences (directeur / surveillant)
$dashRows = $pdo->query("
    SELECT c.nom AS classe, COUNT(DISTINCT s.id) AS nb_seances,
           SUM(CASE WHEN pr.present=0 AND pr.justifie=0 THEN 1 ELSE 0 END) AS abs_injust,
           SUM(CASE WHEN pr.present=0 AND pr.justifie=1 THEN 1 ELSE 0 END) AS abs_just,
           SUM(CASE WHEN pr.present=1 THEN 1 ELSE 0 END) AS presents
    FROM classes c
    LEFT JOIN enseignements e ON e.classe_id=c.id
    LEFT JOIN seances s ON s.enseignement_id=e.id
    LEFT JOIN presences pr ON pr.seance_id=s.id
    GROUP BY c.id, c.nom
    ORDER BY c.nom
")->fetchAll();

// Séances ouvertes filtrées par rôle
if ($u['role'] === 'enseignant') {
    $so = $pdo->prepare("SELECT s.id, s.date_seance, s.heure_debut, s.statut, m.libelle AS matiere, c.nom AS classe
        FROM seances s JOIN enseignements e ON e.id=s.enseignement_id
        JOIN matieres m ON m.id=e.matiere_id JOIN classes c ON c.id=e.classe_id
        WHERE s.statut IN ('ouverte','planifiee') AND e.enseignant_id=?
        ORDER BY s.date_seance DESC, s.heure_debut DESC LIMIT 20");
    $so->execute([$u['id']]);
    $seancesOuvertes = $so->fetchAll();
} else {
    $seancesOuvertes = $pdo->query("SELECT s.id, s.date_seance, s.heure_debut, s.statut, m.libelle AS matiere, c.nom AS classe
        FROM seances s JOIN enseignements e ON e.id=s.enseignement_id
        JOIN matieres m ON m.id=e.matiere_id JOIN classes c ON c.id=e.classe_id
        WHERE s.statut IN ('ouverte','planifiee')
        ORDER BY s.date_seance DESC, s.heure_debut DESC LIMIT 20")->fetchAll();
}

// Mes absences (étudiant)
$mesAbsences = [];
if ($u['role'] === 'etudiant') {
    $st = $pdo->prepare("SELECT p.*, s.date_seance, s.heure_debut, s.heure_fin,
        m.libelle AS matiere, m.code AS matcode, c.nom AS classe
        FROM presences p
        JOIN seances s ON s.id=p.seance_id
        JOIN enseignements e ON e.id=s.enseignement_id
        JOIN matieres m ON m.id=e.matiere_id
        JOIN classes c ON c.id=e.classe_id
        WHERE p.etudiant_id=?
        ORDER BY s.date_seance DESC, s.heure_debut DESC LIMIT 40");
    $st->execute([$u['id']]);
    $mesAbsences = $st->fetchAll();
}

$canEdit = in_array($u['role'], ['directeur','enseignant','surveillant'], true);
?>

<div class="module-header">
    <div class="intro">
        <h3>✅ e-Presence</h3>
        <p>Cahier d'appel mobile : présences, absences justifiées et tableaux de bord.</p>
    </div>
</div>

<?php if (!$seance): ?>
<?php if ($u['role'] === 'etudiant'): ?>
    <div class="panel">
        <h3 style="margin-bottom:14px">📋 Mon historique de présences</h3>
        <?php if (!$mesAbsences): ?>
            <div class="empty-state">Aucune séance enregistrée à votre nom pour le moment.</div>
        <?php else: ?>
            <table class="data-table">
                <thead><tr><th>Date</th><th>Horaire</th><th>Matière</th><th>Statut</th><th>Motif</th></tr></thead>
                <tbody>
                <?php foreach ($mesAbsences as $a):
                    $etat = $a['present'] ? 'présent' : ($a['justifie'] ? 'justifié' : 'absent');
                    $pill = $a['present'] ? 'cloturee' : ($a['justifie'] ? 'ouverte' : 'planifiee');
                    $color = $a['present'] ? '#0F7A3D' : ($a['justifie'] ? 'var(--orange-dark)' : 'var(--rouge)');
                ?>
                    <tr>
                        <td><strong><?= date('d/m/Y', strtotime($a['date_seance'])) ?></strong></td>
                        <td><?= substr($a['heure_debut'],0,5) ?>–<?= substr($a['heure_fin'],0,5) ?></td>
                        <td><code><?= e($a['matcode']) ?></code> <?= e($a['matiere']) ?></td>
                        <td><span class="pill pill-<?= $pill ?>" style="color:<?= $color ?>"><?= $etat ?></span></td>
                        <td><small><?= e($a['motif'] ?? '—') ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="tabs">
        <button class="tab active" data-tab-group="pres" data-tab="faire">Faire l'appel</button>
        <button class="tab" data-tab-group="pres" data-tab="dash">Tableau de bord</button>
    </div>

    <div class="tab-content active" data-tab-group="pres" data-tab="faire">
        <div class="panel">
            <h3>Choisir une séance</h3>
            <p style="color:var(--gris);margin-bottom:16px">Sélectionnez une séance ouverte ou planifiée pour lancer l'appel.</p>
            <?php if (!$seancesOuvertes): ?>
                <div class="empty-state">Aucune séance active. Ouvrez d'abord une séance dans <a href="accueil.php?page=textbook">e-TextBook</a>.</div>
            <?php else: ?>
                <table class="data-table">
                    <thead><tr><th>Date</th><th>Horaire</th><th>Matière</th><th>Classe</th><th>Statut</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($seancesOuvertes as $so): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($so['date_seance'])) ?></td>
                            <td><?= substr($so['heure_debut'],0,5) ?></td>
                            <td><?= e($so['matiere']) ?></td>
                            <td><?= e($so['classe']) ?></td>
                            <td><span class="pill pill-<?= e($so['statut']) ?>"><?= e($so['statut']) ?></span></td>
                            <td class="actions"><a href="accueil.php?page=presence&seance=<?= (int)$so['id'] ?>" class="btn btn-primary btn-sm">Lancer l'appel →</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <div class="tab-content" data-tab-group="pres" data-tab="dash">
        <div class="panel">
            <h3>Statistiques d'absences par classe</h3>
            <table class="data-table">
                <thead><tr><th>Classe</th><th>Séances</th><th>Présents</th><th>Absents justifiés</th><th>Absents injustifiés</th><th>Taux d'assiduité</th></tr></thead>
                <tbody>
                <?php foreach ($dashRows as $r):
                    $tot = ((int)$r['presents']) + ((int)$r['abs_injust']) + ((int)$r['abs_just']);
                    $taux = $tot > 0 ? round((int)$r['presents']/$tot*100) : 0;
                ?>
                    <tr>
                        <td><strong><?= e($r['classe']) ?></strong></td>
                        <td><?= (int)$r['nb_seances'] ?></td>
                        <td><?= (int)$r['presents'] ?></td>
                        <td><span style="color:var(--orange-dark)"><?= (int)$r['abs_just'] ?></span></td>
                        <td><span style="color:var(--rouge)"><?= (int)$r['abs_injust'] ?></span></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px">
                                <div style="flex:1;height:8px;background:var(--gris-clair);border-radius:999px;overflow:hidden">
                                    <div style="width:<?= $taux ?>%;height:100%;background:<?= $taux>=80?'#22C55E':($taux>=60?'var(--orange)':'var(--rouge)') ?>"></div>
                                </div>
                                <strong><?= $taux ?>%</strong>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; /* fin étudiant vs staff */ ?>

<?php else: ?>
    <div class="panel" style="margin-bottom:20px">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:20px;flex-wrap:wrap">
            <div>
                <h3><?= e($seance['matiere']) ?> — <?= e($seance['classe']) ?></h3>
                <p style="color:var(--gris);margin-top:6px">
                    <?= date('d/m/Y', strtotime($seance['date_seance'])) ?> · <?= substr($seance['heure_debut'],0,5) ?>–<?= substr($seance['heure_fin'],0,5) ?> · Salle <?= e($seance['salle']) ?><br>
                    Enseignant : <?= e($seance['enseignant']) ?> · <span class="pill pill-<?= e($seance['statut']) ?>"><?= e($seance['statut']) ?></span>
                </p>
            </div>
            <a href="accueil.php?page=presence" class="btn btn-ghost">← Retour</a>
        </div>
    </div>

    <?php if (!$etudiants): ?>
        <div class="empty-state">Aucun étudiant inscrit dans cette classe.</div>
    <?php else: ?>
        <ul class="roll-list">
        <?php foreach ($etudiants as $et):
            $p = $presences[$et['id']] ?? null;
            $state = !$p ? 'none' : ($p['present'] ? 'present' : ($p['justifie'] ? 'justif' : 'absent'));
        ?>
            <li data-etudiant="<?= (int)$et['id'] ?>">
                <div class="avatar" style="background:var(--grad-dark)"><?= strtoupper(substr($et['prenom'],0,1).substr($et['nom'],0,1)) ?></div>
                <div class="who">
                    <strong><?= e($et['nom'].' '.$et['prenom']) ?></strong>
                    <small><?= e($et['email']) ?></small>
                </div>
                <?php if ($canEdit): ?>
                <div class="pres-toggle">
                    <button class="<?= $state==='present'?'on-present':'' ?>" onclick="setPres(<?= (int)$et['id'] ?>,'present',this)">Présent</button>
                    <button class="<?= $state==='absent'?'on-absent':'' ?>" onclick="setPres(<?= (int)$et['id'] ?>,'absent',this)">Absent</button>
                    <button class="<?= $state==='justif'?'on-justif':'' ?>" onclick="setPres(<?= (int)$et['id'] ?>,'justif',this)">Justifié</button>
                </div>
                <?php else: ?>
                <span class="pill pill-<?= $state==='present'?'ouverte':($state==='absent'?'planifiee':'ouverte') ?>"><?= $state ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <script>
    const SEANCE_ID = <?= (int)$seanceId ?>;
    async function setPres(etudId, etat, btn) {
        let motif = null;
        if (etat === 'justif') {
            motif = prompt('Motif de la justification (optionnel) :');
            if (motif === null) return; // annulé
        }
        try {
            await api('presence','set',{ seance_id: SEANCE_ID, etudiant_id: etudId, etat, motif: motif || '' });
            const parent = btn.parentElement;
            parent.querySelectorAll('button').forEach(b => b.className = '');
            btn.className = etat === 'present' ? 'on-present' : etat === 'absent' ? 'on-absent' : 'on-justif';
        } catch(e) { toast(e.message,'error'); }
    }
    </script>
<?php endif; ?>
