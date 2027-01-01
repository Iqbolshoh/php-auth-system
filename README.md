# 🔐 PHP Auth System

A small, dependency-free user authentication system in plain **PHP** and **MySQL**: sign up, log in, an optional "remember me" cookie, a protected dashboard and logout. No framework, no Composer — a readable reference for how the pieces of a login flow fit together securely.

![Login page](docs/screenshots/desktop-login.webp)

## ✨ Features

- 📝 **Sign up** with first name, last name, email, username and password, validated in the browser **and** on the server
- ⚡ **Live availability check** for email and username while you type (`signup/check_availability.php`)
- 🔑 **Log in** with username + password; usernames are case-insensitive
- 🍪 **Remember me (30 days)**, opt-in, using single-use `selector:validator` tokens — only a SHA-256 hash of the validator is stored, the token rotates on every use, and a wrong validator revokes all of that user's tokens
- 🛡️ **Password hashing** with `password_hash()` / `password_verify()` (bcrypt), rehashed automatically when PHP's default algorithm changes
- 🧱 **CSRF tokens** on login, sign up and logout (logout is a POST form)
- 🚦 **Login throttling**: 5 failed attempts for a username from one IP lock it for 15 minutes
- 🔒 **Session hardening**: session id regenerated on login, strict session mode, `HttpOnly` + `SameSite=Lax` cookies (`Secure` on HTTPS), `X-Frame-Options`, `X-Content-Type-Options` and `Referrer-Policy` headers
- 🧼 **XSS-safe output**: values are stored as typed and escaped when rendered
- 💬 Friendly alerts with SweetAlert2, password show/hide toggle, responsive layout

## 📸 Screenshots

| Desktop | Mobile |
|---|---|
| ![Login](docs/screenshots/desktop-login.webp) | ![Login](docs/screenshots/mobile-login.webp) |
| ![Wrong password](docs/screenshots/desktop-login-error.webp) | ![Wrong password](docs/screenshots/mobile-login-error.webp) |
| ![Sign up](docs/screenshots/desktop-signup.webp) | ![Sign up](docs/screenshots/mobile-signup.webp) |
| ![Live validation](docs/screenshots/desktop-signup-validation.webp) | ![Live validation](docs/screenshots/mobile-signup-validation.webp) |
| ![Registration successful](docs/screenshots/desktop-signup-success.webp) | ![Registration successful](docs/screenshots/mobile-signup-success.webp) |
| ![Dashboard](docs/screenshots/desktop-dashboard.webp) | ![Dashboard](docs/screenshots/mobile-dashboard.webp) |

## 🚀 Getting started

**Requirements:** PHP 8.1+ with the `mysqli` extension (developed and tested on PHP 8.5) and MySQL (tested on MySQL 8.4) or MariaDB.

```bash
git clone https://github.com/Iqbolshoh/php-auth-system.git
cd php-auth-system

# 1. Create a database and import the schema
mysql -u root -p -e "CREATE DATABASE auth CHARACTER SET utf8mb4"
mysql -u root -p auth < database.sql

# 2. Point the app at it (or create config.local.php, see below)
export DB_HOST=localhost DB_USERNAME=root DB_PASSWORD=secret DB_NAME=auth

# 3. Optional: create the demo accounts "iqbolshoh" and "user"
DEMO_PASSWORD='choose-a-password' php bin/seed-demo.php

# 4. Run it
php -S localhost:8000
```

Open <http://localhost:8000> — you are redirected to the login page.

### ⚙️ Configuration

`config.php` reads `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD` and `DB_NAME` from the environment (defaults: `localhost`, `root`, empty password, `auth`). On shared hosting you can instead create a git-ignored `config.local.php` next to it:

```php
<?php
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'auth_user');
define('DB_PASSWORD', 'secret');
define('DB_NAME', 'auth');
```

### 👤 Demo accounts

`php bin/seed-demo.php` creates (or resets the password of) two accounts, **`iqbolshoh`** and **`user`**. The password is `DEMO_PASSWORD` if set; otherwise a random one is generated and printed once. The script only runs from the command line.

> Upgrading from an older version? Passwords used to be stored as HMAC-SHA256 with a fixed key. Those hashes no longer verify, so re-run the seeder or ask users to sign up again.

## 🗂️ Project structure

```
php-auth-system/
├── index.php                     # Protected dashboard (name, username, join date, logout)
├── config.php                    # DB settings + small mysqli wrapper (prepared statements)
├── database.sql                  # Schema: users, user_tokens, login_attempts
├── includes/bootstrap.php        # Session, CSRF, escaping, remember-me, throttling
├── login/index.php               # Login form + remember-me checkbox
├── signup/index.php              # Sign-up form with server-side validation
├── signup/check_availability.php # JSON: is this email/username taken?
├── logout/index.php              # POST-only logout, clears session and token
├── bin/seed-demo.php             # CLI: create demo accounts
└── src/                          # CSS, SweetAlert2, images
```

## 🗄️ Database

| Table | Purpose |
|---|---|
| `users` | Accounts: names, unique email and username, bcrypt password hash, timestamps |
| `user_tokens` | Remember-me tokens: `selector`, SHA-256 `validator_hash`, `expires_at`; deleted with the user |
| `login_attempts` | Failed logins per username + IP, used for the 15-minute lock |

## 🖥️ Technologies

![PHP](https://img.shields.io/badge/PHP-8.1+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)

SweetAlert2 11 (bundled in `src/js`) and Font Awesome 6 (CDN) for the UI.

## 📜 License

Released under the [MIT License](LICENSE).

## 🤝 Contributing

Issues and pull requests are welcome. Please keep the project dependency-free and explain the security reasoning behind any change to the auth flow.

## 📬 Connect with Me

💬 I love meeting new people and talking about tech, business and creative ideas. You can reach me here:

<div align="center">
  <table>
    <tr>
      <td>
        <a href="https://iqbolshoh.uz" target="_blank">
          <img src="https://img.icons8.com/color/48/domain.png" height="40" width="40" alt="Website" title="Website" />
        </a>
      </td>
      <td>
        <a href="mailto:iilhomjonov777@gmail.com" target="_blank">
          <img src="https://raw.githubusercontent.com/gayanvoice/github-active-users-monitor/master/public/images/icons/gmail.svg" height="40" width="40" alt="Email" title="Email" />
        </a>
      </td>
      <td>
        <a href="https://github.com/iqbolshoh" target="_blank">
          <img src="https://raw.githubusercontent.com/rahuldkjain/github-profile-readme-generator/master/src/images/icons/Social/github.svg" height="40" width="40" alt="GitHub" title="GitHub" />
        </a>
      </td>
      <td>
        <a href="https://linkedin.com/in/iqbolshoh" target="_blank">
          <img src="https://raw.githubusercontent.com/gayanvoice/github-active-users-monitor/master/public/images/icons/linkedin.svg" height="40" width="40" alt="LinkedIn" title="LinkedIn" />
        </a>
      </td>
      <td>
        <a href="https://t.me/+998997799333" target="_blank">
          <img src="https://raw.githubusercontent.com/gayanvoice/github-active-users-monitor/master/public/images/icons/telegram.svg" height="40" width="40" alt="Telegram" title="Telegram" />
        </a>
      </td>
      <td>
        <a href="https://wa.me/998997799333" target="_blank">
          <img src="https://raw.githubusercontent.com/gayanvoice/github-active-users-monitor/master/public/images/icons/whatsapp.svg" height="40" width="40" alt="WhatsApp" title="WhatsApp" />
        </a>
      </td>
      <td>
        <a href="https://instagram.com/iqbolshoh.dev" target="_blank">
          <img src="https://raw.githubusercontent.com/rahuldkjain/github-profile-readme-generator/master/src/images/icons/Social/instagram.svg" height="40" width="40" alt="Instagram" title="Instagram" />
        </a>
      </td>
      <td>
        <a href="https://x.com/iqbolshoh_dev" target="_blank">
          <img src="https://img.shields.io/badge/X-000000?style=for-the-badge&logo=x&logoColor=white" height="40" width="40" alt="X" title="X (Twitter)" />
        </a>
      </td>
      <td>
        <a href="https://www.youtube.com/@iqbolshoh_dev" target="_blank">
          <img src="https://raw.githubusercontent.com/rahuldkjain/github-profile-readme-generator/master/src/images/icons/Social/youtube.svg" height="40" width="40" alt="YouTube" title="YouTube" />
        </a>
      </td>
    </tr>
  </table>
</div>
