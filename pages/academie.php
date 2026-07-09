<?php
require_once __DIR__ . '/../includes/security.php';
require_login();
$u = current_user();
$isAdmin = $u['role'] === 'directeur';
$pdo = db();

$annees   = $pdo->query('SELECT * FROM annees_academiques ORDER BY libelle DESC')->fetchAll();
$classes  = $pdo->query('SELECT c.*, a.libelle AS annee FROM classes c JOIN annees_academiques a ON a.id = c.annee_id ORDER BY a.libelle DESC, c.nom')->fetchAll();
$matieres = $pdo->query('SELECT * FROM matieres ORDER BY code')->fetchAll();
$enseignants = $pdo->query("SELECT id, prenom, nom FROM users WHERE role='enseignant' ORDER BY nom, prenom")->fetchAll();
$enseignements = $pdo->query("
    SELECT e.*, m.libelle AS matiere, m.code AS matcode, c.nom AS classe,
           a.libelle AS annee, CONCAT(u.prenom,' ',u.nom) AS enseignant
    FROM enseignements e
    JOIN matieres m ON m.id = e.matiere_id
    JOIN classes c ON c.id = e.classe_id
    JOIN users u ON u.id = e.enseignant_id
    JOIN annees_academiques a ON a.id = e.annee_id
    ORDER BY a.libelle DESC, c.nom, m.code
")->fetchAll();
$edt = $pdo->query("
    SELECT et.*, m.libelle AS matiere, c.nom AS classe, CONCAT(u.prenom,' ',u.nom) AS enseignant
    FROM emplois_temps et
    JOIN enseignements e ON e.id = et.enseignement_id
    JOIN matieres m ON m.id = e.matiere_id
    JOIN classes c ON c.id = e.classe_id
    JOIN users u ON u.id = e.enseignant_id
    ORDER BY FIELD(et.jour_semaine,'Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'), et.heure_debut
")->fetchAll();
?>

<div class="module-header">
    <div class="intro">
        <h3>🎓 e-Academie</h3>
        <p>Gestion des années, classes, matières, enseignements et emplois du temps.</p>
    </div>
    <?php if ($isAdmin): ?>
    <button class="btn btn-primary" onclick="openModal('modal-annee')">+ Nouvelle année</button>
    <?php endif; ?>
</div>

<div class="tabs">
    <button class="tab active" data-tab-group="acad" data-tab="annees">Années</button>
    <button class="tab" data-tab-group="acad" data-tab="classes">Classes</button>
    <button class="tab" data-tab-group="acad" data-tab="matieres">Matières</button>
    <button class="tab" data-tab-group="acad" data-tab="enseignements">Enseignements</button>
    <button class="tab" data-tab-group="acad" data-tab="edt">Emplois du temps</button>
</div>

<!-- ANNÉES -->
<div class="tab-content active" data-tab-group="acad" data-tab="annees">
    <table class="data-table">
        <thead><tr><th>Libellé</th><th>Du</th><th>Au</th><th>Statut</th><?php if ($isAdmin): ?><th></th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($annees as $a): ?>
            <tr>
                <td><strong><?= e($a['libelle']) ?></strong></td>
                <td><?= e($a['date_debut']) ?></td>
                <td><?= e($a['date_fin']) ?></td>
                <td><?php if ($a['actif']): ?><span class="pill pill-ouverte">Active</span><?php else: ?><span class="pill pill-planifiee">Inactive</span><?php endif; ?></td>
                <?php if ($isAdmin): ?>
                <td class="actions">
                    <?php if (!$a['actif']): ?><button class="icon-btn" title="Activer" onclick="activerAnnee(<?= (int)$a['id'] ?>)">✓</button><?php endif; ?>
                    <button class="icon-btn danger" data-delete="academie|annee_delete|<?= (int)$a['id'] ?>" data-confirm="Supprimer <?= e($a['libelle']) ?> ?">🗑</button>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- CLASSES -->
<div class="tab-content" data-tab-group="acad" data-tab="classes">
    <?php if ($isAdmin): ?><div class="section-header"><h3>Classes</h3><button class="btn btn-orange btn-sm" onclick="openModal('modal-classe')">+ Nouvelle classe</button></div><?php endif; ?>
    <table class="data-table">
        <thead><tr><th>Nom</th><th>Niveau</th><th>Année</th><th>Effectif max</th><?php if ($isAdmin): ?><th></th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($classes as $c): ?>
            <tr>
                <td><strong><?= e($c['nom']) ?></strong></td>
                <td><?= e($c['niveau']) ?></td>
                <td><?= e($c['annee']) ?></td>
                <td><?= (int)$c['effectif_max'] ?></td>
                <?php if ($isAdmin): ?>
                <td class="actions"><button class="icon-btn danger" data-delete="academie|classe_delete|<?= (int)$c['id'] ?>">🗑</button></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- MATIÈRES -->
<div class="tab-content" data-tab-group="acad" data-tab="matieres">
    <?php if ($isAdmin): ?><div class="section-header"><h3>Matières</h3><button class="btn btn-orange btn-sm" onclick="openModal('modal-matiere')">+ Nouvelle matière</button></div><?php endif; ?>
    <table class="data-table">
        <thead><tr><th>Code</th><th>Libellé</th><th>Crédits</th><?php if ($isAdmin): ?><th></th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($matieres as $m): ?>
            <tr>
                <td><code><?= e($m['code']) ?></code></td>
                <td><strong><?= e($m['libelle']) ?></strong><br><small style="color:var(--gris)"><?= e($m['description']) ?></small></td>
                <td><?= (int)$m['credits'] ?></td>
                <?php if ($isAdmin): ?>
                <td class="actions"><button class="icon-btn danger" data-delete="academie|matiere_delete|<?= (int)$m['id'] ?>">🗑</button></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- ENSEIGNEMENTS -->
<div class="tab-content" data-tab-group="acad" data-tab="enseignements">
    <?php if ($isAdmin): ?><div class="section-header"><h3>Enseignements (matière × classe × enseignant × année)</h3><button class="btn btn-orange btn-sm" onclick="openModal('modal-enseignement')">+ Nouvel enseignement</button></div><?php endif; ?>
    <table class="data-table">
        <thead><tr><th>Matière</th><th>Classe</th><th>Enseignant</th><th>Année</th><th>Volume</th><th>Effectué</th><?php if ($isAdmin): ?><th></th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($enseignements as $e): ?>
            <tr>
                <td><code><?= e($e['matcode']) ?></code> <?= e($e['matiere']) ?></td>
                <td><?= e($e['classe']) ?></td>
                <td><?= e($e['enseignant']) ?></td>
                <td><?= e($e['annee']) ?></td>
                <td><?= (int)$e['volume_horaire'] ?>h</td>
                <td>
                    <?php $pct = $e['volume_horaire']>0 ? round(($e['heures_effectuees']/$e['volume_horaire'])*100) : 0; ?>
                    <div style="display:flex;align-items:center;gap:8px">
                        <div style="flex:1;height:6px;background:var(--gris-clair);border-radius:999px;overflow:hidden">
                            <div style="width:<?= min(100,$pct) ?>%;height:100%;background:var(--grad-fire)"></div>
                        </div>
                        <small><?= (int)$e['heures_effectuees'] ?>/<?= (int)$e['volume_horaire'] ?>h</small>
                    </div>
                </td>
                <?php if ($isAdmin): ?>
                <td class="actions"><button class="icon-btn danger" data-delete="academie|enseignement_delete|<?= (int)$e['id'] ?>">🗑</button></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- EDT -->
<div class="tab-content" data-tab-group="acad" data-tab="edt">
    <?php if ($isAdmin): ?><div class="section-header"><h3>Emplois du temps hebdomadaires</h3><button class="btn btn-orange btn-sm" onclick="openModal('modal-edt')">+ Créneau</button></div><?php endif; ?>
    <table class="data-table">
        <thead><tr><th>Jour</th><th>Horaire</th><th>Matière</th><th>Classe</th><th>Enseignant</th><th>Salle</th><?php if ($isAdmin): ?><th></th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($edt as $et): ?>
            <tr>
                <td><strong><?= e($et['jour_semaine']) ?></strong></td>
                <td><?= substr($et['heure_debut'],0,5) ?> – <?= substr($et['heure_fin'],0,5) ?></td>
                <td><?= e($et['matiere']) ?></td>
                <td><?= e($et['classe']) ?></td>
                <td><?= e($et['enseignant']) ?></td>
                <td><span class="pill pill-planifiee"><?= e($et['salle']) ?></span></td>
                <?php if ($isAdmin): ?>
                <td class="actions"><button class="icon-btn danger" data-delete="academie|edt_delete|<?= (int)$et['id'] ?>">🗑</button></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($isAdmin): ?>
<!-- Modales -->
<div class="modal-overlay" id="modal-annee">
    <div class="modal">
        <h3 class="modal-title">Nouvelle année académique</h3>
        <p class="modal-sub">Ex : 2025-2026, période du 1er octobre au 31 juillet.</p>
        <form onsubmit="event.preventDefault(); createAnnee(this)">
            <label><span>Libellé</span><input name="libelle" required placeholder="2026-2027"></label>
            <div class="row-2">
                <label><span>Date de début</span><input type="date" name="date_debut" required></label>
                <label><span>Date de fin</span><input type="date" name="date_fin" required></label>
            </div>
            <label><input type="checkbox" name="actif" value="1"> Marquer comme année active</label>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('modal-annee')">Annuler</button>
                <button class="btn btn-primary">Créer</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modal-classe">
    <div class="modal">
        <h3 class="modal-title">Nouvelle classe</h3>
        <form onsubmit="event.preventDefault(); createClasse(this)">
            <label><span>Nom de la classe</span><input name="nom" required placeholder="Licence 1 Informatique"></label>
            <div class="row-2">
                <label><span>Niveau</span><input name="niveau" placeholder="L1"></label>
                <label><span>Effectif max</span><input type="number" name="effectif_max" value="60" min="1"></label>
            </div>
            <label><span>Année</span><select name="annee_id" required>
                <?php foreach ($annees as $a) echo '<option value="'.(int)$a['id'].'">'.e($a['libelle']).'</option>'; ?>
            </select></label>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('modal-classe')">Annuler</button>
                <button class="btn btn-primary">Créer</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modal-matiere">
    <div class="modal">
        <h3 class="modal-title">Nouvelle matière</h3>
        <form onsubmit="event.preventDefault(); createMatiere(this)">
            <div class="row-2">
                <label><span>Code</span><input name="code" required placeholder="INFO101"></label>
                <label><span>Crédits</span><input type="number" name="credits" value="3" min="1"></label>
            </div>
            <label><span>Libellé</span><input name="libelle" required placeholder="Algorithmique"></label>
            <label><span>Description</span><textarea name="description"></textarea></label>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('modal-matiere')">Annuler</button>
                <button class="btn btn-primary">Créer</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modal-enseignement">
    <div class="modal">
        <h3 class="modal-title">Nouvel enseignement</h3>
        <p class="modal-sub">Affecter une matière à une classe et à un enseignant pour une année donnée.</p>
        <form onsubmit="event.preventDefault(); createEnseignement(this)">
            <label><span>Matière</span><select name="matiere_id" required>
                <?php foreach ($matieres as $m) echo '<option value="'.(int)$m['id'].'">'.e($m['code'].' — '.$m['libelle']).'</option>'; ?>
            </select></label>
            <div class="row-2">
                <label><span>Classe</span><select name="classe_id" required>
                    <?php foreach ($classes as $c) echo '<option value="'.(int)$c['id'].'">'.e($c['nom']).'</option>'; ?>
                </select></label>
                <label><span>Année</span><select name="annee_id" required>
                    <?php foreach ($annees as $a) echo '<option value="'.(int)$a['id'].'" '.($a['actif']?'selected':'').'>'.e($a['libelle']).'</option>'; ?>
                </select></label>
            </div>
            <div class="row-2">
                <label><span>Enseignant</span><select name="enseignant_id" required>
                    <?php foreach ($enseignants as $en) echo '<option value="'.(int)$en['id'].'">'.e($en['prenom'].' '.$en['nom']).'</option>'; ?>
                </select></label>
                <label><span>Volume horaire (h)</span><input type="number" name="volume_horaire" value="30" min="1"></label>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('modal-enseignement')">Annuler</button>
                <button class="btn btn-primary">Créer</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modal-edt">
    <div class="modal">
        <h3 class="modal-title">Créneau d'emploi du temps</h3>
        <form onsubmit="event.preventDefault(); createEdt(this)">
            <label><span>Enseignement</span><select name="enseignement_id" required>
                <?php foreach ($enseignements as $en) echo '<option value="'.(int)$en['id'].'">'.e($en['matcode'].' — '.$en['classe'].' — '.$en['enseignant']).'</option>'; ?>
            </select></label>
            <div class="row-3">
                <label><span>Jour</span><select name="jour_semaine" required>
                    <?php foreach (['Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'] as $j) echo "<option>$j</option>"; ?>
                </select></label>
                <label><span>Début</span><input type="time" name="heure_debut" required></label>
                <label><span>Fin</span><input type="time" name="heure_fin" required></label>
            </div>
            <label><span>Salle</span><input name="salle" placeholder="A101"></label>
            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('modal-edt')">Annuler</button>
                <button class="btn btn-primary">Créer</button>
            </div>
        </form>
    </div>
</div>

<script>
async function activerAnnee(id) {
    try { await api('academie','annee_activer',{id}); location.reload(); }
    catch(e){ toast(e.message,'error'); }
}
async function createAnnee(f) {
    const d = Object.fromEntries(new FormData(f));
    try { await api('academie','annee_create',d); toast('Année créée','success'); setTimeout(()=>location.reload(),500); }
    catch(e){ toast(e.message,'error'); }
}
async function createClasse(f) {
    const d = Object.fromEntries(new FormData(f));
    try { await api('academie','classe_create',d); toast('Classe créée','success'); setTimeout(()=>location.reload(),500); }
    catch(e){ toast(e.message,'error'); }
}
async function createMatiere(f) {
    const d = Object.fromEntries(new FormData(f));
    try { await api('academie','matiere_create',d); toast('Matière créée','success'); setTimeout(()=>location.reload(),500); }
    catch(e){ toast(e.message,'error'); }
}
async function createEnseignement(f) {
    const d = Object.fromEntries(new FormData(f));
    try { await api('academie','enseignement_create',d); toast('Enseignement créé','success'); setTimeout(()=>location.reload(),500); }
    catch(e){ toast(e.message,'error'); }
}
async function createEdt(f) {
    const d = Object.fromEntries(new FormData(f));
    try { await api('academie','edt_create',d); toast('Créneau ajouté','success'); setTimeout(()=>location.reload(),500); }
    catch(e){ toast(e.message,'error'); }
}
</script>
<?php endif; ?>
