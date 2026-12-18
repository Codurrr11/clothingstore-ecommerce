<?php
if (!function_exists('rk_mobile_reply')) { http_response_code(404); exit; }

$operation = $input['operation'] ?? '';
$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!in_array($operation, ['save', 'delete', 'default'], true) || ((!empty($input['id']) || $operation !== 'save') && !$id)) {
    rk_mobile_reply(['message' => 'Invalid address request.'], 422);
}

if ($operation === 'save') {
    $name = rk_mobile_string($input, 'fullName', 150);
    $phone = rk_normalise_mobile(rk_mobile_string($input, 'phone', 25));
    $street = rk_mobile_string($input, 'line1', 500);
    $city = rk_mobile_string($input, 'city', 100);
    $state = rk_mobile_string($input, 'state', 100);
    $pin = rk_mobile_string($input, 'pincode', 7);
    $tag = $input['label'] ?? '';
    if (!$name || !$phone || !$street || !$city || !$state || !preg_match('/^\d{6}$/D', $pin) || !in_array($tag, ['home', 'work', 'other'], true)) {
        rk_mobile_reply(['message' => 'Check the delivery address and try again.'], 422);
    }
}

$pdo->beginTransaction();
try {
    $lock = $pdo->prepare('SELECT id FROM customers WHERE id = ? FOR UPDATE');
    $lock->execute([$customerId]);
    $query = $pdo->prepare('SELECT id, is_default FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id DESC FOR UPDATE');
    $query->execute([$customerId]);
    $addresses = array_column($query->fetchAll(PDO::FETCH_ASSOC), 'is_default', 'id');
    if ($id && !array_key_exists($id, $addresses)) {
        $pdo->rollBack();
        rk_mobile_reply(['message' => 'Address not found.'], 404);
    }
    if ($operation === 'delete') {
        $pdo->prepare('DELETE FROM customer_addresses WHERE id = ? AND customer_id = ?')->execute([$id, $customerId]);
        $default = !empty($addresses[$id]) ? array_key_first(array_diff_key($addresses, [$id => true])) : null;
    } elseif ($operation === 'default') {
        $default = $id;
    } else {
        $fields = [$tag, $name, $phone, $street, $city, $state, $pin];
        if ($id) {
            $pdo->prepare('UPDATE customer_addresses SET tag = ?, name = ?, phone = ?, street = ?, city = ?, state = ?, pincode = ? WHERE id = ? AND customer_id = ?')
                ->execute(array_merge($fields, [$id, $customerId]));
        } else {
            $pdo->prepare('INSERT INTO customer_addresses (tag, name, phone, street, city, state, pincode, customer_id, is_default) VALUES (?,?,?,?,?,?,?,?,0)')
                ->execute(array_merge($fields, [$customerId]));
            $id = (int)$pdo->lastInsertId();
        }
        $default = !empty($input['isDefault']) || !$addresses ? $id : null;
    }
    if ($default) {
        $pdo->prepare('UPDATE customer_addresses SET is_default = (id = ?) WHERE customer_id = ?')->execute([$default, $customerId]);
    }
    $pdo->commit();
    rk_mobile_reply(['success' => true]);
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $error;
}
