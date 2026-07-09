<?php
/**
 * Sécurité centralisée : session, CSRF, sanitize, authentification.
 * Inclus par toutes les pages nécessitant une session.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

require_once __DIR__ . '/../config/database.php';

// ---------- CSRF ----------
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_check(?string $token): bool {
    return !empty($token) && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_input(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">';
}

// ---------- Sanitize ----------
function e(?string $s): string {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

function clean(?string $s): string {
    return trim(strip_tags($s ?? ''));
}

// ---------- Authentification ----------
function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}

function current_user(): ?array {
    if (!is_logged_in()) return null;
    static $cache = null;
    if ($cache !== null) return $cache;
    $stmt = db()->prepare('SELECT id, nom, prenom, email, role, actif FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $cache = $stmt->fetch() ?: null;
    return $cache;
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: /ecampus/index.php?erreur=session');
        exit;
    }
    $u = current_user();
    if (!$u || !$u['actif']) {
        session_destroy();
        header('Location: /ecampus/index.php?erreur=compte');
        exit;
    }
}

function require_role(array $roles): void {
    require_login();
    $u = current_user();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        die('Accès refusé : réservé aux profils ' . implode(', ', $roles) . '.');
    }
}

function login_user(int $userId): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['login_at'] = time();
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ---------- Helpers rôle ----------
function role_label(string $role): string {
    return [
        'directeur'   => 'Directeur',
        'enseignant'  => 'Enseignant',
        'etudiant'    => 'Étudiant',
        'surveillant' => 'Surveillant',
    ][$role] ?? $role;
}

function role_badge(string $role): string {
    $classes = [
        'directeur'   => 'badge-admin',
        'enseignant'  => 'badge-teacher',
        'etudiant'    => 'badge-student',
        'surveillant' => 'badge-parent',
    ];
    return '<span class="role-badge ' . ($classes[$role] ?? '') . '">' . e(role_label($role)) . '</span>';
}

// ---------- JSON API ----------
function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $msg, int $code = 400): void {
    json_out(['success' => false, 'error' => $msg], $code);
}

function json_ok($payload = []): void {
    json_out(array_merge(['success' => true], is_array($payload) ? $payload : ['data' => $payload]));
}

// ---------- Année active ----------
function annee_active(): ?array {
    static $a = null;
    if ($a !== null) return $a;
    $a = db()->query('SELECT * FROM annees_academiques WHERE actif = 1 LIMIT 1')->fetch() ?: null;
    return $a;
}
