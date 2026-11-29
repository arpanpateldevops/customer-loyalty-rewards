<?php
require_once __DIR__ . '/../includes/bootstrap.php'; require_role('customer');
$pdo = db(); $userId = (int)current_user()['id']; $error = ''; $success = ''; $codeInput = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_exit(); $codeInput = strtoupper(trim((string)($_POST['code'] ?? '')));
    if (!valid_product_code($codeInput)) $error = 'Enter a valid code using 8–40 letters, numbers or hyphens.';
    else {
        $ipHash = client_ip_hash();
        $rate = $pdo->prepare('SELECT COUNT(*) FROM redemption_attempts WHERE (user_id = ? OR ip_hash = ?) AND created_at >= (NOW() - INTERVAL 15 MINUTE)');
        $rate->execute([$userId, $ipHash]);
        if ((int)$rate->fetchColumn() >= 10) $error = 'Too many code attempts. Please wait 15 minutes before trying again.';
        else {
            $codeHash = hash('sha256', $codeInput); $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('SELECT pc.id, pc.status, p.name AS product_name, pc.points_value FROM product_codes pc INNER JOIN products p ON p.id = pc.product_id WHERE pc.code_hash = ? FOR UPDATE');
                $stmt->execute([$codeHash]); $code = $stmt->fetch();
                if (!$code) throw new DomainException('This code was not recognised. Check the code printed on your product box.');
                if ($code['status'] !== 'unused') throw new DomainException('This code has already been used or is no longer active. Each box code works once.');
                if ((int)$code['points_value'] <= 0) throw new DomainException('This product is not currently eligible for points.');
                $update = $pdo->prepare("UPDATE product_codes SET status = 'redeemed', redeemed_by = ?, redeemed_at = NOW() WHERE id = ? AND status = 'unused'");
                $update->execute([$userId, $code['id']]);
                if ($update->rowCount() !== 1) throw new DomainException('This code has just been redeemed. Please check your points history.');
                $ledger = $pdo->prepare("INSERT INTO points_transactions (user_id, transaction_type, points_change, reference_type, reference_id, transaction_key, description) VALUES (?, 'earn', ?, 'product_code', ?, ?, ?)");
                $ledger->execute([$userId, (int)$code['points_value'], (int)$code['id'], 'code-' . $code['id'], 'Box code: ' . $code['product_name']]);
                audit($pdo, $userId, 'product_code_redeemed', 'product_code', (int)$code['id'], ['points' => (int)$code['points_value']]);
                $pdo->commit(); $success = 'Success! ' . number_format((int)$code['points_value']) . ' points have been added for ' . $code['product_name'] . '.'; $codeInput = '';
            } catch (DomainException $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $error = $ex->getMessage(); }
            catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $error = 'We could not redeem this code. Please try again or contact the factory owner.'; }
            $attempt = $pdo->prepare('INSERT INTO redemption_attempts (user_id, ip_hash, code_hash, success) VALUES (?, ?, ?, ?)');
            $attempt->execute([$userId, $ipHash, $codeHash, $success !== '' ? 1 : 0]);
        }
    }
}
$balance = points_balance($pdo, $userId); $pageTitle = 'Add points'; require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">TURN BOXES INTO BENEFITS</div><h1>Redeem a product code</h1><p>Enter the unique code printed inside or on your product packaging.</p></div><div class="balance-pill"><small>YOUR BALANCE</small><strong><?= number_format($balance) ?> pts</strong></div></div>
<div class="redeem-layout"><section class="panel redeem-panel"><div class="redeem-illustration"><div class="box-graphic"><span>LOYALTY</span><strong>✦</strong><small>INSIDE EVERY BOX</small></div><div class="sparkle s1">✦</div><div class="sparkle s2">✧</div></div><h2>Enter your box code</h2><p class="muted">Codes are single-use. Once accepted, points are added to your balance immediately.</p>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?><?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<form method="post" class="form-stack" novalidate><?= csrf_input() ?><label>Unique product code<input class="code-input" type="text" name="code" value="<?= e($codeInput) ?>" placeholder="e.g. DEMO-TEA-0001" minlength="8" maxlength="40" pattern="[A-Za-z0-9-]{8,40}" autocomplete="off" required></label><small class="field-hint">Use letters, numbers and hyphens only. The code is not case-sensitive.</small><button class="btn btn-primary btn-block" type="submit">Verify code & add points →</button></form><div class="security-note"><span>◈</span><p><strong>Protected redemption</strong><br>Each code is securely verified and can only be redeemed once.</p></div></section><aside class="panel redeem-help"><h3>Where can I find my code?</h3><div class="help-step"><span>1</span><p>Open your product box and check the inside flap, insert or label.</p></div><div class="help-step"><span>2</span><p>Look for a code labelled “Loyalty Code” or “Reward Code”.</p></div><div class="help-step"><span>3</span><p>Type the full code here, including any hyphens.</p></div><div class="help-callout"><strong>Something not working?</strong><p>Check that you have not entered spaces. A code already redeemed by another account cannot be used again.</p></div></aside></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
