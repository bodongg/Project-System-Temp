<?php
session_start();
require_once __DIR__ . '/../../app/config/database.php';

if (empty($_SESSION['site_user_id'])) {
  header('Location: /BarangaySystem/public/user/auth/login.php?err=' . urlencode('Please login first.'));
  exit;
}

$stmt = db()->prepare("
  SELECT id, account_id, full_name, username, email, status, created_at
  FROM site_users
  WHERE id = :id
  LIMIT 1
");
$stmt->execute(['id' => (int) $_SESSION['site_user_id']]);
$user = $stmt->fetch();

if (!$user) {
  session_unset();
  session_destroy();
  header('Location: /BarangaySystem/public/user/auth/login.php?err=' . urlencode('Session expired. Please login again.'));
  exit;
}

$profileError = '';
$profileSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $fullName = trim((string) ($_POST['full_name'] ?? ''));
  $username = trim((string) ($_POST['username'] ?? ''));
  $email = trim((string) ($_POST['email'] ?? ''));
  $newPassword = (string) ($_POST['new_password'] ?? '');
  $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
  $isChangingPassword = ($newPassword !== '' || $confirmPassword !== '');

  if ($fullName === '' || $username === '' || $email === '') {
    $profileError = 'Full name, username, and email are required.';
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $profileError = 'Email format is invalid.';
  } elseif ($isChangingPassword && ($newPassword === '' || $confirmPassword === '')) {
    $profileError = 'Please fill both New Password and Confirm New Password.';
  } elseif ($isChangingPassword && strlen($newPassword) < 6) {
    $profileError = 'New password must be at least 6 characters.';
  } elseif (
    $isChangingPassword &&
    (!preg_match('/[0-9]/', $newPassword) || !preg_match('/[^A-Za-z0-9]/', $newPassword))
  ) {
    $profileError = 'New password must include at least 1 number and 1 special character.';
  } elseif ($isChangingPassword && $newPassword !== $confirmPassword) {
    $profileError = 'New password and confirm password do not match.';
  } else {
    try {
      $dupCheck = db()->prepare("
        SELECT id
        FROM site_users
        WHERE (username = :username OR email = :email)
          AND id <> :id
        LIMIT 1
      ");
      $dupCheck->execute([
        'username' => $username,
        'email' => $email,
        'id' => (int) $user['id'],
      ]);

      if ($dupCheck->fetch()) {
        $profileError = 'Username or email is already used by another account.';
      } else {
        if ($isChangingPassword) {
          $updateStmt = db()->prepare("
            UPDATE site_users
            SET full_name = :full_name,
                username = :username,
                email = :email,
                password_hash = :password_hash
            WHERE id = :id
            LIMIT 1
          ");
          $updateStmt->execute([
            'full_name' => $fullName,
            'username' => $username,
            'email' => $email,
            'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id' => (int) $user['id'],
          ]);
        } else {
          $updateStmt = db()->prepare("
            UPDATE site_users
            SET full_name = :full_name,
                username = :username,
                email = :email
            WHERE id = :id
            LIMIT 1
          ");
          $updateStmt->execute([
            'full_name' => $fullName,
            'username' => $username,
            'email' => $email,
            'id' => (int) $user['id'],
          ]);
        }

        $_SESSION['site_user_name'] = $fullName;
        $_SESSION['site_username'] = $username;
        $profileSuccess = 'Profile updated successfully.';

        $refresh = db()->prepare("
          SELECT id, account_id, full_name, username, email, status, created_at
          FROM site_users
          WHERE id = :id
          LIMIT 1
        ");
        $refresh->execute(['id' => (int) $user['id']]);
        $freshUser = $refresh->fetch();
        if ($freshUser) {
          $user = $freshUser;
        }
      }
    } catch (Throwable $e) {
      $profileError = 'Failed to update profile. Check database setup.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>My Profile - Barangay San Jose</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=Lora:wght@400;500;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="/BarangaySystem/assets/site/css/public-website.css?v=1"/>
  <style>
    .profile-page {
      background: #0d1f4c;
      min-height: 100vh;
    }
    .profile-wrap {
      max-width: 980px;
      margin: 24px auto 0;
      padding: 0 20px 36px;
    }
    .profile-card {
      margin-top: 18px;
      background: #ffffff;
      border: 1px solid #dfe5fb;
      border-radius: 18px;
      padding: 24px;
      box-shadow: 0 16px 38px rgba(12, 30, 74, 0.08);
    }
    .profile-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }
    .profile-span-2 {
      grid-column: 1 / span 2;
    }
    .profile-label {
      font-size: 12px;
      color: #7082a6;
      font-weight: 700;
      margin-bottom: 6px;
    }
    .profile-input,
    .profile-readonly {
      width: 100%;
      background: #f3f6ff;
      border: 1px solid #dfe5fb;
      border-radius: 10px;
      padding: 11px 12px;
      font-size: 14px;
      font-weight: 700;
      color: #1a1f2e;
      font-family: inherit;
    }
    .profile-pw-wrap {
      position: relative;
    }
    .profile-pw-wrap .profile-input {
      padding-right: 42px;
    }
    .profile-toggle-pw {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      border: none;
      background: transparent;
      padding: 0;
      color: #7f8fb2;
      display: inline-flex;
      align-items: center;
      cursor: pointer;
    }
    .profile-toggle-pw:hover {
      color: #1b3a87;
    }
    .profile-toggle-pw svg {
      width: 17px;
      height: 17px;
    }
    .profile-toggle-pw .eye-closed {
      display: none;
    }
    .profile-toggle-pw.is-visible .eye-open {
      display: none;
    }
    .profile-toggle-pw.is-visible .eye-closed {
      display: inline;
    }
    .profile-input:focus {
      outline: none;
      border-color: #284da8;
      box-shadow: 0 0 0 3px rgba(40, 77, 168, 0.14);
      background: #fff;
    }
    .profile-readonly {
      opacity: 0.85;
    }
    .profile-actions {
      margin-top: 16px;
      display: flex;
      justify-content: flex-end;
    }
    .profile-save {
      border: none;
      background: #0d1f4c;
      color: #fff;
      border-radius: 10px;
      padding: 10px 16px;
      font-size: 13px;
      font-weight: 800;
      cursor: pointer;
    }
    .profile-alert {
      border-radius: 10px;
      padding: 10px 12px;
      font-size: 12px;
      font-weight: 700;
      margin-top: 14px;
    }
    .profile-alert.error {
      background: #ffeaea;
      border: 1px solid #ffcaca;
      color: #9d1212;
    }
    .profile-alert.success {
      background: #e9f8ee;
      border: 1px solid #c8edcf;
      color: #0f6b2d;
    }
    .profile-help {
      margin-top: 8px;
      font-size: 12px;
      color: #6b7fa9;
      font-weight: 600;
    }
    @media (max-width: 820px) {
      .profile-grid {
        grid-template-columns: 1fr;
      }
      .profile-span-2 {
        grid-column: auto;
      }
    }
  </style>
</head>
<body class="profile-page">
<nav class="navbar">
  <a class="nav-brand" href="/BarangaySystem/public/site/index.php" aria-label="Go to homepage">
    <img class="nav-logo" src="/BarangaySystem/assets/images/LOGO%20BARANGAY.png" alt="Barangay Logo"/>
  </a>
  <div class="nav-links">
    <a class="nav-link" href="/BarangaySystem/public/site/index.php#services">Services</a>
    <a class="nav-link" href="/BarangaySystem/public/site/index.php#agenda">Agenda</a>
    <a class="nav-link" href="/BarangaySystem/public/site/index.php#news">News</a>
    <a class="nav-link" href="/BarangaySystem/public/site/index.php#officials">Officials</a>
    <a class="nav-link" href="/BarangaySystem/public/site/index.php#contact">Contact</a>
    <div style="display:flex;align-items:center;gap:6px;margin-left:8px;border-left:1px solid var(--border);padding-left:14px;">
      <a href="/BarangaySystem/public/site/profile.php" style="display:inline-flex;align-items:center;gap:6px;color:#fff;font-size:12px;font-weight:700;padding:7px 13px;border-radius:8px;background:var(--primary);">My Profile</a>
      <a href="/BarangaySystem/public/user/auth/logout.php" style="display:inline-flex;align-items:center;gap:6px;color:#fff;font-size:12px;font-weight:700;padding:7px 13px;border-radius:8px;background:#0a173c;">Logout</a>
    </div>
  </div>
</nav>

<section class="profile-wrap">
  <div class="section-tag">Account</div>
  <div class="section-title" style="color:#fff;">My Profile</div>
  <p class="section-sub" style="color:#d0dcff;">Edit your account details and password.</p>

  <form class="profile-card" method="post" action="/BarangaySystem/public/site/profile.php">
    <div class="profile-grid">
      <div>
        <div class="profile-label">Account ID</div>
        <input class="profile-readonly" type="text" value="<?= htmlspecialchars((string) ($user['account_id'] ?? '')) ?>" readonly>
      </div>
      <div>
        <div class="profile-label">Status</div>
        <input class="profile-readonly" type="text" value="<?= htmlspecialchars(ucfirst((string) ($user['status'] ?? 'active'))) ?>" readonly>
      </div>
      <div>
        <div class="profile-label">Full Name</div>
        <input class="profile-input" type="text" name="full_name" value="<?= htmlspecialchars((string) ($user['full_name'] ?? '')) ?>" required>
      </div>
      <div>
        <div class="profile-label">Username</div>
        <input class="profile-input" type="text" name="username" value="<?= htmlspecialchars((string) ($user['username'] ?? '')) ?>" required>
      </div>
      <div class="profile-span-2">
        <div class="profile-label">Email</div>
        <input class="profile-input" type="email" name="email" value="<?= htmlspecialchars((string) ($user['email'] ?? '')) ?>" required>
      </div>
      <div>
        <div class="profile-label">New Password</div>
        <div class="profile-pw-wrap">
          <input class="profile-input" id="profileNewPassword" type="password" name="new_password" placeholder="Leave blank if no change" minlength="6" pattern="^(?=.*[0-9])(?=.*[^A-Za-z0-9]).{6,}$">
          <button type="button" class="profile-toggle-pw" data-target="profileNewPassword" aria-label="Toggle password visibility">
            <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
            <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20C5 20 1 12 1 12a21.77 21.77 0 0 1 5.06-6.94"></path>
              <path d="M9.9 4.24A10.93 10.93 0 0 1 12 4c7 0 11 8 11 8a21.8 21.8 0 0 1-2.16 3.19"></path>
              <path d="M1 1l22 22"></path>
            </svg>
          </button>
        </div>
      </div>
      <div>
        <div class="profile-label">Confirm New Password</div>
        <div class="profile-pw-wrap">
          <input class="profile-input" id="profileConfirmPassword" type="password" name="confirm_password" placeholder="Re-enter new password" minlength="6">
          <button type="button" class="profile-toggle-pw" data-target="profileConfirmPassword" aria-label="Toggle password visibility">
            <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
            <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20C5 20 1 12 1 12a21.77 21.77 0 0 1 5.06-6.94"></path>
              <path d="M9.9 4.24A10.93 10.93 0 0 1 12 4c7 0 11 8 11 8a21.8 21.8 0 0 1-2.16 3.19"></path>
              <path d="M1 1l22 22"></path>
            </svg>
          </button>
        </div>
      </div>
      <div class="profile-span-2">
        <div class="profile-label">Member Since</div>
        <input class="profile-readonly" type="text" value="<?= htmlspecialchars((string) ($user['created_at'] ?? '')) ?>" readonly>
      </div>
    </div>

    <?php if ($profileError !== ''): ?>
      <div class="profile-alert error"><?= htmlspecialchars($profileError) ?></div>
    <?php endif; ?>
    <?php if ($profileSuccess !== ''): ?>
      <div class="profile-alert success"><?= htmlspecialchars($profileSuccess) ?></div>
    <?php endif; ?>

    <div class="profile-help">Password change is optional. If changing, use at least 6 characters with 1 number and 1 special character.</div>
    <div class="profile-actions">
      <button class="profile-save" type="submit">Save Profile</button>
    </div>
  </form>
</section>
<script>
  const profilePasswordInput = document.getElementById('profileNewPassword');
  profilePasswordInput.addEventListener('input', function () {
    profilePasswordInput.setCustomValidity('');
  });
  profilePasswordInput.addEventListener('invalid', function () {
    const value = profilePasswordInput.value;
    if (value === '') {
      profilePasswordInput.setCustomValidity('');
      return;
    }
    if (value.length < 6) {
      profilePasswordInput.setCustomValidity('New password must be at least 6 characters.');
    } else if (!/[0-9]/.test(value) || !/[^A-Za-z0-9]/.test(value)) {
      profilePasswordInput.setCustomValidity('New password must include at least 1 number and 1 special character.');
    } else {
      profilePasswordInput.setCustomValidity('');
    }
  });

  document.querySelectorAll('.profile-toggle-pw').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const targetId = btn.getAttribute('data-target');
      const input = document.getElementById(targetId);
      if (!input) return;
      input.type = input.type === 'password' ? 'text' : 'password';
      btn.classList.toggle('is-visible', input.type === 'text');
    });
  });
</script>
</body>
</html>
