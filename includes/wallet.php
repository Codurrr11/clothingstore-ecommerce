<?php
/** Wallet amounts are integer paise; every movement is recorded once. */

function rk_wallet_balance(PDO $p, int $cid, bool $lock = false): int {
    if ($lock) {
        if (!$p->inTransaction())
            throw new LogicException('Wallet lock requires transaction');
        $p->prepare('INSERT IGNORE INTO wallet_accounts(customer_id) VALUES(?)')->execute([$cid]);
    }

    $s = $p->prepare('SELECT balance_paise FROM wallet_accounts WHERE customer_id=?' . ($lock ? ' FOR UPDATE' : ''));
    $s->execute([$cid]);
    return (int)$s->fetchColumn();
}

function rk_wallet_move(PDO $p, int $cid, int $amount, string $kind, string $key, string $note, ?int $oid = null, ?int $aid = null): int {
    if (!$p->inTransaction())
        throw new LogicException('Wallet movement requires transaction');

    $balance = rk_wallet_balance($p, $cid, true);

    $s = $p->prepare('SELECT amount_paise,customer_id FROM wallet_ledger WHERE reference_key=?');
    $s->execute([$key]);
    $old = $s->fetch(PDO::FETCH_ASSOC);
    if ($old) {
        if ((int)$old['customer_id'] !== $cid || (int)$old['amount_paise'] !== $amount)
            throw new RuntimeException('Wallet reference mismatch');
        return $balance;
    }

    if ($amount === 0 || abs($amount) > 10000000000)
        throw new RuntimeException('Invalid wallet amount');

    $next = $balance + $amount;
    if ($next < 0)
        throw new RuntimeException('Wallet balance changed. Reload checkout and try again.');

    $p->prepare('UPDATE wallet_accounts SET balance_paise=? WHERE customer_id=?')->execute([$next, $cid]);
    $p->prepare('INSERT INTO wallet_ledger(customer_id,amount_paise,balance_paise,kind,reference_key,note,order_id,admin_id) VALUES(?,?,?,?,?,?,?,?)')->execute([$cid, $amount, $next, $kind, $key, $note, $oid, $aid]);
    return $next;
}

function rk_wallet_refund_order(PDO $p, int $oid): void {
    $s = $p->prepare('SELECT customer_id,wallet_paid_paise,wallet_refunded_paise,total_amount FROM orders WHERE id=? FOR UPDATE');
    $s->execute([$oid]);
    $o = $s->fetch(PDO::FETCH_ASSOC);
    if (!$o) return;

    $amount = (int)$o['wallet_paid_paise'] - (int)$o['wallet_refunded_paise'];
    if ($amount <= 0) return;

    rk_wallet_move($p, (int)$o['customer_id'], $amount, 'order_refund', 'refund:' . $oid, 'Wallet portion returned for cancelled/refunded order', $oid);
    $p->prepare('UPDATE orders SET wallet_refunded_paise=wallet_paid_paise WHERE id=?')->execute([$oid]);
    if ((int)$o['wallet_paid_paise'] === (int)round((float)$o['total_amount'] * 100))
        $p->prepare("UPDATE orders SET payment_status='refunded' WHERE id=?")->execute([$oid]);
}

function rk_wallet_due(array $order): float {
    return round(max(0, (int)round((float)$order['total_amount'] * 100) - (int)($order['wallet_paid_paise'] ?? 0)) / 100, 2);
}

function rk_wallet_money(int $paise): string {
    return number_format($paise / 100, 2);
}

function rk_wallet_order_has_ledger(PDO $p, int $oid): bool {
    $s = $p->prepare('SELECT COUNT(*) FROM wallet_ledger WHERE order_id=?');
    $s->execute([$oid]);
    return (bool)$s->fetchColumn();
}
