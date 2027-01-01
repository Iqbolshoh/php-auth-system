<?php

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$query = new Database();
$response = ['exists' => false];

$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$username = strtolower(trim((string) ($_POST['username'] ?? '')));

if ($email !== '' && $query->select('users', 'id', 'email = ?', [$email], 's')) {
    $response['exists'] = true;
}

if ($username !== '' && $query->select('users', 'id', 'username = ?', [$username], 's')) {
    $response['exists'] = true;
}

echo json_encode($response);
