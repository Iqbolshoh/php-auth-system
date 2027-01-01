<?php

require_once __DIR__ . '/../includes/bootstrap.php';

if (is_logged_in()) {
    redirect('../');
}

$query = new Database();

$old = ['first_name' => '', 'last_name' => '', 'email' => '', 'username' => ''];
$errors = [];
$alert = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $_) {
        $old[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $old['email'] = strtolower($old['email']);
    $old['username'] = strtolower($old['username']);
    $password = (string) ($_POST['password'] ?? '');

    if (!csrf_valid()) {
        $alert = ['icon' => 'error', 'title' => 'Session expired', 'text' => 'Please reload the page and try again.'];
    } else {
        foreach (['first_name' => 'First name', 'last_name' => 'Last name'] as $field => $label) {
            $length = mb_strlen($old[$field]);
            if ($length < 1 || $length > 30) {
                $errors[$field] = "$label must be 1-30 characters long.";
            }
        }

        if (strlen($old['email']) > 100 || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email format is incorrect!';
        } elseif ($query->select('users', 'id', 'email = ?', [$old['email']], 's')) {
            $errors['email'] = 'This email exists!';
        }

        if (!preg_match('/^[a-z0-9_]{3,30}$/', $old['username'])) {
            $errors['username'] = 'Username must be 3-30 letters, numbers, or underscores!';
        } elseif ($query->select('users', 'id', 'username = ?', [$old['username']], 's')) {
            $errors['username'] = 'This username exists!';
        }

        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors['password'] = 'Password must be 8-72 characters long.';
        }

        if (!$errors) {
            try {
                $userId = $query->insert('users', [
                    'first_name' => $old['first_name'],
                    'last_name' => $old['last_name'],
                    'email' => $old['email'],
                    'username' => $old['username'],
                    'password' => $query->hashPassword($password),
                ]);

                login_user(['id' => $userId, 'username' => $old['username']]);
                $alert = ['icon' => 'success', 'title' => 'Registration successful', 'redirect' => '../'];
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() !== 1062) {
                    error_log('Signup failed: ' . $e->getMessage());
                }
                // 1062 = a parallel signup took the email or username first.
                $alert = ['icon' => 'error', 'title' => 'Oops...', 'text' => 'Registration failed. Please try again later.'];
            }
        }
    }
}

function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? e($errors[$field]) : '';
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="../favicon.ico">
    <title>Sign Up | PHP Auth System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../src/css/login_signup.css">
</head>

<body>
    <div class="form-container">
        <h1>Sign Up</h1>
        <form id="signupForm" method="post" action="" novalidate>
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="first_name">First Name</label>
                <input type="text" id="first_name" name="first_name" required maxlength="30"
                    autocomplete="given-name" value="<?= e($old['first_name']) ?>">
                <p class="field-error"><?= field_error($errors, 'first_name') ?></p>
            </div>
            <div class="form-group">
                <label for="last_name">Last Name</label>
                <input type="text" id="last_name" name="last_name" required maxlength="30"
                    autocomplete="family-name" value="<?= e($old['last_name']) ?>">
                <p class="field-error"><?= field_error($errors, 'last_name') ?></p>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required maxlength="100" autocomplete="email"
                    value="<?= e($old['email']) ?>">
                <p id="email-message" class="field-error"><?= field_error($errors, 'email') ?></p>
            </div>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required maxlength="30" autocomplete="username"
                    autocapitalize="none" value="<?= e($old['username']) ?>">
                <p id="username-message" class="field-error"><?= field_error($errors, 'username') ?></p>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-container">
                    <input type="password" id="password" name="password" required minlength="8" maxlength="72"
                        autocomplete="new-password">
                    <button type="button" id="toggle-password" class="password-toggle" aria-label="Show password"><i
                            class="fas fa-eye"></i></button>
                </div>
                <p id="password-message" class="field-error"><?= field_error($errors, 'password') ?></p>
            </div>
            <div class="form-group">
                <button type="submit" id="submit">Sign Up</button>
            </div>
        </form>
        <div class="text-center">
            <p>Already have an account? <a href="../login/">Login</a></p>
        </div>
    </div>

    <script src="../src/js/sweetalert2.js"></script>

    <script>
        const emailField = document.getElementById('email');
        const usernameField = document.getElementById('username');
        const passwordField = document.getElementById('password');
        const emailMessage = document.getElementById('email-message');
        const usernameMessage = document.getElementById('username-message');
        const passwordMessage = document.getElementById('password-message');

        const validEmail = (email) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email);
        const validUsername = (username) => /^[a-zA-Z0-9_]{3,30}$/.test(username);

        // Resolves to true when the value is free. Network errors count as free:
        // the server validates again on submit.
        async function isAvailable(field, value) {
            try {
                const response = await fetch('check_availability.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `${field}=${encodeURIComponent(value)}`
                });
                const data = await response.json();
                return !data.exists;
            } catch (error) {
                return true;
            }
        }

        async function checkEmail() {
            const email = emailField.value.trim();
            if (email === '') {
                emailMessage.textContent = '';
                return false;
            }
            if (!validEmail(email)) {
                emailMessage.textContent = 'Email format is incorrect!';
                return false;
            }
            const free = await isAvailable('email', email);
            if (emailField.value.trim() !== email) {
                return false; // A newer keystroke owns the message now.
            }
            emailMessage.textContent = free ? '' : 'This email exists!';
            return free;
        }

        async function checkUsername() {
            const username = usernameField.value.trim();
            if (username === '') {
                usernameMessage.textContent = '';
                return false;
            }
            if (!validUsername(username)) {
                usernameMessage.textContent = 'Username must be 3-30 letters, numbers, or underscores!';
                return false;
            }
            const free = await isAvailable('username', username);
            if (usernameField.value.trim() !== username) {
                return false; // A newer keystroke owns the message now.
            }
            usernameMessage.textContent = free ? '' : 'This username exists!';
            return free;
        }

        function checkPassword() {
            const length = passwordField.value.length;
            const ok = length >= 8 && length <= 72;
            passwordMessage.textContent = ok || length === 0 ? '' : 'Password must be 8-72 characters long.';
            return ok;
        }

        emailField.addEventListener('input', checkEmail);
        usernameField.addEventListener('input', checkUsername);
        passwordField.addEventListener('input', checkPassword);

        const form = document.getElementById('signupForm');
        let submitting = false;

        form.addEventListener('submit', async function (event) {
            if (submitting) {
                return;
            }
            event.preventDefault();

            const requiredFilled = ['first_name', 'last_name']
                .every((id) => document.getElementById(id).value.trim() !== '');
            const results = await Promise.all([checkEmail(), checkUsername()]);
            const passwordOk = checkPassword();

            if (!passwordOk && passwordField.value === '') {
                passwordMessage.textContent = 'Password must be 8-72 characters long.';
            }

            if (requiredFilled && results.every(Boolean) && passwordOk) {
                submitting = true;
                // The button id="submit" shadows form.submit, so call the prototype method.
                HTMLFormElement.prototype.submit.call(form);
            } else if (!requiredFilled) {
                Swal.fire({ icon: 'warning', title: 'Please fill in your first and last name.' });
            }
        });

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
