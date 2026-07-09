<?php
require_once __DIR__ . '/includes/security.php';

if (is_logged_in()) {
    header('Location: accueil.php');
    exit;
}

$erreur = '';
if (($_GET['erreur'] ?? '') === 'session') $erreur = 'Votre session a expiré, veuillez vous reconnecter.';
if (($_GET['erreur'] ?? '') === 'compte')  $erreur = 'Ce compte est désactivé.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        $erreur = 'Jeton de sécurité invalide, réessayez.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';
        if ($email === '' || $pass === '') {
            $erreur = 'Email et mot de passe requis.';
        } else {
            $stmt = db()->prepare('SELECT id, password, actif FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $u = $stmt->fetch();
            if (!$u || !password_verify($pass, $u['password'])) {
                $erreur = 'Identifiants incorrects.';
            } elseif (!$u['actif']) {
                $erreur = 'Compte désactivé.';
            } else {
                login_user((int)$u['id']);
                header('Location: accueil.php');
                exit;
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
    <title>Connexion — e-Campus</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-branding">
            <div class="brand-mark">e<span>·</span>Campus</div>
            <h1>Bienvenue sur votre campus numérique</h1>
            <p>Centralisez la vie académique : cours, cahier de texte, présences et babillard — en un seul endroit.</p>
            <ul class="brand-features">
                <li><span class="dot"></span> Suivi pédagogique en temps réel</li>
                <li><span class="dot"></span> Cahier d'appel mobile</li>
                <li><span class="dot"></span> Ressources et emplois du temps partagés</li>
            </ul>
        </div>

        <div class="auth-card">
            <h2>Connexion</h2>
            <p class="auth-subtitle">Accédez à votre espace e-Campus</p>

            <?php if ($erreur): ?>
                <div class="alert alert-error"><?= e($erreur) ?></div>
            <?php endif; ?>

            <form method="post" novalidate>
                <?= csrf_input() ?>
                <label>
                    <span>Adresse email</span>
                    <input type="email" name="email" required autocomplete="username"
                           value="<?= e($_POST['email'] ?? '') ?>" placeholder="prenom.nom@ecampus.local">
                </label>
                <label>
                    <span>Mot de passe</span>
                    <input type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                </label>
                <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
            </form>

            <p class="auth-switch">Pas encore de compte ? <a href="signup.php">Créer un compte étudiant</a></p>

            <div class="demo-hint">
                <strong>Démo :</strong> <code>directeur@ecampus.local</code> / <code>admin123</code>
            </div>
        </div>
    </div>
</body>
</html>
