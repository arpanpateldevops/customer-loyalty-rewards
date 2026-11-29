<?php
declare(strict_types=1);
require_once __DIR__ . '/validation.php';

function e(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function url(string $path = ''): string {
    return APP_BASE_URL . '/' . ltrim($path, '/');
}
function redirect(string $path): never {
    header('Location: ' . url($path));
    exit;
}
function current_user(): ?array {
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}
function require_login(): void {
    $sessionUser = current_user();
    if (!$sessionUser) redirect('auth/login.php');
    // Re-check account status and role on every protected request so a blocked
    // account loses access even if it already had an active browser session.
    $stmt = db()->prepare('SELECT id, name, email, role, status FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$sessionUser['id']]);
    $freshUser = $stmt->fetch();
    if (!$freshUser || $freshUser['status'] !== 'active') {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('error', 'Your account is inactive. Please contact the factory administrator.');
        redirect('auth/login.php');
    }
    $_SESSION['user'] = $freshUser;
}
function require_role(string $role): void {
    require_login();
    if ((current_user()['role'] ?? '') !== $role) {
        http_response_code(403);
        exit('403 Forbidden: You do not have permission to access this page.');
    }
}
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function csrf_input(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}
function verify_csrf_or_exit(): void {
    $submitted = (string)($_POST['csrf_token'] ?? '');
    if ($submitted === '' || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(419);
        exit('Your form session expired. Please go back, refresh the page, and try again.');
    }
}
function flash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}
function take_flashes(): array {
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($items) ? $items : [];
}
function client_ip_hash(): string {
    return hash_hmac('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'), APP_KEY);
}
function audit(PDO $pdo, ?int $actorId, string $action, string $entityType, ?int $entityId, array $details = []): void {
    $stmt = $pdo->prepare('INSERT INTO audit_logs (actor_id, action, entity_type, entity_id, details, ip_hash) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$actorId, $action, $entityType, $entityId, json_encode($details, JSON_UNESCAPED_SLASHES), client_ip_hash()]);
}
function points_balance(PDO $pdo, int $userId): int {
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(points_change), 0) FROM points_transactions WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}
function money_points(int $points): string { return number_format($points) . ' pts'; }
function format_datetime(?string $value): string {
    if (!$value) return '—';
    return date('d M Y, h:i A', strtotime($value));
}
function page_title(string $title): string { return e($title . ' | ' . APP_NAME); }
