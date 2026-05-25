<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

if (isset($_SESSION['user_id'])) {
    redirect($_SESSION['user_role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
}

$pageTitle = 'Login';
$errors    = [];
$fieldErrors = [];
$emailVal  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCsrfToken()) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $emailVal = $email;

        if (empty($email)) {
            $fieldErrors['email'] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $fieldErrors['email'] = 'Please enter a valid email address.';
        }

        if (empty($password)) {
            $fieldErrors['password'] = 'Password is required.';
        }

        if (empty($fieldErrors)) {
            $stmt = prepareAndExecute(
                $conn,
                'SELECT id, name, email, password, role, is_expired, expiry_date FROM users WHERE email = ?',
                's',
                [$email]
            );
            $result = $stmt->get_result();
            $user   = $result->fetch_assoc();

            if (!$user || !password_verify($password, $user['password'])) {
                $fieldErrors['email'] = 'Invalid email or password.';
                $fieldErrors['password'] = 'Please check your credentials and try again.';
            } else {
                $isExpiredFlag = (bool)$user['is_expired'];
                $isExpiredDate = $user['expiry_date'] && strtotime($user['expiry_date']) < time();

                if ($isExpiredFlag || $isExpiredDate) {
                    if (!$isExpiredFlag) {
                        prepareAndExecute($conn, 'UPDATE users SET is_expired = 1 WHERE id = ?', 'i', [$user['id']]);
                    }
                    $errors[] = 'Your account has expired. Please contact support.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id']   = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_role'] = $user['role'];

                    unset($_SESSION['csrf_token']);

                    $intended = $_SESSION['intended_url'] ?? null;
                    unset($_SESSION['intended_url']);

                    if ($intended) {
                        redirect($intended);
                    } elseif ($user['role'] === 'admin') {
                        redirect('admin/dashboard.php');
                    } else {
                        redirect('student/dashboard.php');
                    }
                }
            }
        }
    }
}

$csrfToken = generateCsrfToken();
include __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="text-center mb-4">
            <i class="bi bi-shield-lock fs-1 text-accent"></i>
            <h2 class="mt-2">Welcome Back</h2>
            <p class="text-muted small">Log in to your Quiz Skills account</p>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php foreach ($errors as $err): ?>
                    <p class="mb-1"><i class="bi bi-exclamation-triangle me-2"></i><?= e($err) ?></p>
                <?php endforeach; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" id="loginForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="mb-3">
                <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                <input type="email" id="email" name="email" class="form-control <?= isset($fieldErrors['email']) ? 'is-invalid' : '' ?>"
                       value="<?= e($emailVal) ?>" required autofocus
                       placeholder="you@example.com">
                <div class="invalid-feedback"><?= e($fieldErrors['email'] ?? '') ?></div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                <input type="password" id="password" name="password"
                       class="form-control <?= isset($fieldErrors['password']) ? 'is-invalid' : '' ?>" required placeholder="Your password">
                <div class="invalid-feedback"><?= e($fieldErrors['password'] ?? '') ?></div>
            </div>

            <button type="submit" class="btn btn-accent w-100 fw-semibold py-2" id="loginBtn">
                <i class="bi bi-box-arrow-in-right me-2"></i>Log In
            </button>
        </form>

        <hr class="my-4">
        <p class="text-center mb-0 small">
            Don't have an account? <a href="register.php" class="text-accent fw-semibold">Register here</a>
        </p>

        <p class="text-center mt-3 small text-muted">
        
          
        </p>
    </div>
</div>

<script>
$(document).ready(function() {
    var $form = $('#loginForm');
    var $loginBtn = $('#loginBtn');

    // Real-time email validation
    $('#email').on('blur input', function() {
        var val = $(this).val().trim();
        if (!val) {
            $(this).addClass('is-invalid');
            $(this).next('.invalid-feedback').text('Email address is required.').show();
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
            $(this).addClass('is-invalid');
            $(this).next('.invalid-feedback').text('Please enter a valid email address.').show();
        } else {
            $(this).removeClass('is-invalid').addClass('is-valid');
            $(this).next('.invalid-feedback').hide();
        }
    });

    $('#password').on('blur input', function() {
        var val = $(this).val();
        if (!val) {
            $(this).addClass('is-invalid');
            $(this).next('.invalid-feedback').text('Password is required.').show();
        } else {
            $(this).removeClass('is-invalid').addClass('is-valid');
            $(this).next('.invalid-feedback').hide();
        }
    });
    $form.on('submit', function(e) {
        var isValid = true;
        $('#email, #password').each(function() {
            $(this).trigger('blur');
            if ($(this).hasClass('is-invalid')) isValid = false;
        });
        if (!isValid) {
            e.preventDefault();
            $loginBtn.html('<i class="bi bi-exclamation-triangle me-2"></i>Fix Errors').prop('disabled', true);
            setTimeout(function() {
                $loginBtn.html('<i class="bi bi-box-arrow-in-right me-2"></i>Log In').prop('disabled', false);
            }, 2000);
        }
    });
});
</script>

