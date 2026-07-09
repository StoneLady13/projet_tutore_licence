<?php
require_once __DIR__ . '/../includes/security.php';
require_login();
$u = current_user();
$annee = annee_active();

$stats = [];
$pdo = db();

// Stats globales (vue directeur/surveillant)
$stats['classes']      = (int)$pdo->query('SELECT COUNT(*) FROM classes')->fetchColumn();
$stats['matieres']     = (int)$pdo->query('SELECT COUNT(*) FROM matieres')->fetchColumn();
$stats['enseignants']  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='enseignant'")->fetchColumn();
$stats['etudiants']    = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='etudiant'")->fetchColumn();
$stats['seances_semaine'] = (int)$pdo->query("SELECT COUNT(*) FROM seances WHERE YEARWEEK(date_seance, 1) = YEARWEEK(CURDATE(), 1)")->fetchColumn();
$stats['publications'] = (int)$pdo->query("SELECT COUNT(*) FROM babillard_posts")->fetchColumn();

// Stats personnalisées pour étudiant / enseignant
$statsPerso = null;
if ($u['role'] === 'etudiant') {
    $s = $pdo->prepare("SELECT
        SUM(CASE WHEN present=1 THEN 1 ELSE 0 END) AS presents,
        SUM(CASE WHEN present=0 AND justifie=1 THEN 1 ELSE 0 END) AS abs_just,
        SUM(CASE WHEN present=0 AND justifie=0 THEN 1 ELSE 0 END) AS abs_injust
        FROM presences WHERE etudiant_id=?");
    $s->execute([$u['id']]);
    $statsPerso = $s->fetch();
    $s = $pdo->prepare("SELECT COUNT(DISTINCT e.id) FROM enseignements e
        JOIN etudiants_classes ec ON ec.classe_id=e.classe_id AND ec.annee_id=e.annee_id
        WHERE ec.etudiant_id=?");
    $s->execute([$u['id']]);
    $statsPerso['nb_cours'] = (int)$s->fetchColumn();
} elseif ($u['role'] === 'enseignant') {
    $s = $pdo->prepare("SELECT COUNT(*) FROM enseignements WHERE enseignant_id=?");
    $s->execute([$u['id']]);
    $statsPerso['nb_ens'] = (int)$s->fetchColumn();
    $s = $pdo->prepare("SELECT COUNT(*) FROM seances s JOIN enseignements e ON e.id=s.enseignement_id
        WHERE e.enseignant_id=? AND YEARWEEK(s.date_seance, 1) = YEARWEEK(CURDATE(), 1)");
    $s->execute([$u['id']]);
    $statsPerso['seances_sem'] = (int)$s->fetchColumn();
}

// Séances récentes (filtrées par rôle)
if ($u['role'] === 'etudiant') {
    $stmtSeances = $pdo->prepare("
        SELECT s.*, m.libelle AS matiere, c.nom AS classe, CONCAT(u.prenom,' ',u.nom) AS enseignant
        FROM seances s
        JOIN enseignements e ON e.id = s.enseignement_id
        JOIN matieres m ON m.id = e.matiere_id
        JOIN classes c ON c.id = e.classe_id
        JOIN users u ON u.id = e.enseignant_id
        JOIN etudiants_classes ec ON ec.classe_id=e.classe_id AND ec.annee_id=e.annee_id
        WHERE ec.etudiant_id=?
        ORDER BY s.date_seance DESC, s.heure_debut DESC LIMIT 5");
    $stmtSeances->execute([$u['id']]);
} elseif ($u['role'] === 'enseignant') {
    $stmtSeances = $pdo->prepare("
        SELECT s.*, m.libelle AS matiere, c.nom AS classe, CONCAT(u.prenom,' ',u.nom) AS enseignant
        FROM seances s
        JOIN enseignements e ON e.id = s.enseignement_id
        JOIN matieres m ON m.id = e.matiere_id
        JOIN classes c ON c.id = e.classe_id
        JOIN users u ON u.id = e.enseignant_id
        WHERE e.enseignant_id=?
        ORDER BY s.date_seance DESC, s.heure_debut DESC LIMIT 5");
    $stmtSeances->execute([$u['id']]);
} else {
    $stmtSeances = $pdo->query("
        SELECT s.*, m.libelle AS matiere, c.nom AS classe, CONCAT(u.prenom,' ',u.nom) AS enseignant
        FROM seances s
        JOIN enseignements e ON e.id = s.enseignement_id
        JOIN matieres m ON m.id = e.matiere_id
        JOIN classes c ON c.id = e.classe_id
        JOIN users u ON u.id = e.enseignant_id
        ORDER BY s.date_seance DESC, s.heure_debut DESC LIMIT 5");
}
$seances = $stmtSeances->fetchAll();

// Dernières publications (filtrées selon audience)
$sqlPosts = "SELECT b.*, CONCAT(us.prenom,' ',us.nom) AS auteur
    FROM babillard_posts b JOIN users us ON us.id = b.auteur_id
    WHERE b.cible_type='tous'
       OR (b.cible_type='role' AND b.cible_role=?)";
$paramsPosts = [$u['role']];
if ($u['role'] === 'etudiant') {
    $sqlPosts .= " OR (b.cible_type='classe' AND b.cible_id IN (SELECT classe_id FROM etudiants_classes WHERE etudiant_id=?))
                   OR (b.cible_type='matiere' AND b.cible_id IN (SELECT e.matiere_id FROM enseignements e
                       JOIN etudiants_classes ec ON ec.classe_id=e.classe_id AND ec.annee_id=e.annee_id
                       WHERE ec.etudiant_id=?))";
    $paramsPosts[] = $u['id'];
    $paramsPosts[] = $u['id'];
} elseif ($u['role'] === 'enseignant') {
    $sqlPosts .= " OR (b.cible_type='classe' AND b.cible_id IN (SELECT classe_id FROM enseignements WHERE enseignant_id=?))
                   OR (b.cible_type='matiere' AND b.cible_id IN (SELECT matiere_id FROM enseignements WHERE enseignant_id=?))";
    $paramsPosts[] = $u['id'];
    $paramsPosts[] = $u['id'];
} else {
    // directeur / surveillant : tout
    $sqlPosts = "SELECT b.*, CONCAT(us.prenom,' ',us.nom) AS auteur
        FROM babillard_posts b JOIN users us ON us.id = b.auteur_id";
    $paramsPosts = [];
}
$sqlPosts .= " ORDER BY b.date_publication DESC LIMIT 4";
$stmtP = $pdo->prepare($sqlPosts);
$stmtP->execute($paramsPosts);
$posts = $stmtP->fetchAll();
?>

<div class="welcome-hero">
    <div>
        <p class="eyebrow">Bonjour <?= e($u['prenom']) ?> 👋</p>
        <h2>Voici l'état de votre campus aujourd'hui</h2>
        <p class="hero-sub">Année académique en cours : <strong><?= $annee ? e($annee['libelle']) : '—' ?></strong></p>
    </div>
    <div class="hero-illustration">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>
</div>

<div class="stat-grid">
<?php if ($u['role'] === 'etudiant'):
    $a = $statsPerso;
    $tot = (int)$a['presents'] + (int)$a['abs_just'] + (int)$a['abs_injust'];
    $taux = $tot > 0 ? round((int)$a['presents']/$tot*100) : 0;
?>
    <div class="stat-card gradient-1">
        <div class="stat-value"><?= $statsPerso['nb_cours'] ?></div>
        <div class="stat-label">Mes cours</div>
        <div class="stat-icon">🎓</div>
    </div>
    <div class="stat-card gradient-2">
        <div class="stat-value"><?= $taux ?>%</div>
        <div class="stat-label">Mon assiduité</div>
        <div class="stat-icon">✅</div>
    </div>
    <div class="stat-card gradient-3">
        <div class="stat-value"><?= (int)$a['presents'] ?></div>
        <div class="stat-label">Présences</div>
        <div class="stat-icon">📗</div>
    </div>
    <div class="stat-card gradient-4">
        <div class="stat-value"><?= (int)$a['abs_just'] + (int)$a['abs_injust'] ?></div>
        <div class="stat-label">Absences (dont <?= (int)$a['abs_just'] ?> justif.)</div>
        <div class="stat-icon">⚠️</div>
    </div>
<?php elseif ($u['role'] === 'enseignant'): ?>
    <div class="stat-card gradient-1">
        <div class="stat-value"><?= $statsPerso['nb_ens'] ?></div>
        <div class="stat-label">Mes enseignements</div>
        <div class="stat-icon">📚</div>
    </div>
    <div class="stat-card gradient-2">
        <div class="stat-value"><?= $statsPerso['seances_sem'] ?></div>
        <div class="stat-label">Mes séances cette semaine</div>
        <div class="stat-icon">📅</div>
    </div>
    <div class="stat-card gradient-3">
        <div class="stat-value"><?= $stats['etudiants'] ?></div>
        <div class="stat-label">Étudiants inscrits</div>
        <div class="stat-icon">🎒</div>
    </div>
    <div class="stat-card gradient-4">
        <div class="stat-value"><?= $stats['publications'] ?></div>
        <div class="stat-label">Publications</div>
        <div class="stat-icon">📣</div>
    </div>
<?php else: /* directeur / surveillant */ ?>
    <div class="stat-card gradient-1">
        <div class="stat-value"><?= $stats['classes'] ?></div>
        <div class="stat-label">Classes</div>
        <div class="stat-icon">🏫</div>
    </div>
    <div class="stat-card gradient-2">
        <div class="stat-value"><?= $stats['matieres'] ?></div>
        <div class="stat-label">Matières</div>
        <div class="stat-icon">📚</div>
    </div>
    <div class="stat-card gradient-3">
        <div class="stat-value"><?= $stats['enseignants'] ?></div>
        <div class="stat-label">Enseignants</div>
        <div class="stat-icon">👨‍🏫</div>
    </div>
    <div class="stat-card gradient-4">
        <div class="stat-value"><?= $stats['etudiants'] ?></div>
        <div class="stat-label">Étudiants</div>
        <div class="stat-icon">🎒</div>
    </div>
    <div class="stat-card gradient-5">
        <div class="stat-value"><?= $stats['seances_semaine'] ?></div>
        <div class="stat-label">Séances cette semaine</div>
        <div class="stat-icon">📅</div>
    </div>
    <div class="stat-card gradient-6">
        <div class="stat-value"><?= $stats['publications'] ?></div>
        <div class="stat-label">Publications actives</div>
        <div class="stat-icon">📣</div>
    </div>
<?php endif; ?>
</div>

<div class="dash-cols">
    <section class="panel">
        <div class="panel-header">
            <h3>Dernières séances</h3>
            <a href="accueil.php?page=textbook" class="link-arrow">Voir tout →</a>
        </div>
        <?php if (!$seances): ?>
            <div class="empty-state">Aucune séance enregistrée pour l'instant.</div>
        <?php else: ?>
            <ul class="seance-list">
                <?php foreach ($seances as $s): ?>
                <li>
                    <div class="s-date">
                        <div class="s-day"><?= date('d', strtotime($s['date_seance'])) ?></div>
                        <div class="s-month"><?php
                            $mois = ['Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];
                            echo strtoupper($mois[(int)date('n', strtotime($s['date_seance'])) - 1]);
                        ?></div>
                    </div>
                    <div class="s-main">
                        <strong><?= e($s['matiere']) ?></strong>
                        <span class="s-meta"><?= e($s['classe']) ?> · <?= e($s['enseignant']) ?> · <?= substr($s['heure_debut'],0,5) ?>–<?= substr($s['heure_fin'],0,5) ?></span>
                    </div>
                    <span class="pill pill-<?= e($s['statut']) ?>"><?= e($s['statut']) ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h3>Babillard récent</h3>
            <a href="accueil.php?page=babillard" class="link-arrow">Voir tout →</a>
        </div>
        <?php if (!$posts): ?>
            <div class="empty-state">Aucune publication.</div>
        <?php else: ?>
            <ul class="post-list">
                <?php foreach ($posts as $p): ?>
                <li>
                    <div class="p-title"><?= e($p['titre']) ?></div>
                    <div class="p-content"><?= e(mb_substr($p['contenu'],0,140)) ?><?= mb_strlen($p['contenu'])>140?'…':'' ?></div>
                    <div class="p-meta"><?= e($p['auteur']) ?> · <?= date('d/m/Y', strtotime($p['date_publication'])) ?></div>
                </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<div class="modules-grid">
    <a href="accueil.php?page=academie" class="module-card">
        <div class="m-icon">🎓</div>
        <h4>e-Academie</h4>
        <p>Gestion des cours, classes, enseignants et emplois du temps.</p>
    </a>
    <a href="accueil.php?page=textbook" class="module-card">
        <div class="m-icon">📖</div>
        <h4>e-TextBook</h4>
        <p>Cahier de texte en ligne, ouverture/clôture des séances.</p>
    </a>
    <a href="accueil.php?page=presence" class="module-card">
        <div class="m-icon">✅</div>
        <h4>e-Presence</h4>
        <p>Cahier d'appel mobile, tableau de bord des absences.</p>
    </a>
    <a href="accueil.php?page=babillard" class="module-card">
        <div class="m-icon">📌</div>
        <h4>e-Babillard</h4>
        <p>Publications ciblées par classe, matière ou profil.</p>
    </a>
</div>
