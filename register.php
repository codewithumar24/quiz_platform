<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Register';
$errors    = [];
$fieldErrors = [];
$old       = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCsrfToken()) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';
        $phone    = trim($_POST['phone'] ?? '');

        $old = compact('name', 'email', 'phone');

        if (empty($name)) {
            $fieldErrors['name'] = 'Full name is required.';
        } elseif (strlen($name) < 2) {
            $fieldErrors['name'] = 'Name must be at least 2 characters.';
        }

        if (empty($email)) {
            $fieldErrors['email'] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $fieldErrors['email'] = 'Please enter a valid email address.';
        } else {
            $stmt = prepareAndExecute($conn, 'SELECT id FROM users WHERE email = ?', 's', [$email]);
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $fieldErrors['email'] = 'An account with this email already exists.';
            }
        }

        if (empty($password)) {
            $fieldErrors['password'] = 'Password is required.';
        } elseif (strlen($password) < 8) {
            $fieldErrors['password'] = 'Password must be at least 8 characters.';
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $fieldErrors['password'] = 'Password must contain at least one uppercase letter.';
        } elseif (!preg_match('/[a-z]/', $password)) {
            $fieldErrors['password'] = 'Password must contain at least one lowercase letter.';
        } elseif (!preg_match('/[0-9]/', $password)) {
            $fieldErrors['password'] = 'Password must contain at least one number.';
        }

        if (empty($confirm)) {
            $fieldErrors['confirm_password'] = 'Please confirm your password.';
        } elseif ($password !== $confirm) {
            $fieldErrors['confirm_password'] = 'Passwords do not match.';
        }

        if ($phone && !preg_match('/^\+?[\d\s\-]{7,20}$/', $phone)) {
            $fieldErrors['phone'] = 'Invalid phone number format.';
        }

        if (empty($fieldErrors) && empty($errors)) {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $expiryDate = date('Y-m-d H:i:s', strtotime('+3 months'));

            $ins = prepareAndExecute(
                $conn,
                'INSERT INTO users (name, email, password, phone, role, expiry_date) VALUES (?, ?, ?, ?, ?, ?)',
                'ssssss',
                [$name, $email, $hashedPassword, $phone ?: null, 'student', $expiryDate]
            );

            if ($conn->affected_rows > 0) {
                unset($_SESSION['csrf_token']);
                setFlash('success', 'Registration successful! Please log in.');
                redirect('login.php');
            } else {
                $errors[] = 'Registration failed. Please try again.';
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
            <i class="bi bi-person-plus fs-1 text-accent"></i>
            <h2 class="mt-2">Create Account</h2>
            <p class="text-muted small">Join Quiz Skills and start practising</p>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php foreach ($errors as $err): ?>
                    <p class="mb-1"><i class="bi bi-exclamation-triangle me-2"></i><?= e($err) ?></p>
                <?php endforeach; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" id="registerForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="mb-3">
                <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                <input type="text" id="name" name="name" class="form-control <?= isset($fieldErrors['name']) ? 'is-invalid' : '' ?>"
                       value="<?= e($old['name'] ?? '') ?>" required autofocus
                       placeholder="John Doe">
                <div class="invalid-feedback"><?= e($fieldErrors['name'] ?? '') ?></div>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                <input type="email" id="email" name="email" class="form-control <?= isset($fieldErrors['email']) ? 'is-invalid' : '' ?>"
                       value="<?= e($old['email'] ?? '') ?>" required
                       placeholder="you@example.com">
                <div class="invalid-feedback"><?= e($fieldErrors['email'] ?? '') ?></div>
            </div>
            <div class="mb-3">
                <label for="phone" class="form-label">Phone Number</label>
                <input type="tel" id="phone" name="phone" class="form-control <?= isset($fieldErrors['phone']) ? 'is-invalid' : '' ?>"
                       value="<?= e($old['phone'] ?? '') ?>"
                       placeholder="+1 234 567 8900">
                <div class="invalid-feedback"><?= e($fieldErrors['phone'] ?? '') ?></div>
            </div>

            <div class="mb-2">
                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                <input type="password" id="password" name="password" class="form-control <?= isset($fieldErrors['password']) ? 'is-invalid' : '' ?>"
                       required placeholder="Min. 8 characters, uppercase, lowercase, number">
                <div class="invalid-feedback"><?= e($fieldErrors['password'] ?? '') ?></div>
                <div class="progress mt-1" style="height:4px;">
                    <div id="strength-bar" class="progress-bar" style="width:0;transition:width .3s;"></div>
                </div>
                <small id="strength-label" class="text-muted"></small>
            </div>

            <div class="mb-4">
                <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                <input type="password" id="confirm_password" name="confirm_password"
                       class="form-control <?= isset($fieldErrors['confirm_password']) ? 'is-invalid' : '' ?>" required placeholder="Repeat your password">
                <div class="invalid-feedback"><?= e($fieldErrors['confirm_password'] ?? '') ?></div>
            </div>

            <button type="submit" class="btn btn-accent w-100 fw-semibold py-2" id="submitBtn">
                <i class="bi bi-person-check me-2"></i>Create Account
            </button>
        </form>

        <hr class="my-4">
        <p class="text-center mb-0 small">
            Already have an account? <a href="login.php" class="text-accent fw-semibold">Log In</a>
        </p>
    </div>
</div>

<script>
$(document).ready(function() {
    var $form = $('#registerForm');
    var $submitBtn = $('#submitBtn');

    function validateField($field, rules) {
        var val = $field.val().trim();
        var $error = $field.next('.invalid-feedback');
        var errorMsg = '';

        for (var i = 0; i < rules.length; i++) {
            var rule = rules[i];
            if (!rule.test(val)) {
                errorMsg = rule.message;
                break;
            }
        }

        if (errorMsg) {
            $field.addClass('is-invalid');
            $error.text(errorMsg).show();
            return false;
        } else {
            $field.removeClass('is-invalid').addClass('is-valid');
            $error.hide();
            return true;
        }
    }
    $('#name').on('blur input', function() {
        validateField($(this), [
            { test: function(v) { return v.length > 0; }, message: 'Full name is required.' },
            { test: function(v) { return v.length >= 2; }, message: 'Name must be at least 2 characters.' }
        ]);
    });
    $('#email').on('blur input', function() {
        var $field = $(this);
        var val = $field.val().trim();
        var $error = $field.next('.invalid-feedback');

        if (!val) {
            $field.addClass('is-invalid');
            $error.text('Email address is required.').show();
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
            $field.addClass('is-invalid');
            $error.text('Please enter a valid email address.').show();
        } else {
            $field.removeClass('is-invalid').addClass('is-valid');
            $error.hide();
        }
    });

    $('#password').on('blur input', function() {
        var val = $(this).val();
        var $error = $(this).next('.invalid-feedback');
        var errors = [];

        if (val.length < 8) errors.push('at least 8 characters');
        if (!/[A-Z]/.test(val)) errors.push('one uppercase letter');
        if (!/[a-z]/.test(val)) errors.push('one lowercase letter');
        if (!/[0-9]/.test(val)) errors.push('one number');

        if (errors.length > 0) {
            $(this).addClass('is-invalid');
            $error.text('Password must contain ' + errors.join(', ') + '.').show();
        } else {
            $(this).removeClass('is-invalid').addClass('is-valid');
            $error.hide();
        }
    });

    $('#confirm_password').on('blur input', function() {
        var pass = $('#password').val();
        var confirm = $(this).val();
        var $error = $(this).next('.invalid-feedback');

        if (!confirm) {
            $(this).addClass('is-invalid');
            $error.text('Please confirm your password.').show();
        } else if (pass !== confirm) {
            $(this).addClass('is-invalid');
            $error.text('Passwords do not match.').show();
        } else {
            $(this).removeClass('is-invalid').addClass('is-valid');
            $error.hide();
        }
    });
    $('#phone').on('blur', function() {
        var val = $(this).val().trim();
        if (val && !/^\+?[\d\s\-]{7,20}$/.test(val)) {
            $(this).addClass('is-invalid');
            $(this).next('.invalid-feedback').text('Invalid phone number format.').show();
        } else if (val) {
            $(this).removeClass('is-invalid').addClass('is-valid');
            $(this).next('.invalid-feedback').hide();
        }
    });

    $form.on('submit', function(e) {
        var isValid = true;
        $('#name, #email, #password, #confirm_password').each(function() {
            $(this).trigger('blur');
            if ($(this).hasClass('is-invalid')) isValid = false;
        });
        if (!isValid) {
            e.preventDefault();
            $submitBtn.html('<i class="bi bi-exclamation-triangle me-2"></i>Fix Errors Above').prop('disabled', true);
            setTimeout(function() {
                $submitBtn.html('<i class="bi bi-person-check me-2"></i>Create Account').prop('disabled', false);
            }, 2000);
        }
    });
});
</script>

