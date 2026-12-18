<?php
// Public web app settings from the Clothing Store Firebase project.
$projectId = trim((string)getenv('RK_FIREBASE_PROJECT_ID'));
$apiKey = trim((string)getenv('RK_FIREBASE_API_KEY'));
$appId = trim((string)getenv('RK_FIREBASE_APP_ID'));
if ($projectId === '' && $apiKey === '' && $appId === '') {
    return [
        'apiKey' => 'AIzaSyBvknP1tHCwj6o9I1HmqW3m2aFo7aBZd74',
        'authDomain' => 'clothingstore-c0d33.firebaseapp.com',
        'projectId' => 'clothingstore-c0d33',
        'storageBucket' => 'clothingstore-c0d33.firebasestorage.app',
        'messagingSenderId' => '1093156627900',
        'appId' => '1:1093156627900:web:8ce1af7b0d45ae3c4db7b9',
        'measurementId' => 'G-96M3RH25ZQ',
    ];
}
if ($projectId === '' || $apiKey === '' || $appId === '') {
    return [];
}

return [
    'projectId' => $projectId,
    'apiKey' => $apiKey,
    'appId' => $appId,
    'authDomain' => getenv('RK_FIREBASE_AUTH_DOMAIN') ?: $projectId . '.firebaseapp.com',
];
