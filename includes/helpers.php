<?php

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function countWords(string $text): int
{
    $text = trim($text);
    if (empty($text)) return 0;
    return str_word_count(strip_tags($text));
}

function calculateAverage(array $scores): ?float
{
    $scores = array_filter($scores, fn($s) => $s !== null);
    if (empty($scores)) return null;
    return round(array_sum($scores) / count($scores), 1);
}

function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrfToken(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function categoryBadge(string $category): string
{
    return match($category) {
        'general_knowledge' => 'bg-info',
        'technical'       => 'bg-primary',
        'aptitude'        => 'bg-success',
        'logical_reasoning' => 'bg-warning text-dark',
        'writing_task1'   => 'bg-primary',
        'writing_task2'   => 'bg-success',
        'general'         => 'bg-warning text-dark',
        default           => 'bg-secondary',
    };
}

function categoryLabel(string $category): string
{
    return match($category) {
        'general_knowledge' => 'General Knowledge',
        'technical'       => 'Technical',
        'aptitude'        => 'Aptitude',
        'logical_reasoning' => 'Logical Reasoning',
        'writing_task1'   => 'Writing Task 1',
        'writing_task2'   => 'Writing Task 2',
        'general'         => 'General Writing',
        default           => ucfirst(str_replace('_', ' ', $category)),
    };
}

function formatDate(?string $datetime): string
{
    if (!$datetime) return '—';
    return date('d M Y, h:i A', strtotime($datetime));
}

function daysUntilExpiry(?string $expiry_date): ?int
{
    if (!$expiry_date) return null;
    $now    = new DateTime();
    $expiry = new DateTime($expiry_date);
    $diff   = $now->diff($expiry);
    return $expiry >= $now ? (int)$diff->days : -(int)$diff->days;
}

function redirect(string $url): void
{
    header("Location: {$url}");
    exit();
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function generateSlug(string $title): string
{
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
    $slug = preg_replace('/[\s-]+/', '-', $slug);
    return $slug . '-' . bin2hex(random_bytes(2));
}
