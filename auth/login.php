<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (current_user()) redirect(current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'customer/dashboard.php');
$error = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_exit(); $email = strtolower(trim((string)($_POST['email'] ?? ''))); $password = (string)($_POST['password'] ?? '');
    if (!valid_email_address($email) || $password === '') $error = 'Enter your registered email and password.';
    else {
        $pdo = db(); $ipHash = client_ip_hash();
        $rate = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip_hash = ? AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)');
        $rate->execute([$email, $ipHash]);
        if ((int)$rate->fetchColumn() >= 5) $error = 'Too many unsuccessful attempts. Please try again in 15 minutes.';
        else {
            $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1'); $stmt->execute([$email]); $user = $stmt->fetch();
            if (!$user || !password_verify($password, $user['password_hash']) || $user['status'] !== 'active') {
                $log = $pdo->prepare('INSERT INTO login_attempts (email, ip_hash) VALUES (?, ?)'); $log->execute([$email, $ipHash]);
                $error = 'Email or password is incorrect, or the account is inactive.';
            } else {
                $pdo->prepare('DELETE FROM login_attempts WHERE email = ? AND ip_hash = ?')->execute([$email, $ipHash]);
                session_regenerate_id(true); unset($user['password_hash']); $_SESSION['user'] = $user;
                audit($pdo, (int)$user['id'], 'login_success', 'user', (int)$user['id']);
                redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'customer/dashboard.php');
            }
        }
    }
}
$pageTitle = 'Log in'; require __DIR__ . '/../includes/header.php';
?>
<div class="auth-layout auth-layout-single"><div class="auth-aside"><div class="eyebrow">WELCOME BACK</div><h1>Your points are going places.</h1><p>Log in to track your balance, discover rewards and redeem your latest box code.</p><div class="aside-stat"><strong>✦</strong><span>One account for every reward.</span></div></div><div class="form-panel"><div class="form-heading"><h2>Log in</h2><p>New to LoyaltyLoop? <a href="<?= e(url('auth/register.php')) ?>">Create an account</a></p></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form-stack" novalidate><?= csrf_input() ?><label>Email address<input type="email" name="email" value="<?= e($email) ?>" required autocomplete="username"></label><label>Password<input type="password" name="password" required autocomplete="current-password"></label><button class="btn btn-primary btn-block" type="submit">Log in <span>→</span></button></form><p class="form-footnote">Admin access is provisioned by the factory owner. Customer registration cannot create an administrator account.</p></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
