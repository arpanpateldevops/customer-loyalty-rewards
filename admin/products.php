<?php
require_once __DIR__ . '/../includes/bootstrap.php'; require_role('admin');
$pdo = db(); $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 verify_csrf_or_exit(); $action = (string)($_POST['action'] ?? '');
 if ($action === 'create') {
  $name = trim((string)($_POST['name'] ?? '')); $sku = strtoupper(trim((string)($_POST['sku'] ?? ''))); $points = filter_var($_POST['points_value'] ?? null, FILTER_VALIDATE_INT); $description = trim((string)($_POST['description'] ?? ''));
  if (utf8_length($name) < 2 || utf8_length($name) > 120) $error = 'Product name must be 2–120 characters.';
  elseif (!preg_match('/^[A-Z0-9_-]{2,40}$/', $sku)) $error = 'SKU must be 2–40 letters, numbers, hyphens or underscores.';
  elseif (utf8_length($description) > 500) $error = 'Product description must be 500 characters or fewer.';
  elseif (!$points || $points < 1 || $points > 10000) $error = 'Points per box must be between 1 and 10,000.';
  else { try { $st = $pdo->prepare('INSERT INTO products (name, sku, description, points_value, is_active) VALUES (?, ?, ?, ?, 1)'); $st->execute([$name, $sku, $description ?: null, $points]); audit($pdo, (int)current_user()['id'], 'product_created', 'product', (int)$pdo->lastInsertId()); flash('success', 'Product added.'); redirect('admin/products.php'); } catch (PDOException $ex) { $error = (string)$ex->getCode() === '23000' ? 'That SKU is already in use.' : 'Could not create the product.'; } }
 } elseif ($action === 'toggle') { $id = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT); if ($id) { $pdo->prepare('UPDATE products SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$id]); audit($pdo, (int)current_user()['id'], 'product_status_changed', 'product', $id); flash('success', 'Product status updated.'); redirect('admin/products.php'); } }
}
$products = $pdo->query('SELECT p.*, (SELECT COUNT(*) FROM product_codes pc WHERE pc.product_id = p.id) AS code_count FROM products p ORDER BY p.id DESC')->fetchAll();
$pageTitle = 'Manage products'; require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">CATALOGUE MANAGEMENT</div><h1>Products</h1><p>Set how many points customers earn for each eligible box.</p></div></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<div class="admin-two-col"><section class="panel"><div class="panel-header"><div><h2>Product catalogue</h2><p><?= count($products) ?> products configured</p></div></div><div class="table-wrap"><table><thead><tr><th>Product</th><th>Points / box</th><th>Codes</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($products as $p): ?><tr><td><strong><?= e($p['name']) ?></strong><small class="table-sub">SKU: <?= e($p['sku']) ?></small></td><td><?= number_format((int)$p['points_value']) ?></td><td><?= (int)$p['code_count'] ?></td><td><span class="status status-<?= $p['is_active'] ? 'active' : 'inactive' ?>"><?= $p['is_active'] ? 'Active' : 'Inactive' ?></span></td><td><form method="post"><?= csrf_input() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>"><button class="table-action" type="submit"><?= $p['is_active'] ? 'Deactivate' : 'Activate' ?></button></form></td></tr><?php endforeach; ?></tbody></table></div></section>
<section class="panel form-panel"><div class="panel-header"><div><h2>Add a product</h2><p>New products can be used for code batches.</p></div></div><form method="post" class="form-stack"><?= csrf_input() ?><input type="hidden" name="action" value="create"><label>Product name<input name="name" required maxlength="120" placeholder="Classic Tea Box"></label><label>SKU<input name="sku" required maxlength="40" pattern="[A-Za-z0-9_-]{2,40}" placeholder="TEA-CLASSIC"></label><label>Points per box<input type="number" name="points_value" min="1" max="10000" required value="10"></label><label>Description<textarea name="description" rows="3" maxlength="500" placeholder="Short product description"></textarea></label><button class="btn btn-primary" type="submit">Add product</button></form></section></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
