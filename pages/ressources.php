<?php
require_once __DIR__ . '/../includes/security.php';
require_login();
$u = current_user();
$pdo = db();

// Enseignements accessibles selon le rôle
if ($u['role'] === 'enseignant') {
    $stmt = $pdo->prepare("SELECT e.id, m.libelle AS matiere, m.code AS matcode, c.nom AS classe
        FROM enseignements e
        JOIN matieres m ON m.id=e.matiere_id
        JOIN classes c ON c.id=e.classe_id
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
        FROM enseignements e
        JOIN matieres m ON m.id=e.matiere_id
        JOIN classes c ON c.id=e.classe_id
        ORDER BY c.nom, m.code");
}
$enseignements = $stmt->fetchAll();

$filterEns = (int)($_GET['ens'] ?? 0);
$whereEns = $filterEns ? 'AND r.enseignement_id = ' . $filterEns : '';

// Restreindre les ressources à celles accessibles à l'utilisateur
$accessIds = array_column($enseignements, 'id');
$in = $accessIds ? implode(',', array_map('intval', $accessIds)) : '0';

$ressources = $pdo->query("
    SELECT r.*, m.libelle AS matiere, m.code AS matcode, c.nom AS classe,
           CONCAT(p.prenom,' ',p.nom) AS enseignant
    FROM ressources r
    JOIN enseignements e ON e.id=r.enseignement_id
    JOIN matieres m ON m.id=e.matiere_id
    JOIN classes c ON c.id=e.classe_id
    JOIN users p ON p.id=e.enseignant_id
    WHERE r.enseignement_id IN ($in) $whereEns
    ORDER BY r.date_upload DESC
")->fetchAll();

$canUpload = in_array($u['role'], ['directeur','enseignant'], true);
?>

<div class="module-header">
    <div class="intro">
        <h3>📚 Ressources pédagogiques</h3>
        <p>Supports de cours, sujets de TD/TP et liens complémentaires par enseignement.</p>
    </div>
    <?php if ($canUpload && $enseignements): ?>
    <button class="btn btn-primary" onclick="openModal('modal-ressource')">+ Ajouter une ressource</button>
    <?php endif; ?>
</div>

<?php if (!$enseignements): ?>
    <div class="empty-state">Aucun enseignement associé à votre compte. Contactez l'administration.</div>
<?php else: ?>

<div class="filter-bar">
    <form method="get" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        <input type="hidden" name="page" value="ressources">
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

<?php if (!$ressources): ?>
    <div class="empty-state">Aucune ressource publiée pour le moment.</div>
<?php else: ?>
<div class="post-grid">
    <?php foreach ($ressources as $r):
        $canDelete = $u['role']==='directeur' || ($u['role']==='enseignant' && $u['prenom'].' '.$u['nom']===$r['enseignant']);
    ?>
    <article class="post-card cible-matiere">
        <span class="p-target"><?= e($r['matcode'].' — '.$r['classe']) ?></span>
        <h4><?= e($r['titre']) ?></h4>
        <?php if ($r['description']): ?>
            <div class="content-body"><?= nl2br(e($r['description'])) ?></div>
        <?php endif; ?>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px">
            <?php if ($r['fichier']): ?>
                <a href="uploads/ressources/<?= e($r['fichier']) ?>" target="_blank" class="btn btn-orange btn-sm">📎 Télécharger</a>
            <?php endif; ?>
            <?php if ($r['lien']): ?>
                <a href="<?= e($r['lien']) ?>" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">🔗 Lien externe</a>
            <?php endif; ?>
        </div>
        <div class="meta">
            <?= e($r['enseignant']) ?> · <?= date('d/m/Y', strtotime($r['date_upload'])) ?>
            <?php if ($canDelete): ?>
                <button class="icon-btn danger" style="float:right" data-delete="ressources|delete|<?= (int)$r['id'] ?>">🗑</button>
            <?php endif; ?>
        </div>
    </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($canUpload): ?>
<div class="modal-overlay" id="modal-ressource">
    <div class="modal">
        <h3 class="modal-title">Nouvelle ressource</h3>
        <p class="modal-sub">Attachez un document, un lien ou les deux à un enseignement.</p>
        <form id="ressourceForm" onsubmit="event.preventDefault(); ajouterRessource(this)" enctype="multipart/form-data">
            <label><span>Enseignement</span><select name="enseignement_id" required>
                <?php foreach ($enseignements as $en) echo '<option value="'.(int)$en['id'].'">'.e($en['matcode'].' — '.$en['classe']).'</option>'; ?>
            </select></label>
            <label><span>Titre</span><input name="titre" required placeholder="Sujet TD 3 — Boucles"></label>
            <label><span>Description (optionnel)</span><textarea name="description" rows="3"></textarea></label>
            <label><span>Fichier joint (PDF, DOC, PPT, image — max 10 Mo)</span>
                <input type="file" name="fichier" accept=".pdf,.doc,.docx,.ppt,.pptx,.png,.jpg,.jpeg,.zip"></label>
            <label><span>Lien externe (optionnel)</span><input type="url" name="lien" placeholder="https://…"></label>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('modal-ressource')">Annuler</button>
                <button class="btn btn-primary">Publier</button>
            </div>
        </form>
    </div>
</div>

<script>
async function ajouterRessource(f) {
    const fd = new FormData(f);
    fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);
    fd.append('action','create');
    try {
        const res = await fetch('api/ressources.php', { method:'POST', body: fd });
        const d = await res.json();
        if (!d.success) throw new Error(d.error || 'Erreur');
        toast('Ressource ajoutée','success');
        setTimeout(()=>location.reload(),500);
    } catch(e){ toast(e.message,'error'); }
}
</script>
<?php endif; ?>

<?php endif; ?>
