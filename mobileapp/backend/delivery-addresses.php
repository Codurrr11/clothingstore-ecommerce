<?php
if (!function_exists('rk_mobile_reply')) { http_response_code(404); exit; }

$saved = $pdo->prepare('SELECT id, tag, name, phone, street, city, state, pincode, is_default FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id DESC');
$saved->execute([$customerId]);
$previous = $pdo->prepare("SELECT CONCAT('order-', id) AS id, 'other' AS tag, customer_name AS name, customer_phone AS phone,
    shipping_street AS street, shipping_city AS city, shipping_state AS state, shipping_pincode AS pincode, 0 AS is_default
    FROM orders WHERE customer_id = ? ORDER BY created_at DESC, id DESC");
$previous->execute([$customerId]);

$unique = [];
foreach (array_merge($saved->fetchAll(PDO::FETCH_ASSOC), $previous->fetchAll(PDO::FETCH_ASSOC)) as $row) {
    if (!trim((string)$row['street']) || !preg_match('/^[1-9][0-9]{5}$/D', (string)$row['pincode'])) continue;
    $key = json_encode(array_map(static fn($field) => trim(preg_replace('/[\s,.;]+/u', ' ', mb_strtolower((string)$row[$field]))),
        ['street', 'city', 'state', 'pincode']), JSON_THROW_ON_ERROR);
    $label = strtolower((string)$row['tag']);
    $unique[$key] ??= [
        'id' => (string)$row['id'], 'label' => in_array($label, ['home', 'work', 'other'], true) ? $label : 'other',
        'fullName' => $row['name'], 'phone' => rk_normalise_mobile($row['phone']) ?: $row['phone'], 'line1' => $row['street'],
        'city' => $row['city'], 'state' => $row['state'], 'pincode' => $row['pincode'], 'isDefault' => (bool)$row['is_default'],
    ];
}
rk_mobile_reply(array_values($unique));
