<?php
require_once __DIR__ . '/../includes/bootstrap.php'; require_role('admin');
$pdo = db(); $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 verify_csrf_or_exit(); $id = filter_var($_POST['redemption_id'] ?? null, FILTER_VALIDATE_INT); $action = (string)($_POST['action'] ?? '');
 if (!$id || !in_array($action, ['fulfill','reject'], true)) $error = 'Invalid reward request action.';
 else {
  try {
   $pdo->beginTransaction(); $stmt = $pdo->prepare('SELECT rr.*, r.name AS reward_name, r.stock FROM reward_redemptions rr JOIN rewards r ON r.id = rr.reward_id WHERE rr.id = ? FOR UPDATE'); $stmt->execute([$id]); $red = $stmt->fetch();
   if (!$red || $red['status'] !== 'pending') throw new DomainException('This request has already been processed or does not exist.');
   $newStatus = $action === 'fulfill' ? 'fulfilled' : 'rejected';
   $pdo->prepare('UPDATE reward_redemptions SET status = ?, processed_by = ?, processed_at = NOW() WHERE id = ? AND status = \'pending\'')->execute([$newStatus, (int)current_user()['id'], $id]);
   if ($action === 'reject') {
    $refund = $pdo->prepare("INSERT INTO points_transactions (user_id, transaction_type, points_change, reference_type, reference_id, transaction_key, description, created_by) VALUES (?, 'refund', ?, 'reward_redemption', ?, ?, ?, ?)");
    $refund->execute([(int)$red['user_id'], (int)$red['points_spent'], $id, 'refund-' . $id, 'Refund: ' . $red['reward_name'], (int)current_user()['id']]);
    if ($red['stock'] !== null) $pdo->prepare('UPDATE rewards SET stock = stock + 1 WHERE id = ?')->execute([(int)$red['reward_id']]);
   }
   audit($pdo, (int)current_user()['id'], 'reward_request_' . $newStatus, 'reward_redemption', $id); $pdo->commit(); flash('success', 'Reward request ' . $newStatus . '.'); redirect('admin/redemptions.php');
  } catch (DomainException $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $error = $ex->getMessage(); }
    catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $error = 'Could not process this request. Please inspect the database and retry.'; }
 }
}
$filter = (string)($_GET['status'] ?? 'all'); $allowed = ['all','pending','fulfilled','rejected']; if (!in_array($filter, $allowed, true)) $filter = 'all';
$sql = 'SELECT rr.id, rr.user_id, rr.points_spent, rr.status, rr.created_at, rr.processed_at, u.name AS customer, u.email, r.name AS reward FROM reward_redemptions rr JOIN users u ON u.id = rr.user_id JOIN rewards r ON r.id = rr.reward_id'; $stmt = $pdo->prepare($sql . ($filter === 'all' ? '' : ' WHERE rr.status = ?') . ' ORDER BY rr.id DESC LIMIT 200'); $stmt->execute($filter === 'all' ? [] : [$filter]); $rows = $stmt->fetchAll();
$pageTitle = 'Reward requests'; require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">FULFILMENT QUEUE</div><h1>Reward requests</h1><p>Approve fulfilment or reject a request with an automatic points refund.</p></div></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<section class="panel"><div class="panel-header"><div><h2>Redemption queue</h2><p><?= count($rows) ?> requests shown</p></div><div class="filter-pills"><?php foreach ($allowed as $f): ?><a class="filter-pill <?= $filter === $f ? 'selected' : '' ?>" href="?status=<?= e($f) ?>"><?= e(ucfirst($f)) ?></a><?php endforeach; ?></div></div><div class="table-wrap"><table><thead><tr><th>Customer / reward</th><th>Points</th><th>Requested</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['customer']) ?></strong><small class="table-sub"><?= e($r['email']) ?> · <?= e($r['reward']) ?></small></td><td><?= number_format((int)$r['points_spent']) ?></td><td><?= e(format_datetime($r['created_at'])) ?></td><td><span class="status status-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td><td><?php if ($r['status'] === 'pending'): ?><div class="action-inline"><form method="post" data-confirm="Mark this reward as fulfilled?"><?= csrf_input() ?><input type="hidden" name="redemption_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="fulfill"><button class="table-action green" type="submit">Fulfil</button></form><form method="post" data-confirm="Reject this request and refund the points?"><?= csrf_input() ?><input type="hidden" name="redemption_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="reject"><button class="table-action red" type="submit">Reject + refund</button></form></div><?php else: ?><span class="muted">Processed</span><?php endif; ?></td></tr><?php endforeach; ?><?php if (!$rows): ?><tr><td colspan="5" class="empty-cell">No reward requests in this view.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
