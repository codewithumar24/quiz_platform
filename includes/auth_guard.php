<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'];
    header('Location: ' . getLoginPath());
    exit();
}

function getLoginPath(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $depth = substr_count(trim($uri, '/'), '/');
    return $depth >= 1 ? '../login.php' : 'login.php';
}

function checkRole(string $required_role): void
{
    $current_role = $_SESSION['user_role'] ?? '';

    if ($current_role !== $required_role) {
        if ($current_role === 'admin') {
            header('Location: ' . (str_contains($_SERVER['REQUEST_URI'], 'admin') ? 'dashboard.php' : 'admin/dashboard.php'));
        } else {
            header('Location: ' . (str_contains($_SERVER['REQUEST_URI'], 'student') ? 'dashboard.php' : 'student/dashboard.php'));
        }
        exit();
    }
}
