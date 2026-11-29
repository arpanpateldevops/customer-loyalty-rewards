<?php
require_once __DIR__ . '/../includes/bootstrap.php'; require_role('admin');
$pdo = db(); $error = ''; $generatedCodes = $_SESSION['generated_codes_once'] ?? []; unset($_SESSION['generated_codes_once']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 verify_csrf_or_exit();
 if ((string)($_POST['action'] ?? '') === 'revoke') {
  $revokeId = filter_var($_POST['code_id'] ?? null, FILTER_VALIDATE_INT);
  if ($revokeId && $revokeId > 0) {
   $revoke = $pdo->prepare("UPDATE product_codes SET status = 'revoked' WHERE id = ? AND status = 'unused'");
   $revoke->execute([$revokeId]);
   if ($revoke->rowCount() === 1) { audit($pdo, (int)current_user()['id'], 'product_code_revoked', 'product_code', $revokeId); flash('success', 'Unused code revoked.'); }
   else flash('error', 'Only an unused code can be revoked.');
  } else flash('error', 'Invalid product code record.');
  redirect('admin/codes.php');
 }
 $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT); $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
 if (!$productId || $productId < 1) $error = 'Select a valid product.'; elseif (!$quantity || $quantity < 1 || $quantity > 100) $error = 'Generate between 1 and 100 codes per batch.';
 else {
  $st = $pdo->prepare('SELECT id, name, points_value FROM products WHERE id = ? AND is_active = 1'); $st->execute([$productId]); $product = $st->fetch();
  if (!$product) $error = 'The selected product is not active.';
  else {
   $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $pdo->beginTransaction();
   try {
    $insert = $pdo->prepare("INSERT INTO product_codes (product_id, points_value, code_hash, code_hint, status, generated_by) VALUES (?, ?, ?, ?, 'unused', ?)");
    for ($i = 0; $i < $quantity; $i++) {
     $raw = 'LL-' . implode('-', [random_group($alphabet, 4), random_group($alphabet, 4), random_group($alphabet, 4), random_group($alphabet, 4)]);
     $insert->execute([$productId, (int)$product['points_value'], hash('sha256', $raw), substr($raw, -4), (int)current_user()['id']]); $generatedCodes[] = $raw;
    }
    audit($pdo, (int)current_user()['id'], 'product_codes_generated', 'product', $productId, ['quantity' => $quantity]); $pdo->commit();
    $_SESSION['generated_codes_once'] = $generatedCodes;
    flash('success', number_format($quantity) . ' secure product codes generated. Copy or print them before leaving this page.');
    redirect('admin/codes.php');
   } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $generatedCodes = []; $error = 'Code generation failed. No codes were saved; please try again.'; }
  }
 }
}
function random_group(string $alphabet, int $length): string { $out = ''; $max = strlen($alphabet) - 1; for ($i = 0; $i < $length; $i++) $out .= $alphabet[random_int(0, $max)]; return $out; }
$products = $pdo->query('SELECT id, name, sku, points_value FROM products WHERE is_active = 1 ORDER BY name')->fetchAll();
$codes = $pdo->query('SELECT pc.id, pc.code_hint, pc.status, pc.created_at, p.name AS product_name, u.name AS generated_by FROM product_codes pc JOIN products p ON p.id = pc.product_id LEFT JOIN users u ON u.id = pc.generated_by ORDER BY pc.id DESC LIMIT 30')->fetchAll();
$pageTitle = 'Product codes'; require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">ANTI-FRAUD CONTROLS</div><h1>Product codes</h1><p>Generate one-time codes to print inside product boxes.</p></div></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($generatedCodes): ?><section class="panel generated-panel"><div class="panel-header"><div><h2>Codes generated successfully</h2><p>Copy or print these now. The full codes are shown only once and are not stored in plain text.</p></div><button class="btn btn-sm btn-outline" type="button" data-copy-target="generated-code-list">Copy all</button></div><div id="generated-code-list" class="generated-codes"><?php foreach ($generatedCodes as $c): ?><code><?= e($c) ?></code><?php endforeach; ?></div><div class="alert alert-warning">Keep this list secure until the codes are printed on their corresponding product boxes. Do not reuse or publish unused codes.</div></section><?php endif; ?>
<div class="admin-two-col"><section class="panel form-panel"><div class="panel-header"><div><h2>Generate a batch</h2><p>Unique, random and single-use.</p></div></div><form method="post" class="form-stack"><?= csrf_input() ?><label>Product<select name="product_id" required><option value="">Choose a product</option><?php foreach ($products as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?> · <?= (int)$p['points_value'] ?> pts</option><?php endforeach; ?></select></label><label>Number of codes<input type="number" name="quantity" min="1" max="100" value="10" required></label><button class="btn btn-primary" type="submit" <?= !$products ? 'disabled' : '' ?>>Generate secure codes →</button></form><div class="security-note"><span>◈</span><p><strong>Security detail</strong><br>Only SHA-256 hashes are stored. The original random code is displayed once after generation.</p></div></section>
<section class="panel"><div class="panel-header"><div><h2>Recent code batches</h2><p>Latest 30 codes (masked)</p></div></div><div class="table-wrap"><table><thead><tr><th>Product / code</th><th>Created</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach ($codes as $c): ?><tr><td><strong><?= e($c['product_name']) ?></strong><small class="table-sub">••••-<?= e($c['code_hint']) ?> · #<?= (int)$c['id'] ?></small></td><td><?= e(format_datetime($c['created_at'])) ?></td><td><span class="status status-<?= e($c['status']) ?>"><?= e(ucfirst($c['status'])) ?></span></td><td><?php if ($c['status'] === 'unused'): ?><form method="post" data-confirm="Revoke this unused code? It can no longer be redeemed."><?= csrf_input() ?><input type="hidden" name="action" value="revoke"><input type="hidden" name="code_id" value="<?= (int)$c['id'] ?>"><button class="table-action red" type="submit">Revoke</button></form><?php else: ?><span class="muted">—</span><?php endif; ?></td></tr><?php endforeach; ?><?php if (!$codes): ?><tr><td colspan="4" class="empty-cell">No codes generated yet.</td></tr><?php endif; ?></tbody></table></div></section></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
