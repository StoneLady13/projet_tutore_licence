<?php
require_once __DIR__ . '/../includes/security.php';
require_login();
$u = current_user();
$pdo = db();

// Filtrer les publications selon le rôle et le contexte de l'utilisateur
if (in_array($u['role'], ['directeur','surveillant'], true)) {
    $stmt = $pdo->query("
        SELECT b.*, CONCAT(us.prenom,' ',us.nom) AS auteur,
               c.nom AS cible_classe_nom, m.libelle AS cible_matiere_nom
        FROM babillard_posts b
        JOIN users us ON us.id=b.auteur_id
        LEFT JOIN classes c ON b.cible_type='classe' AND c.id=b.cible_id
        LEFT JOIN matieres m ON b.cible_type='matiere' AND m.id=b.cible_id
        ORDER BY b.date_publication DESC");
    $posts = $stmt->fetchAll();
} else {
    $sql = "SELECT b.*, CONCAT(us.prenom,' ',us.nom) AS auteur,
                   cc.nom AS cible_classe_nom, mm.libelle AS cible_matiere_nom
            FROM babillard_posts b
            JOIN users us ON us.id=b.auteur_id
            LEFT JOIN classes cc ON b.cible_type='classe' AND cc.id=b.cible_id
            LEFT JOIN matieres mm ON b.cible_type='matiere' AND mm.id=b.cible_id
            WHERE b.cible_type='tous'
               OR (b.cible_type='role' AND b.cible_role=?) ";
    $params = [$u['role']];
    if ($u['role'] === 'etudiant') {
        $sql .= " OR (b.cible_type='classe' AND b.cible_id IN
                    (SELECT classe_id FROM etudiants_classes WHERE etudiant_id=?))
                  OR (b.cible_type='matiere' AND b.cible_id IN
                    (SELECT e.matiere_id FROM enseignements e
                     JOIN etudiants_classes ec ON ec.classe_id=e.classe_id AND ec.annee_id=e.annee_id
                     WHERE ec.etudiant_id=?)) ";
        $params[] = $u['id'];
        $params[] = $u['id'];
    } elseif ($u['role'] === 'enseignant') {
        $sql .= " OR (b.cible_type='classe' AND b.cible_id IN
                    (SELECT classe_id FROM enseignements WHERE enseignant_id=?))
                  OR (b.cible_type='matiere' AND b.cible_id IN
                    (SELECT matiere_id FROM enseignements WHERE enseignant_id=?)) ";
        $params[] = $u['id'];
        $params[] = $u['id'];
    }
    // Auteur voit toujours ses propres posts
    $sql .= " OR b.auteur_id=? ORDER BY b.date_publication DESC";
    $params[] = $u['id'];
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $posts = $stmt->fetchAll();
}

$classes = $pdo->query('SELECT id, nom FROM classes ORDER BY nom')->fetchAll();
$matieres = $pdo->query('SELECT id, libelle, code FROM matieres ORDER BY code')->fetchAll();

$canPost = in_array($u['role'], ['directeur','enseignant'], true);
?>

<div class="module-header">
    <div class="intro">
        <h3>📌 e-Babillard</h3>
        <p>Publications ciblées par classe, matière, profil ou pour l'ensemble du campus.</p>
    </div>
    <?php if ($canPost): ?>
    <button class="btn btn-primary" onclick="openModal('modal-post')">+ Nouvelle publication</button>
    <?php endif; ?>
</div>

<?php if (!$posts): ?>
    <div class="empty-state">Aucune publication pour l'instant.</div>
<?php else: ?>
<div class="post-grid">
    <?php foreach ($posts as $p):
        switch ($p['cible_type']) {
            case 'classe':  $target = 'Classe : ' . $p['cible_classe_nom']; break;
            case 'matiere': $target = 'Matière : ' . $p['cible_matiere_nom']; break;
            case 'role':    $target = 'Profil : ' . role_label($p['cible_role']); break;
            default:        $target = 'Tout le campus';
        }
        $canDelete = $u['role']==='directeur' || $u['id']==$p['auteur_id'];
    ?>
    <article class="post-card cible-<?= e($p['cible_type']) ?>">
        <span class="p-target"><?= e($target) ?></span>
        <h4><?= e($p['titre']) ?></h4>
        <div class="content-body"><?= nl2br(e($p['contenu'])) ?></div>
        <?php if ($p['fichier']): ?>
            <a href="uploads/babillard/<?= e($p['fichier']) ?>" target="_blank" class="link-arrow">📎 Pièce jointe</a>
        <?php endif; ?>
        <div class="meta">
            Publié par <?= e($p['auteur']) ?> · <?= date('d/m/Y H:i', strtotime($p['date_publication'])) ?>
            <?php if ($canDelete): ?>
                <button class="icon-btn danger" style="float:right" data-delete="babillard|delete|<?= (int)$p['id'] ?>">🗑</button>
            <?php endif; ?>
        </div>
    </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($canPost): ?>
<div class="modal-overlay" id="modal-post">
    <div class="modal">
        <h3 class="modal-title">Nouvelle publication</h3>
        <form id="postForm" onsubmit="event.preventDefault(); publier(this)" enctype="multipart/form-data">
            <label><span>Titre</span><input name="titre" required></label>
            <label><span>Contenu</span><textarea name="contenu" rows="4" required></textarea></label>
            <label><span>Cible</span>
                <select name="cible_type" onchange="onCibleChange(this.value)">
                    <option value="tous">Tout le campus</option>
                    <option value="classe">Une classe</option>
                    <option value="matiere">Une matière</option>
                    <option value="role">Un profil</option>
                </select>
            </label>
            <div id="cible-classe" style="display:none">
                <label><span>Classe</span><select name="cible_id_classe">
                    <?php foreach ($classes as $c) echo '<option value="'.(int)$c['id'].'">'.e($c['nom']).'</option>'; ?>
                </select></label>
            </div>
            <div id="cible-matiere" style="display:none">
                <label><span>Matière</span><select name="cible_id_matiere">
                    <?php foreach ($matieres as $m) echo '<option value="'.(int)$m['id'].'">'.e($m['code'].' — '.$m['libelle']).'</option>'; ?>
                </select></label>
            </div>
            <div id="cible-role" style="display:none">
                <label><span>Profil</span><select name="cible_role">
                    <option value="etudiant">Étudiants</option>
                    <option value="enseignant">Enseignants</option>
                    <option value="surveillant">Surveillants</option>
                </select></label>
            </div>
            <label><span>Fichier joint (optionnel)</span><input type="file" name="fichier" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg"></label>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('modal-post')">Annuler</button>
                <button class="btn btn-primary">Publier</button>
            </div>
        </form>
    </div>
</div>

<script>
function onCibleChange(v) {
    ['classe','matiere','role'].forEach(t => document.getElementById('cible-'+t).style.display = 'none');
    if (v !== 'tous') document.getElementById('cible-'+v).style.display = '';
}
async function publier(f) {
    const fd = new FormData(f);
    fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);
    fd.append('action','create');
    try {
        const res = await fetch('api/babillard.php', { method:'POST', body: fd });
        const d = await res.json();
        if (!d.success) throw new Error(d.error || 'Erreur');
        toast('Publication envoyée','success');
        setTimeout(()=>location.reload(),500);
    } catch(e){ toast(e.message,'error'); }
}
</script>
<?php endif; ?>
