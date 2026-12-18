<?php
/**
 * CLOTHING STORE — PIN CODE LOOKUP
 *
 * GET ?pin=324007 returns the city and state for the checkout form, from the
 * free India Post data at pincodeapi.pages.dev. The form stays editable, so if
 * that service is slow or down the shopper simply types them in.
 *
 * Replies: {found:true, city, state} | {found:false, invalid:true} for a PIN
 * that does not exist | {found:false} when the lookup could not be made.
 */

require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');

$pin = (string)($_GET['pin'] ?? '');
if (!preg_match('/^[1-9]\d{5}$/', $pin)) {
    echo json_encode(['found' => false, 'invalid' => true]);
    exit;
}

// Repeat lookups in a session are answered from memory
$cached = $_SESSION['pincode_lookups'][$pin] ?? null;
if ($cached) {
    echo json_encode($cached);
    exit;
}
session_write_close();

$curl = curl_init('https://pincodeapi.pages.dev/pincode/' . $pin);
curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5]);
$body   = curl_exec($curl);
$status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);

if ($status === 404) {
    echo json_encode(['found' => false, 'invalid' => true]);
    exit;
}

$offices = json_decode((string)$body, true)['postOffices'] ?? null;
if ($status !== 200 || !is_array($offices) || !$offices) {
    echo json_encode(['found' => false]);
    exit;
}

$title = function ($text) {
    return ucwords(strtolower(trim((string)$text)));
};

// Prefer the office that delivers. Metro PINs sit in a suburban district
// (Gumanpura is in Medchal Malkajgiri), so use the city region when there is one.
$office = $offices[0];
foreach ($offices as $candidate) {
    if (($candidate['delivery'] ?? '') === 'Delivery') {
        $office = $candidate;
        break;
    }
}
$city = preg_match('/^(.+?) City Region$/i', (string)($office['regionname'] ?? ''), $m) ? $m[1] : ($office['district'] ?? '');
$state = preg_replace('/^the\s+/i', '', trim((string)($office['statename'] ?? '')));

$reply = ['found' => true, 'city' => $title($city), 'state' => $title($state)];

session_start();
$_SESSION['pincode_lookups'][$pin] = $reply;
echo json_encode($reply);
