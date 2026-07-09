<?php
require_once __DIR__ . '/../includes/security.php';
require_role(['directeur']);
$pdo = db();

$q     = trim($_GET['q'] ?? '');
$role  = $_GET['r'] ?? '';
$validRoles = ['directeur','enseignant','etudiant','surveillant'];

$sql = 'SELECT * FROM users WHERE 1=1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (nom LIKE ? OR prenom LIKE ? OR email LIKE ?)';
    $l = "%$q%";
    $params = [$l, $l, $l];
}
if (in_array($role, $validRoles, true)) {
    $sql .= ' AND role = ?';
    $params[] = $role;
}
$sql .= ' ORDER BY role, nom, prenom';
$st = $pdo->prepare($sql);
$st->execute($params);
$users = $st->fetchAll();

$classes = $pdo->query('SELECT c.*, a.libelle AS annee FROM classes c JOIN annees_academiques a ON a.id=c.annee_id ORDER BY a.libelle DESC, c.nom')->fetchAll();
$annees = $pdo->query('SELECT * FROM annees_academiques ORDER BY libelle DESC')->fetchAll();
?>

<div class="module-header">
    <div class="intro">
        <h3>👥 Gestion des utilisateurs</h3>
        <p>Directeurs, enseignants, étudiants et surveillants — <?= count($users) ?> résultat(s).</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('modal-user')">+ Nouvel utilisateur</button>
</div>

<div class="filter-bar">
    <form method="get" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;width:100%">
        <input type="hidden" name="page" value="users">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="🔍 Rechercher (nom, email…)" style="max-width:320px">
        <select name="r" onchange="this.form.submit()" style="max-width:200px">
            <option value="">— Tous les rôles —</option>
            <?php foreach ($validRoles as $r): ?>
                <option value="<?= e($r) ?>" <?= $role===$r?'selected':'' ?>><?= e(role_label($r)) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-ghost btn-sm">Filtrer</button>
        <?php if ($q || $role): ?><a href="accueil.php?page=users" class="btn btn-ghost btn-sm">Réinitialiser</a><?php endif; ?>
    </form>
</div>

<table class="data-table">
    <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Créé le</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $usr): ?>
        <tr>
            <td><strong><?= e($usr['nom'].' '.$usr['prenom']) ?></strong></td>
            <td><?= e($usr['email']) ?></td>
            <td><?= role_badge($usr['role']) ?></td>
            <td><?php if ($usr['actif']): ?><span class="pill pill-ouverte">Actif</span><?php else: ?><span class="pill pill-planifiee">Désactivé</span><?php endif; ?></td>
            <td><small><?= date('d/m/Y', strtotime($usr['created_at'])) ?></small></td>
            <td class="actions">
                <button class="icon-btn" title="Modifier"
                    onclick='editer(<?= json_encode([
                        "id"=>(int)$usr["id"], "nom"=>$usr["nom"], "prenom"=>$usr["prenom"],
                        "email"=>$usr["email"], "role"=>$usr["role"], "telephone"=>$usr["telephone"]
                    ], JSON_UNESCAPED_UNICODE|JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'>✏️</button>
                <button class="icon-btn" title="Réinitialiser mot de passe" onclick="resetMdp(<?= (int)$usr['id'] ?>, '<?= e(addslashes($usr['prenom'].' '.$usr['nom'])) ?>')">🔑</button>
                <?php if ($usr['role']==='etudiant'): ?>
                    <button class="icon-btn" title="Inscrire dans une classe" onclick="inscrire(<?= (int)$usr['id'] ?>, '<?= e(addslashes($usr['prenom'].' '.$usr['nom'])) ?>')">🏫</button>
                <?php endif; ?>
                <button class="icon-btn" title="Basculer actif/inactif" onclick="toggleActif(<?= (int)$usr['id'] ?>)">🔁</button>
                <button class="icon-btn danger" data-delete="users|delete|<?= (int)$usr['id'] ?>" title="Supprimer">🗑</button>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$users): ?><tr><td colspan="6"><div class="empty-state">Aucun utilisateur trouvé.</div></td></tr><?php endif; ?>
    </tbody>
</table>

<!-- Modale création -->
<div class="modal-overlay" id="modal-user">
    <div class="modal">
        <h3 class="modal-title">Nouvel utilisateur</h3>
        <form onsubmit="event.preventDefault(); createUser(this)">
            <div class="row-2">
                <label><span>Nom</span><input name="nom" required></label>
                <label><span>Prénom</span><input name="prenom" required></label>
            </div>
            <label><span>Email</span><input type="email" name="email" required></label>
            <label><span>Mot de passe</span><input type="password" name="password" required minlength="6"></label>
            <label><span>Rôle</span><select name="role" required>
                <option value="etudiant">Étudiant</option>
                <option value="enseignant">Enseignant</option>
                <option value="surveillant">Surveillant</option>
                <option value="directeur">Directeur</option>
            </select></label>
            <label><span>Téléphone</span><input name="telephone"></label>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('modal-user')">Annuler</button>
                <button class="btn btn-primary">Créer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modale édition -->
<div class="modal-overlay" id="modal-edit">
    <div class="modal">
        <h3 class="modal-title">Modifier l'utilisateur</h3>
        <form onsubmit="event.preventDefault(); updateUser(this)">
            <input type="hidden" name="id">
            <div class="row-2">
                <label><span>Nom</span><input name="nom" required></label>
                <label><span>Prénom</span><input name="prenom" required></label>
            </div>
            <label><span>Email</span><input type="email" name="email" required></label>
            <label><span>Rôle</span><select name="role" required>
                <option value="etudiant">Étudiant</option>
                <option value="enseignant">Enseignant</option>
                <option value="surveillant">Surveillant</option>
                <option value="directeur">Directeur</option>
            </select></label>
            <label><span>Téléphone</span><input name="telephone"></label>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('modal-edit')">Annuler</button>
                <button class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modale inscrire -->
<div class="modal-overlay" id="modal-inscrire">
    <div class="modal">
        <h3 class="modal-title">Inscrire <span id="inscUserName"></span> dans une classe</h3>
        <form onsubmit="event.preventDefault(); inscrireOk(this)">
            <input type="hidden" name="etudiant_id" id="inscUserId">
            <label><span>Classe</span><select name="classe_id" required>
                <?php foreach ($classes as $c) echo '<option value="'.(int)$c['id'].'" data-annee="'.(int)$c['annee_id'].'">'.e($c['nom'].' ('.$c['annee'].')').'</option>'; ?>
            </select></label>
            <label><span>Année académique</span><select name="annee_id" required>
                <?php foreach ($annees as $a) echo '<option value="'.(int)$a['id'].'" '.($a['actif']?'selected':'').'>'.e($a['libelle']).'</option>'; ?>
            </select></label>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('modal-inscrire')">Annuler</button>
                <button class="btn btn-primary">Inscrire</button>
            </div>
        </form>
    </div>
</div>

<script>
async function createUser(f) {
    const d = Object.fromEntries(new FormData(f));
    try { await api('users','create',d); toast('Utilisateur créé','success'); setTimeout(()=>location.reload(),400); }
    catch(e){ toast(e.message,'error'); }
}
async function updateUser(f) {
    const d = Object.fromEntries(new FormData(f));
    try { await api('users','update',d); toast('Utilisateur mis à jour','success'); setTimeout(()=>location.reload(),400); }
    catch(e){ toast(e.message,'error'); }
}
function editer(user) {
    const f = document.querySelector('#modal-edit form');
    f.id.value = user.id;
    f.nom.value = user.nom;
    f.prenom.value = user.prenom;
    f.email.value = user.email;
    f.role.value = user.role;
    f.telephone.value = user.telephone || '';
    openModal('modal-edit');
}
async function toggleActif(id) {
    try { await api('users','toggle',{id}); location.reload(); }
    catch(e){ toast(e.message,'error'); }
}
async function resetMdp(id, nom) {
    const p = prompt(`Nouveau mot de passe pour ${nom} (min. 6 caractères) :`);
    if (p === null) return;
    if (p.length < 6) { toast('Mot de passe trop court','error'); return; }
    try { await api('users','reset_password',{id, password: p}); toast('Mot de passe réinitialisé','success'); }
    catch(e){ toast(e.message,'error'); }
}
function inscrire(id, name) {
    document.getElementById('inscUserId').value = id;
    document.getElementById('inscUserName').textContent = name;
    openModal('modal-inscrire');
}
async function inscrireOk(f) {
    const d = Object.fromEntries(new FormData(f));
    try { await api('users','inscrire',d); toast('Étudiant inscrit','success'); closeModal('modal-inscrire'); }
    catch(e){ toast(e.message,'error'); }
}
</script>
