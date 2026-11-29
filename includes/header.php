<?php
$me = current_user();
$flashes = take_flashes();
$documentTitle = $pageTitle ?? APP_NAME;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Customer loyalty rewards platform">
  <title><?= page_title($documentTitle) ?></title>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
  <script defer src="<?= e(url('assets/js/script.js')) ?>"></script>
</head>
<body>
<header class="topbar"><div class="nav-wrap">
  <a class="brand" href="<?= e(url('index.php')) ?>"><span class="brand-mark">L</span><span>Loyalty<span class="brand-light">Loop</span></span></a>
  <nav class="nav-links" aria-label="Main navigation">
    <?php if ($me && $me['role'] === 'customer'): ?>
      <a href="<?= e(url('customer/dashboard.php')) ?>">Overview</a><a href="<?= e(url('customer/redeem-code.php')) ?>">Add points</a><a href="<?= e(url('customer/rewards.php')) ?>">Rewards</a><a href="<?= e(url('customer/history.php')) ?>">History</a><a href="<?= e(url('customer/profile.php')) ?>">Profile</a>
    <?php elseif ($me && $me['role'] === 'admin'): ?>
      <a href="<?= e(url('admin/dashboard.php')) ?>">Overview</a><a href="<?= e(url('admin/products.php')) ?>">Products</a><a href="<?= e(url('admin/codes.php')) ?>">Product codes</a><a href="<?= e(url('admin/rewards.php')) ?>">Rewards</a><a href="<?= e(url('admin/customers.php')) ?>">Customers</a><a href="<?= e(url('admin/redemptions.php')) ?>">Redemptions</a>
    <?php else: ?>
      <a href="<?= e(url('index.php#how-it-works')) ?>">How it works</a>
    <?php endif; ?>
  </nav>
  <div class="nav-actions">
    <?php if ($me): ?>
      <span class="nav-user"><?= e($me['name']) ?></span><form method="post" action="<?= e(url('auth/logout.php')) ?>" class="nav-logout"><?= csrf_input() ?><button class="btn btn-sm btn-ghost" type="submit">Sign out</button></form>
    <?php else: ?>
      <a class="btn btn-sm btn-ghost" href="<?= e(url('auth/login.php')) ?>">Log in</a><a class="btn btn-sm btn-primary" href="<?= e(url('auth/register.php')) ?>">Join now</a>
    <?php endif; ?>
  </div>
  <button class="mobile-menu" type="button" aria-label="Toggle navigation" aria-expanded="false" data-menu-toggle>☰</button>
</div></header>
<main class="container">
<?php foreach ($flashes as $item): ?><div class="alert alert-<?= e($item['type']) ?>" role="status"><?= e($item['message']) ?></div><?php endforeach; ?>
