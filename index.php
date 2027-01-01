<?php

require_once __DIR__ . '/includes/bootstrap.php';

$query = new Database();

if (!is_logged_in() && !login_from_remember_cookie($query)) {
    redirect('./login/');
}

$rows = $query->select('users', 'first_name, last_name, username, created_at', 'id = ?', [$_SESSION['user_id']], 'i');

if (!$rows) {
    // The account was deleted while the session was alive.
    $_SESSION = [];
    session_destroy();
    redirect('./login/');
}

$user = $rows[0];
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="./favicon.ico">
    <title>Welcome, <?= e($user['first_name']) ?> | PHP Auth System</title>
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            font-family: Arial, sans-serif;
            background-color: #f0f2f5;
            margin: 0;
        }

        .container {
            text-align: center;
            padding: 20px 30px;
            margin: 20px;
            border: 1px solid #ddd;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.1);
        }

        h1 {
            color: #333;
            word-break: break-word;
        }

        .meta {
            color: #666;
            margin: 0;
        }

        .logout {
            margin-top: 20px;
            padding: 10px 20px;
            font-size: 16px;
            color: #fff;
            background-color: #007bff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .logout:hover {
            background-color: #0056b3;
        }
    </style>
</head>

<body>

    <div class="container">
        <h1>Hello, <?= e($user['first_name'] . ' ' . $user['last_name']) ?>!</h1>
        <p class="meta">@<?= e($user['username']) ?> &middot; member since <?= e(date('M j, Y', strtotime($user['created_at']))) ?></p>
        <form method="post" action="./logout/">
            <?= csrf_field() ?>
            <button type="submit" class="logout">Logout</button>
        </form>
    </div>

</body>

</html>
