<?php


require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth_guard.php';

$pageTitle = 'Test Result';
$attemptId = (int)($_GET['attempt_id'] ?? 0);
$userId    = $_SESSION['user_id'];
$userRole  = $_SESSION['user_role'];

if ($attemptId < 1) {
    setFlash('danger', 'Invalid attempt ID.');
    redirect('test_list.php');
}

$sql = '
    SELECT ta.id, ta.answer_text, ta.word_count, ta.score, ta.status, ta.submitted_at,
           t.title, t.category, t.min_words, t.question_text,
           u.name AS student_name
    FROM test_attempts ta
    JOIN tests t ON t.id = ta.test_id
    JOIN users u ON u.id = ta.user_id
    WHERE ta.id = ?
';
$params = [$attemptId];
$types  = 'i';
if ($userRole !== 'admin') {
    $sql   .= ' AND ta.user_id = ?';
    $params[] = $userId;
    $types  .= 'i';
}

$stmt   = prepareAndExecute($conn, $sql, $types, $params);
$result = $stmt->get_result();
$attempt = $result->fetch_assoc();

if (!$attempt) {
    http_response_code(403);
    setFlash('danger', 'Result not found or you do not have permission to view it.');
    redirect('test_list.php');
}

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">

    <div class="page-header mb-4">
        <h2 class="mb-1"><i class="bi bi-clipboard-check me-2"></i><?= e($attempt['title']) ?></h2>
        <span class="badge <?= categoryBadge($attempt['category']) ?>">
            <?= e(categoryLabel($attempt['category'])) ?>
        </span>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-3">
            <div class="card stat-card text-center p-3">
                <div class="stat-number text-accent"><?= e($attempt['word_count']) ?></div>
                <div class="text-muted small">Words Written</div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="card stat-card text-center p-3">
                <div class="stat-number text-accent"><?= e($attempt['min_words']) ?></div>
                <div class="text-muted small">Min Required</div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="card stat-card text-center p-3">
                <div class="stat-number <?= $attempt['score'] !== null ? 'text-accent' : 'text-muted' ?>">
                    <?= $attempt['score'] !== null ? e($attempt['score']) : '—' ?>
                </div>
                <div class="text-muted small">Score / 9</div>
            </div>
        </div>
        <div class="col-sm-3">
            <div class="card stat-card text-center p-3">
                <div class="stat-number">
                    <?php
                    $badgeClass = match($attempt['status']) {
                        'scored'    => 'bg-success',
                        'submitted' => 'bg-warning text-dark',
                        'expired'   => 'bg-danger',
                        default     => 'bg-secondary'
                    };
                    ?>
                    <span class="badge <?= $badgeClass ?> fs-6"><?= ucfirst(e($attempt['status'])) ?></span>
                </div>
                <div class="text-muted small mt-1">Status</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-question-circle me-2 text-accent"></i>Question</h5>
                    <p><?= nl2br(e($attempt['question_text'])) ?></p>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <h5 class="mb-0">
                            <i class="bi bi-pencil me-2 text-accent"></i>
                            <?= $userRole === 'admin' ? e($attempt['student_name']) . "'s Answer" : 'Your Answer' ?>
                        </h5>
                        <small class="text-muted"><?= formatDate($attempt['submitted_at']) ?></small>
                    </div>
                    <div class="bg-light rounded p-3" style="white-space: pre-wrap; line-height:1.8;">
                        <?= e($attempt['answer_text']) ?>
                    </div>

                    <?php if ($attempt['word_count'] < $attempt['min_words']): ?>
                        <div class="alert alert-warning mt-3 mb-0 small">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            Below minimum word count (<?= e($attempt['word_count']) ?>/<?= e($attempt['min_words']) ?>).
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 d-flex gap-2">
        <a href="test_list.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>All Tests
        </a>
        <a href="take_test.php?test=<?= urlencode($_GET['test'] ?? '') ?>" class="btn btn-accent">
            <i class="bi bi-arrow-repeat me-1"></i>Try Again
        </a>
        <?php if ($userRole === 'admin'): ?>
            <a href="admin/dashboard.php" class="btn btn-outline-dark">
                <i class="bi bi-speedometer2 me-1"></i>Admin Panel
            </a>
        <?php endif; ?>
    </div>
</div>


