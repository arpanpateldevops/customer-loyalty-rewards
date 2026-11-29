<?php
require_once __DIR__ . '/../includes/bootstrap.php'; require_role('customer');
$pdo = db(); $uid = (int)current_user()['id']; $error = ''; $userStmt = $pdo->prepare('SELECT name, email, phone FROM users WHERE id = ?'); $userStmt->execute([$uid]); $user = $userStmt->fetch();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_exit(); $name = trim((string)($_POST['name'] ?? '')); $phone = trim((string)($_POST['phone'] ?? ''));
    if (!valid_name($name)) $error = 'Enter a valid name.'; elseif (!valid_phone_number($phone)) $error = 'Enter a valid phone number or leave it blank.';
    else { $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?'); $stmt->execute([$name, $phone ?: null, $uid]); $_SESSION['user']['name'] = $name; flash('success', 'Profile updated.'); redirect('customer/profile.php'); }
}
$pageTitle = 'My profile'; require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">ACCOUNT SETTINGS</div><h1>My profile</h1><p>Keep your contact details up to date.</p></div></div><section class="panel form-panel profile-panel"><?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?><form method="post" class="form-stack"><?= csrf_input() ?><label>Full name<input name="name" value="<?= e($user['name']) ?>" required maxlength="80"></label><label>Email address<input value="<?= e($user['email']) ?>" disabled><small>Email changes are disabled for this demo to protect account identity.</small></label><label>Phone number<input name="phone" value="<?= e($user['phone']) ?>" maxlength="20"></label><button class="btn btn-primary" type="submit">Save changes</button></form></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
