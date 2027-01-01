<?php

/**
 * Creates (or resets) the demo accounts "iqbolshoh" and "user".
 *
 * The password is taken from the DEMO_PASSWORD environment variable; when it
 * is not set a random one is generated and printed once.
 *
 * Usage: php bin/seed-demo.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../config.php';

$password = getenv('DEMO_PASSWORD') ?: bin2hex(random_bytes(6));
$db = new Database();
$hash = $db->hashPassword($password);

$accounts = [
    ['Iqbolshoh', 'Ilhomjonov', 'iqbolshoh@example.com', 'iqbolshoh'],
    ['Demo', 'User', 'user@example.com', 'user'],
];

foreach ($accounts as [$first, $last, $email, $username]) {
    if ($db->select('users', 'id', 'username = ?', [$username], 's')) {
        $db->update('users', ['password' => $hash], 'username = ?', [$username], 's');
        echo "Reset password of {$username}\n";
        continue;
    }

    $db->insert('users', [
        'first_name' => $first,
        'last_name' => $last,
        'email' => $email,
        'username' => $username,
        'password' => $hash,
    ]);
    echo "Created {$username}\n";
}

if (!getenv('DEMO_PASSWORD')) {
    echo "Demo password: {$password}\n";
}
