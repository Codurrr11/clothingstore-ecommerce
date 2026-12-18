<?php
if (!function_exists('require_admin_login')) { http_response_code(404); exit; }
require_once __DIR__ . '/refund-crypto.php';

function rk_mobile_preferred_bank(PDO $pdo, int $customerId): ?string {
    $query = $pdo->prepare("SELECT d.details FROM customer_refund_details d JOIN customer_refund_preferences p USING (customer_id)
        WHERE d.customer_id = ? AND d.method = 'bank' AND p.method = 'bank'");
    $query->execute([$customerId]);
    return $query->fetchColumn() ?: null;
}

function rk_mobile_admin_bank_refund(PDO $pdo, int $orderId, int $adminId, string $action, array $request): string {
    if ($adminId <= 0) throw new RuntimeException('Sign in to manage bank refunds.');
    $pdo->beginTransaction();
    try {
        $lookup = $pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
        $lookup->execute([$orderId]);
        $order = $lookup->fetch(PDO::FETCH_ASSOC);
        if (!$order || !$order['customer_id']) throw new RuntimeException('A customer account is required for a bank refund.');

        if ($action === 'reserve_bank_refund') {
            $rawAmount = trim((string)($request['amount'] ?? ''));
            $note = trim((string)($request['note'] ?? ''));
            if (!preg_match('/^[0-9]{1,7}(?:\.[0-9]{1,2})?$/D', $rawAmount) || $note === '' || mb_strlen($note) > 255) {
                throw new RuntimeException('Enter a valid refund amount and reason.');
            }
            $amount = (int)round((float)$rawAmount * 100);
            $summary = rk_refund_summary($pdo, $order);
            if ($summary['other_method'] !== 'cod' || $amount <= 0 || $amount > $summary['other_refundable']) {
                throw new RuntimeException('This amount is unavailable for a bank refund.');
            }
            $customerId = (int)$order['customer_id'];
            $destination = rk_mobile_preferred_bank($pdo, $customerId);
            if (!$destination) throw new RuntimeException('The customer must select their saved bank account for refunds.');
            rk_mobile_decrypt_destination($destination, $customerId, 'bank');
            $refundId = 'BANK-' . bin2hex(random_bytes(16));
            $pdo->prepare("INSERT INTO order_refunds (order_id, method, amount_paise, refund_id, status, status_message, note, admin_id)
                VALUES (?, 'bank', ?, ?, 'PENDING', 'Awaiting manual bank transfer', ?, ?)")
                ->execute([$orderId, $amount, $refundId, $note, $adminId]);
            $pdo->prepare('INSERT INTO order_bank_refund_details (refund_id, destination) VALUES (?, ?)')
                ->execute([(int)$pdo->lastInsertId(), $destination]);
            $message = 'Bank refund reserved. Complete the transfer at the bank and record its reference here.';
        } else {
            $id = filter_var($request['refund_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $lookup = $pdo->prepare("SELECT status FROM order_refunds WHERE order_id = ? AND id = ? AND method = 'bank' FOR UPDATE");
            $lookup->execute([$orderId, $id]);
            if ($lookup->fetchColumn() !== 'PENDING') throw new RuntimeException('This bank refund is no longer pending.');
            if ($action === 'complete_bank_refund') {
                $reference = strtoupper(trim((string)($request['transfer_reference'] ?? '')));
                if (!preg_match('/^[A-Z0-9-]{6,64}$/D', $reference)) throw new RuntimeException('Enter a valid bank transfer reference.');
                try {
                    $pdo->prepare('UPDATE order_bank_refund_details SET destination = NULL, transfer_reference = ? WHERE refund_id = ?')->execute([$reference, $id]);
                } catch (PDOException $error) {
                    if ($error->getCode() === '23000') throw new RuntimeException('That bank transfer reference has already been recorded.');
                    throw $error;
                }
                $status = 'SUCCESS';
                $message = 'Completed bank transfer recorded.';
            } else {
                if (($request['no_transfer'] ?? '') !== '1') throw new RuntimeException('Confirm that no bank transfer was made.');
                $pdo->prepare('UPDATE order_bank_refund_details SET destination = NULL WHERE refund_id = ?')->execute([$id]);
                $status = 'CANCELLED';
                $message = 'Bank refund reservation cancelled.';
            }
            $pdo->prepare('UPDATE order_refunds SET status = ?, status_message = ? WHERE id = ?')->execute([$status, $message, $id]);
            rk_refund_finalise($pdo, $orderId);
        }
        $pdo->commit();
        return $message;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

function rk_mobile_admin_bank_panel(PDO $pdo, array $order, array $summary, string $csrf): void {
    $customerId = (int)$order['customer_id'];
    if (!$customerId) return;
    try {
        $preferred = $summary['other_method'] === 'cod' && $summary['other_refundable'] > 0 && rk_mobile_preferred_bank($pdo, $customerId);
        $stmt = $pdo->prepare("SELECT r.id, r.amount_paise, b.destination, b.transfer_reference FROM order_refunds r
            JOIN order_bank_refund_details b ON b.refund_id = r.id WHERE r.order_id = ? AND r.method = 'bank' AND r.status IN ('PENDING', 'SUCCESS')");
        $stmt->execute([(int)$order['id']]);
        $bankRefunds = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $error) {
        if ($error->getCode() === '42S02') return;
        throw $error;
    }
    if (!$preferred && !$bankRefunds) return;
    $target = 'order-details?id=' . (int)$order['id'] . '#refunds';
    $token = htmlspecialchars($csrf);
    ?>
    <details class="rk-refund-form">
        <summary>Bank refunds</summary>
        <?php if ($preferred): ?>
            <p>The customer selected their saved bank account for refunds.</p>
            <form method="post" action="<?= $target ?>" class="rk-refund-form">
                <input type="hidden" name="csrf_token" value="<?= $token ?>">
                <input type="hidden" name="action" value="reserve_bank_refund">
                <label class="admin-form-label">Amount (₹)
                    <input class="admin-form-input" name="amount" type="number" min="0.01" max="<?= number_format($summary['other_refundable'] / 100, 2, '.', '') ?>" step="0.01" required>
                </label>
                <label class="admin-form-label">Reason
                    <input class="admin-form-input" name="note" maxlength="255" required>
                </label>
                <button class="admin-btn admin-btn--secondary" type="submit">Reserve bank refund</button>
            </form>
        <?php endif; ?>
        <?php foreach ($bankRefunds as $refund): ?>
            <?php if ($refund['transfer_reference']): ?>
                <p>₹<?= rk_wallet_money((int)$refund['amount_paise']) ?> · Bank reference <?= htmlspecialchars($refund['transfer_reference']) ?></p>
                <?php continue; ?>
            <?php endif; ?>
            <?php try { $bank = rk_mobile_decrypt_destination($refund['destination'], $customerId, 'bank'); }
            catch (Throwable $error) { ?><p>Saved bank details are unavailable for this reservation.</p><?php $bank = null; } ?>
            <details class="rk-refund-row">
                <summary>Pending bank transfer · ₹<?= rk_wallet_money((int)$refund['amount_paise']) ?></summary>
                <?php if ($bank): ?>
                    <p><?= htmlspecialchars($bank['name']) ?> · <?= htmlspecialchars($bank['account']) ?> · IFSC <?= htmlspecialchars($bank['ifsc']) ?></p>
                <?php endif; ?>
                <form method="post" action="<?= $target ?>" class="rk-refund-form">
                    <input type="hidden" name="csrf_token" value="<?= $token ?>">
                    <input type="hidden" name="refund_id" value="<?= (int)$refund['id'] ?>">
                    <label class="admin-form-label">Reference from the completed transfer
                        <input class="admin-form-input" name="transfer_reference" minlength="6" maxlength="64" required>
                    </label>
                    <button class="admin-btn admin-btn--secondary" name="action" value="complete_bank_refund" type="submit">Record completed transfer</button>
                </form>
                <form method="post" action="<?= $target ?>" class="rk-refund-form">
                    <input type="hidden" name="csrf_token" value="<?= $token ?>">
                    <input type="hidden" name="refund_id" value="<?= (int)$refund['id'] ?>">
                    <label class="rk-check"><input type="checkbox" name="no_transfer" value="1" required> No transfer was made</label>
                    <button class="admin-btn admin-btn--secondary" name="action" value="cancel_bank_refund" type="submit">Cancel reservation</button>
                </form>
            </details>
        <?php endforeach; ?>
    </details>
    <?php
}
