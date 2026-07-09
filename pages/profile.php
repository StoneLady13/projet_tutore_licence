<?php
require_once __DIR__ . '/../includes/security.php';
require_login();
$u = current_user();
$pdo = db();

// Statistiques personnelles selon rôle
$stats = [];
if ($u['role'] === 'etudiant') {
    $s = $pdo->prepare('SELECT c.nom AS classe, a.libelle AS annee FROM etudiants_classes ec
        JOIN classes c ON c.id=ec.classe_id
        JOIN annees_academiques a ON a.id=ec.annee_id
        WHERE ec.etudiant_id=? AND a.actif=1 LIMIT 1');
    $s->execute([$u['id']]);
    $stats['classe'] = $s->fetch();

    $s = $pdo->prepare("SELECT
        SUM(CASE WHEN p.present=1 THEN 1 ELSE 0 END) AS presents,
        SUM(CASE WHEN p.present=0 AND p.justifie=1 THEN 1 ELSE 0 END) AS abs_just,
        SUM(CASE WHEN p.present=0 AND p.justifie=0 THEN 1 ELSE 0 END) AS abs_injust
        FROM presences p WHERE p.etudiant_id=?");
    $s->execute([$u['id']]);
    $stats['assiduite'] = $s->fetch();
} elseif ($u['role'] === 'enseignant') {
    $s = $pdo->prepare('SELECT COUNT(*) FROM enseignements WHERE enseignant_id=?');
    $s->execute([$u['id']]);
    $stats['nb_ens'] = (int)$s->fetchColumn();

    $s = $pdo->prepare('SELECT COALESCE(SUM(heures_effectuees),0) FROM enseignements WHERE enseignant_id=?');
    $s->execute([$u['id']]);
    $stats['heures_effectuees'] = (int)$s->fetchColumn();
}
?>

<div class="module-header">
    <div class="intro">
        <h3>👤 Mon profil</h3>
        <p>Informations personnelles et sécurité de votre compte.</p>
    </div>
</div>

<div class="dash-cols">
    <section class="panel">
        <div class="panel-header"><h3>Informations</h3></div>
        <div style="display:flex;gap:20px;align-items:center;margin-bottom:20px">
            <div class="avatar" style="width:72px;height:72px;font-size:1.5rem;border-radius:20px">
                <?= strtoupper(substr($u['prenom'],0,1).substr($u['nom'],0,1)) ?>
            </div>
            <div>
                <h3 style="margin-bottom:4px"><?= e($u['prenom'].' '.$u['nom']) ?></h3>
                <?= role_badge($u['role']) ?>
            </div>
        </div>

        <form onsubmit="event.preventDefault(); majProfil(this)">
            <div class="row-2">
                <label><span>Nom</span><input name="nom" value="<?= e($u['nom']) ?>" required></label>
                <label><span>Prénom</span><input name="prenom" value="<?= e($u['prenom']) ?>" required></label>
            </div>
            <label><span>Email</span><input type="email" name="email" value="<?= e($u['email']) ?>" required></label>
            <?php
            $telStmt = $pdo->prepare('SELECT telephone FROM users WHERE id=?');
            $telStmt->execute([$u['id']]);
            $tel = $telStmt->fetchColumn();
            ?>
            <label><span>Téléphone</span><input name="telephone" value="<?= e($tel ?? '') ?>"></label>
            <button class="btn btn-primary">Enregistrer</button>
        </form>
    </section>

    <section class="panel">
        <div class="panel-header"><h3>Sécurité</h3></div>
        <form onsubmit="event.preventDefault(); changerMdp(this)">
            <label><span>Mot de passe actuel</span><input type="password" name="current" required autocomplete="current-password"></label>
            <label><span>Nouveau mot de passe (min. 6 caractères)</span><input type="password" name="nouveau" required minlength="6" autocomplete="new-password"></label>
            <label><span>Confirmer</span><input type="password" name="confirm" required minlength="6" autocomplete="new-password"></label>
            <button class="btn btn-orange">Changer mon mot de passe</button>
        </form>

        <?php if ($u['role'] === 'etudiant' && !empty($stats['assiduite'])):
            $a = $stats['assiduite'];
            $tot = (int)$a['presents'] + (int)$a['abs_just'] + (int)$a['abs_injust'];
            $taux = $tot > 0 ? round((int)$a['presents']/$tot*100) : 0;
        ?>
        <hr style="margin:24px 0;border:0;border-top:1px solid var(--gris-clair)">
        <h4 style="margin-bottom:12px">Mon assiduité</h4>
        <?php if ($stats['classe']): ?>
            <p style="color:var(--gris);font-size:.9rem;margin-bottom:12px">Classe : <strong><?= e($stats['classe']['classe']) ?></strong> (<?= e($stats['classe']['annee']) ?>)</p>
        <?php endif; ?>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px">
            <div style="flex:1;height:10px;background:var(--gris-clair);border-radius:999px;overflow:hidden">
                <div style="width:<?= $taux ?>%;height:100%;background:<?= $taux>=80?'#22C55E':($taux>=60?'var(--orange)':'var(--rouge)') ?>"></div>
            </div>
            <strong><?= $taux ?>%</strong>
        </div>
        <div style="display:flex;gap:16px;font-size:.85rem;color:var(--gris-fonce)">
            <span>✅ <strong><?= (int)$a['presents'] ?></strong> présences</span>
            <span style="color:var(--orange-dark)">⚠ <strong><?= (int)$a['abs_just'] ?></strong> justifiées</span>
            <span style="color:var(--rouge)">✖ <strong><?= (int)$a['abs_injust'] ?></strong> injustifiées</span>
        </div>
        <?php endif; ?>

        <?php if ($u['role'] === 'enseignant' && isset($stats['nb_ens'])): ?>
        <hr style="margin:24px 0;border:0;border-top:1px solid var(--gris-clair)">
        <h4 style="margin-bottom:12px">Ma charge d'enseignement</h4>
        <div style="display:flex;gap:20px">
            <div><div style="font-size:1.8rem;font-weight:800"><?= $stats['nb_ens'] ?></div><small style="color:var(--gris)">enseignement(s)</small></div>
            <div><div style="font-size:1.8rem;font-weight:800"><?= $stats['heures_effectuees'] ?>h</div><small style="color:var(--gris)">effectuées</small></div>
        </div>
        <?php endif; ?>
    </section>
</div>

<script>
async function majProfil(f) {
    const d = Object.fromEntries(new FormData(f));
    try { await api('profile','update',d); toast('Profil mis à jour','success'); setTimeout(()=>location.reload(),600); }
    catch(e){ toast(e.message,'error'); }
}
async function changerMdp(f) {
    const d = Object.fromEntries(new FormData(f));
    if (d.nouveau !== d.confirm) { toast('Les mots de passe ne correspondent pas','error'); return; }
    try {
        await api('profile','password',{current: d.current, nouveau: d.nouveau});
        toast('Mot de passe changé','success');
        f.reset();
    } catch(e){ toast(e.message,'error'); }
}
</script>
