<?php
require_once __DIR__ . '/../includes/security.php';
require_login();
$u = current_user();
$pdo = db();

// Enseignements accessibles selon le rôle
if ($u['role'] === 'enseignant') {
    $stmt = $pdo->prepare("SELECT e.id, m.libelle AS matiere, m.code AS matcode, c.nom AS classe
        FROM enseignements e JOIN matieres m ON m.id=e.matiere_id JOIN classes c ON c.id=e.classe_id
        WHERE e.enseignant_id=? ORDER BY c.nom, m.code");
    $stmt->execute([$u['id']]);
} elseif ($u['role'] === 'etudiant') {
    $stmt = $pdo->prepare("SELECT DISTINCT e.id, m.libelle AS matiere, m.code AS matcode, c.nom AS classe
        FROM enseignements e
        JOIN matieres m ON m.id=e.matiere_id
        JOIN classes c ON c.id=e.classe_id
        JOIN etudiants_classes ec ON ec.classe_id=e.classe_id AND ec.annee_id=e.annee_id
        WHERE ec.etudiant_id=? ORDER BY c.nom, m.code");
    $stmt->execute([$u['id']]);
} else {
    $stmt = $pdo->query("SELECT e.id, m.libelle AS matiere, m.code AS matcode, c.nom AS classe
        FROM enseignements e JOIN matieres m ON m.id=e.matiere_id JOIN classes c ON c.id=e.classe_id
        ORDER BY c.nom, m.code");
}
$enseignements = $stmt->fetchAll();

$filterEns = (int)($_GET['ens'] ?? 0);

// Restreindre les séances aux enseignements accessibles
$accessIds = array_column($enseignements, 'id');
$in = $accessIds ? implode(',', array_map('intval', $accessIds)) : '0';
$whereEns = $filterEns ? "AND s.enseignement_id = $filterEns" : '';

$seances = $pdo->query("
    SELECT s.*, m.libelle AS matiere, m.code AS matcode, c.nom AS classe, CONCAT(p.prenom,' ',p.nom) AS enseignant
    FROM seances s
    JOIN enseignements e ON e.id=s.enseignement_id
    JOIN matieres m ON m.id=e.matiere_id
    JOIN classes c ON c.id=e.classe_id
    JOIN users p ON p.id=e.enseignant_id
    WHERE s.enseignement_id IN ($in) $whereEns
    ORDER BY s.date_seance DESC, s.heure_debut DESC
")->fetchAll();

$canEdit = in_array($u['role'], ['directeur','enseignant'], true);
?>

<div class="module-header">
    <div class="intro">
        <h3>📖 e-TextBook</h3>
        <p>Cahier de texte en ligne : planifier, ouvrir, remplir et clôturer les séances.</p>
    </div>
    <?php if ($canEdit): ?>
    <button class="btn btn-primary" onclick="openModal('modal-seance')">+ Programmer une séance</button>
    <?php endif; ?>
</div>

<div class="filter-bar">
    <form method="get" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        <input type="hidden" name="page" value="textbook">
        <select name="ens" onchange="this.form.submit()">
            <option value="0">— Tous les enseignements —</option>
            <?php foreach ($enseignements as $e): ?>
                <option value="<?= (int)$e['id'] ?>" <?= $filterEns==$e['id']?'selected':'' ?>>
                    <?= e($e['matcode'].' — '.$e['classe']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<table class="data-table">
    <thead><tr><th>Date</th><th>Horaire</th><th>Matière</th><th>Classe</th><th>Statut</th><th>Contenu</th><?php if ($canEdit): ?><th></th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($seances as $s): ?>
        <tr>
            <td><strong><?= date('d/m/Y', strtotime($s['date_seance'])) ?></strong></td>
            <td><?= substr($s['heure_debut'],0,5) ?>–<?= substr($s['heure_fin'],0,5) ?></td>
            <td><code><?= e($s['matcode']) ?></code> <?= e($s['matiere']) ?></td>
            <td><?= e($s['classe']) ?></td>
            <td><span class="pill pill-<?= e($s['statut']) ?>"><?= e($s['statut']) ?></span></td>
            <td style="max-width:280px"><small><?= e(mb_substr($s['contenu']??'—',0,80)) ?></small></td>
            <?php if ($canEdit): ?>
            <td class="actions">
                <?php if ($s['statut'] === 'planifiee'): ?>
                    <button class="icon-btn" title="Ouvrir la séance" onclick="ouvrirSeance(<?= (int)$s['id'] ?>)">▶</button>
                <?php elseif ($s['statut'] === 'ouverte'): ?>
                    <button class="icon-btn" title="Remplir le cahier" onclick="remplir(<?= (int)$s['id'] ?>, '<?= e(addslashes($s['contenu'] ?? '')) ?>', '<?= e(addslashes($s['activites_prochaines'] ?? '')) ?>')">📝</button>
                    <button class="icon-btn danger" title="Clôturer" onclick="cloturer(<?= (int)$s['id'] ?>)">✓</button>
                <?php endif; ?>
                <button class="icon-btn danger" data-delete="textbook|seance_delete|<?= (int)$s['id'] ?>">🗑</button>
            </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    <?php if (!$seances): ?><tr><td colspan="7"><div class="empty-state">Aucune séance pour l'instant.</div></td></tr><?php endif; ?>
    </tbody>
</table>

<?php if ($canEdit): ?>
<div class="modal-overlay" id="modal-seance">
    <div class="modal">
        <h3 class="modal-title">Programmer une séance</h3>
        <form onsubmit="event.preventDefault(); createSeance(this)">
            <label><span>Enseignement</span><select name="enseignement_id" required>
                <?php foreach ($enseignements as $en) echo '<option value="'.(int)$en['id'].'">'.e($en['matcode'].' — '.$en['classe']).'</option>'; ?>
            </select></label>
            <div class="row-3">
                <label><span>Date</span><input type="date" name="date_seance" required></label>
                <label><span>Début</span><input type="time" name="heure_debut" required></label>
                <label><span>Fin</span><input type="time" name="heure_fin" required></label>
            </div>
            <label><span>Salle</span><input name="salle" placeholder="A101"></label>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('modal-seance')">Annuler</button>
                <button class="btn btn-primary">Programmer</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modal-remplir">
    <div class="modal">
        <h3 class="modal-title">Cahier de texte</h3>
        <p class="modal-sub">Notez ce qui a été fait et les activités pour la prochaine séance.</p>
        <form onsubmit="event.preventDefault(); enregistrerContenu(this)">
            <input type="hidden" name="id">
            <label><span>Contenu de la séance</span><textarea name="contenu" rows="4" required></textarea></label>
            <label><span>Activités pour la prochaine séance</span><textarea name="activites_prochaines" rows="3"></textarea></label>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('modal-remplir')">Annuler</button>
                <button class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
async function createSeance(f) {
    const d = Object.fromEntries(new FormData(f));
    try { await api('textbook','seance_create',d); toast('Séance programmée','success'); setTimeout(()=>location.reload(),500); }
    catch(e){ toast(e.message,'error'); }
}
async function ouvrirSeance(id) {
    try { await api('textbook','seance_ouvrir',{id}); toast('Séance ouverte','success'); setTimeout(()=>location.reload(),400); }
    catch(e){ toast(e.message,'error'); }
}
function remplir(id, contenu, act) {
    const f = document.querySelector('#modal-remplir form');
    f.id.value = id;
    f.contenu.value = contenu || '';
    f.activites_prochaines.value = act || '';
    openModal('modal-remplir');
}
async function enregistrerContenu(f) {
    const d = Object.fromEntries(new FormData(f));
    try { await api('textbook','seance_contenu',d); toast('Contenu enregistré','success'); setTimeout(()=>location.reload(),500); }
    catch(e){ toast(e.message,'error'); }
}
async function cloturer(id) {
    if (!confirm('Clôturer cette séance ?')) return;
    try { await api('textbook','seance_cloturer',{id}); toast('Séance clôturée','success'); setTimeout(()=>location.reload(),400); }
    catch(e){ toast(e.message,'error'); }
}
</script>
<?php endif; ?>
