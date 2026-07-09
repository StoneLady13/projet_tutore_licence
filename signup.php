<?php
require_once __DIR__ . '/includes/security.php';

if (is_logged_in()) {
    header('Location: accueil.php');
    exit;
}

$erreur = '';
$succes = '';
$form = ['nom'=>'','prenom'=>'','email'=>'','telephone'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        $erreur = 'Jeton de sécurité invalide.';
    } else {
        $form['nom']       = clean($_POST['nom'] ?? '');
        $form['prenom']    = clean($_POST['prenom'] ?? '');
        $form['email']     = trim($_POST['email'] ?? '');
        $form['telephone'] = clean($_POST['telephone'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $conf  = $_POST['password_confirm'] ?? '';

        if ($form['nom'] === '' || $form['prenom'] === '' || $form['email'] === '' || $pass === '') {
            $erreur = 'Tous les champs marqués sont obligatoires.';
        } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $erreur = 'Adresse email invalide.';
        } elseif (strlen($pass) < 6) {
            $erreur = 'Le mot de passe doit contenir au moins 6 caractères.';
        } elseif ($pass !== $conf) {
            $erreur = 'Les deux mots de passe ne correspondent pas.';
        } else {
            $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$form['email']]);
            if ($stmt->fetch()) {
                $erreur = 'Un compte existe déjà avec cet email.';
            } else {
                $hash = password_hash($pass, PASSWORD_BCRYPT);
                $ins = db()->prepare('INSERT INTO users (nom, prenom, email, password, role, telephone) VALUES (?,?,?,?,?,?)');
                $ins->execute([$form['nom'], $form['prenom'], $form['email'], $hash, 'etudiant', $form['telephone'] ?: null]);
                $succes = 'Compte créé avec succès. Vous pouvez maintenant vous connecter.';
                $form = ['nom'=>'','prenom'=>'','email'=>'','telephone'=>''];
            }
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Créer un compte — e-Campus</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-branding">
            <div class="brand-mark">e<span>·</span>Campus</div>
            <h1>Rejoignez votre campus numérique</h1>
            <p>Créez votre compte étudiant en quelques secondes. Un administrateur validera votre inscription si nécessaire.</p>
        </div>

        <div class="auth-card">
            <h2>Créer un compte</h2>
            <p class="auth-subtitle">Espace étudiant e-Campus</p>

            <?php if ($erreur): ?><div class="alert alert-error"><?= e($erreur) ?></div><?php endif; ?>
            <?php if ($succes): ?><div class="alert alert-success"><?= e($succes) ?> <a href="index.php">Se connecter →</a></div><?php endif; ?>

            <form method="post" novalidate>
                <?= csrf_input() ?>
                <div class="row-2">
                    <label><span>Nom *</span><input type="text" name="nom" required value="<?= e($form['nom']) ?>"></label>
                    <label><span>Prénom *</span><input type="text" name="prenom" required value="<?= e($form['prenom']) ?>"></label>
                </div>
                <label><span>Email *</span><input type="email" name="email" required value="<?= e($form['email']) ?>"></label>
                <label><span>Téléphone</span><input type="text" name="telephone" value="<?= e($form['telephone']) ?>"></label>
                <div class="row-2">
                    <label><span>Mot de passe *</span><input type="password" name="password" required minlength="6"></label>
                    <label><span>Confirmation *</span><input type="password" name="password_confirm" required minlength="6"></label>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Créer mon compte</button>
            </form>

            <p class="auth-switch">Déjà inscrit ? <a href="index.php">Se connecter</a></p>
        </div>
    </div>
</body>
</html>
