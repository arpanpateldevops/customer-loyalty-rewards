<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (current_user()) redirect(current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'customer/dashboard.php');
$errors = []; $name = ''; $email = ''; $phone = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_exit();
    $name = trim((string)($_POST['name'] ?? '')); $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $phone = trim((string)($_POST['phone'] ?? '')); $password = (string)($_POST['password'] ?? ''); $confirm = (string)($_POST['confirm_password'] ?? '');
    if (!valid_name($name)) $errors[] = 'Enter a valid name (2–80 letters; spaces, apostrophes and hyphens are allowed).';
    if (!valid_email_address($email)) $errors[] = 'Enter a valid email address (maximum 190 characters).';
    if (!valid_phone_number($phone)) $errors[] = 'Enter a valid phone number or leave it blank.';
    if (!valid_password_strength($password)) $errors[] = 'Password must be at least 10 characters and include uppercase, lowercase and a number.';
    if ($password !== $confirm) $errors[] = 'Password confirmation does not match.';
    if (!$errors) {
        try {
            $stmt = db()->prepare("INSERT INTO users (name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, 'customer', 'active')");
            $stmt->execute([$name, $email, $phone ?: null, password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int)db()->lastInsertId(); audit(db(), $userId, 'customer_registered', 'user', $userId);
            session_regenerate_id(true); $_SESSION['user'] = ['id' => $userId, 'name' => $name, 'email' => $email, 'role' => 'customer'];
            flash('success', 'Your account is ready. Welcome to LoyaltyLoop!'); redirect('customer/dashboard.php');
        } catch (PDOException $ex) {
            if ((string)$ex->getCode() === '23000') $errors[] = 'An account with this email already exists.';
            else $errors[] = 'We could not create your account. Please try again.';
        }
    }
}
$pageTitle = 'Create account'; require __DIR__ . '/../includes/header.php';
?>
<div class="auth-layout"><div class="auth-aside"><div class="eyebrow">START EARNING</div><h1>Good things come in boxes.</h1><p>Create your free account and turn every eligible purchase into points.</p><div class="aside-stat"><strong>01</strong><span>One code per box, one time only.</span></div><div class="aside-stat"><strong>02</strong><span>Your points balance is always visible.</span></div></div><div class="form-panel"><div class="form-heading"><h2>Create your account</h2><p>Already a member? <a href="<?= e(url('auth/login.php')) ?>">Log in</a></p></div>
<?php if ($errors): ?><div class="alert alert-error"><strong>Please fix the following:</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="form-stack" novalidate><?= csrf_input() ?><label>Full name<input name="name" value="<?= e($name) ?>" required minlength="2" maxlength="80" autocomplete="name"></label><label>Email address<input type="email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email"></label><label>Phone number <span class="optional">Optional</span><input name="phone" value="<?= e($phone) ?>" maxlength="20" autocomplete="tel" placeholder="+91 98765 43210"></label><label>Password<input type="password" name="password" required minlength="10" autocomplete="new-password"><small>At least 10 characters, with uppercase, lowercase and a number.</small></label><label>Confirm password<input type="password" name="confirm_password" required minlength="10" autocomplete="new-password"></label><button class="btn btn-primary btn-block" type="submit">Create account <span>→</span></button></form></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
