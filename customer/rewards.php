<?php
require_once __DIR__ . '/../includes/bootstrap.php'; require_role('customer');
$pdo = db(); $userId = (int)current_user()['id']; $error = ''; $balance = points_balance($pdo, $userId);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_exit(); $rewardId = filter_var($_POST['reward_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$rewardId || $rewardId < 1) $error = 'Select a valid reward.';
    else {
        try {
            $pdo->beginTransaction();
            $userLock = $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE'); $userLock->execute([$userId]);
            $rewardStmt = $pdo->prepare('SELECT id, name, points_cost, stock, is_active FROM rewards WHERE id = ? FOR UPDATE'); $rewardStmt->execute([$rewardId]); $reward = $rewardStmt->fetch();
            if (!$reward || !(int)$reward['is_active']) throw new DomainException('This reward is not available.');
            $balance = points_balance($pdo, $userId);
            if ($balance < (int)$reward['points_cost']) throw new DomainException('You do not have enough points for this reward.');
            if ($reward['stock'] !== null && (int)$reward['stock'] < 1) throw new DomainException('This reward is currently out of stock.');
            $insert = $pdo->prepare("INSERT INTO reward_redemptions (user_id, reward_id, points_spent, status) VALUES (?, ?, ?, 'pending')");
            $insert->execute([$userId, $rewardId, (int)$reward['points_cost']]); $redemptionId = (int)$pdo->lastInsertId();
            $ledger = $pdo->prepare("INSERT INTO points_transactions (user_id, transaction_type, points_change, reference_type, reference_id, transaction_key, description) VALUES (?, 'redeem', ?, 'reward_redemption', ?, ?, ?)");
            $ledger->execute([$userId, -((int)$reward['points_cost']), $redemptionId, 'reward-' . $redemptionId, 'Reward redeemed: ' . $reward['name']]);
            if ($reward['stock'] !== null) $pdo->prepare('UPDATE rewards SET stock = stock - 1 WHERE id = ? AND stock > 0')->execute([$rewardId]);
            audit($pdo, $userId, 'reward_requested', 'reward_redemption', $redemptionId, ['reward_id' => $rewardId, 'points' => (int)$reward['points_cost']]);
            $pdo->commit(); flash('success', 'Reward requested! The factory team will process your claim.'); redirect('customer/rewards.php');
        } catch (DomainException $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $error = $ex->getMessage(); }
        catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $error = 'We could not submit your reward request. Please try again.'; }
    }
}
$balance = points_balance($pdo, $userId); $stmt = $pdo->query('SELECT id, name, description, points_cost, stock FROM rewards WHERE is_active = 1 ORDER BY points_cost ASC'); $rewards = $stmt->fetchAll();
$pageTitle = 'Rewards catalogue'; require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">THE GOOD STUFF</div><h1>Choose your reward.</h1><p>Spend the points you have earned on something worth looking forward to.</p></div><div class="balance-pill"><small>AVAILABLE POINTS</small><strong><?= number_format($balance) ?> pts</strong></div></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<div class="reward-grid"><?php if (!$rewards): ?><div class="panel empty-state"><strong>No rewards available yet.</strong><p>Please check back soon.</p></div><?php endif; ?><?php foreach ($rewards as $i => $reward): $out = $reward['stock'] !== null && (int)$reward['stock'] < 1; ?><article class="reward-card-item"><div class="reward-art art-<?= $i % 4 ?>"><span><?= ['✦','◈','☕','✧'][$i % 4] ?></span><small>LOYALTYLOOP REWARD</small></div><div class="reward-info"><div class="reward-points"><?= number_format((int)$reward['points_cost']) ?> POINTS</div><h3><?= e($reward['name']) ?></h3><p><?= e($reward['description'] ?: 'A little thank-you for being a loyal customer.') ?></p><div class="reward-card-action"><span><?= $reward['stock'] === null ? 'Available' : ($out ? 'Out of stock' : (int)$reward['stock'] . ' left') ?></span><form method="post" data-confirm="Use <?= number_format((int)$reward['points_cost']) ?> points to request this reward?"><?= csrf_input() ?><input type="hidden" name="reward_id" value="<?= (int)$reward['id'] ?>"><button class="btn btn-sm <?= ($balance >= (int)$reward['points_cost'] && !$out) ? 'btn-primary' : 'btn-disabled' ?>" type="submit" <?= ($balance < (int)$reward['points_cost'] || $out) ? 'disabled' : '' ?>>Redeem →</button></form></div></div></article><?php endforeach; ?></div>
<div class="info-strip"><span>ⓘ</span><p>Reward requests are deducted from your balance immediately and sent to the factory team for fulfilment. If a request is rejected, the points are refunded automatically.</p></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
