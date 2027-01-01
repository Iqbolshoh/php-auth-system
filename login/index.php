<?php

require_once __DIR__ . '/../includes/bootstrap.php';

if (is_logged_in()) {
    redirect('../');
}

$query = new Database();

if (login_from_remember_cookie($query)) {
    redirect('../');
}

$alert = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = strtolower(trim((string) ($_POST['username'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!csrf_valid()) {
        $alert = ['icon' => 'error', 'title' => 'Session expired', 'text' => 'Please reload the page and try again.'];
    } elseif (!preg_match('/^[a-z0-9_]{1,30}$/', $username) || $password === '') {
        $alert = ['icon' => 'error', 'title' => 'Incorrect information', 'text' => 'Login or password is incorrect'];
    } elseif (login_is_locked($query, $username)) {
        $alert = [
            'icon' => 'warning',
            'title' => 'Too many attempts',
            'text' => 'Please wait ' . LOGIN_LOCK_MINUTES . ' minutes before trying again.',
        ];
    } else {
        $rows = $query->select('users', 'id, username, password', 'username = ?', [$username], 's');

        if ($rows && $query->verifyPassword($password, $rows[0]['password'])) {
            $user = $rows[0];

            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $query->update('users', ['password' => $query->hashPassword($password)], 'id = ?', [$user['id']], 'i');
            }

            clear_login_failures($query, $username);
            login_user($user);

            if (!empty($_POST['remember'])) {
                issue_remember_token($query, (int) $user['id']);
            }

            $alert = ['icon' => 'success', 'title' => 'Login successful', 'redirect' => '../'];
        } else {
            record_login_failure($query, $username);
            $alert = ['icon' => 'error', 'title' => 'Incorrect information', 'text' => 'Login or password is incorrect'];
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../favicon.ico">
    <title>Login | PHP Auth System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../src/css/login_signup.css">
</head>

<body>
    <div class="form-container">

        <h1>Login</h1>

        <form method="post" action="" novalidate>
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required maxlength="30"
                    autocomplete="username" autocapitalize="none" value="<?= e($username) ?>">
                <small id="username-error" class="field-error"></small>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-container">
                    <input type="password" id="password" name="password" required maxlength="72"
                        autocomplete="current-password">
                    <button type="button" id="toggle-password" class="password-toggle" aria-label="Show password"><i
                            class="fas fa-eye"></i></button>
                </div>
            </div>
            <div class="form-group remember">
                <label><input type="checkbox" name="remember" value="1"> Remember me for 30 days</label>
            </div>
            <div class="form-group">
                <button type="submit" id="submit" disabled>Login</button>
            </div>
        </form>

        <div class="text-center">
            <p>Don't have an account? <a href="../signup/">Sign Up</a></p>
        </div>

    </div>

    <script src="../src/js/sweetalert2.js"></script>
    <script>
        const usernameField = document.getElementById('username');
        const passwordField = document.getElementById('password');
        const usernameError = document.getElementById('username-error');
        const submitButton = document.getElementById('submit');

        function validateForm() {
            const username = usernameField.value;
            const validUsername = username === '' || /^[a-zA-Z0-9_]+$/.test(username);

            usernameError.textContent = validUsername ? '' : 'Username can only contain letters, numbers, and underscores!';
            submitButton.disabled = !validUsername || username === '' || passwordField.value === '';
        }

        usernameField.addEventListener('input', validateForm);
        passwordField.addEventListener('input', validateForm);
        // Browsers may autofill without firing "input".
        window.addEventListener('load', () => setTimeout(validateForm, 100));
        validateForm();

        document.getElementById('toggle-password').addEventListener('click', function () {
            const toggleIcon = this.querySelector('i');
            const show = passwordField.type === 'password';

            passwordField.type = show ? 'text' : 'password';
            toggleIcon.classList.toggle('fa-eye', !show);
            toggleIcon.classList.toggle('fa-eye-slash', show);
            this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });

        const alertData = <?= json_encode($alert, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        if (alertData) {
            Swal.fire({
                position: 'top-end',
                icon: alertData.icon,
                title: alertData.title,
                text: alertData.text || '',
                showConfirmButton: !alertData.redirect,
                timer: alertData.redirect ? 1500 : undefined
            }).then(() => {
                if (alertData.redirect) {
                    window.location.href = alertData.redirect;
                }
            });
        }
    </script>
</body>

</html>
