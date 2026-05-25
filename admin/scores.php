<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_guard.php';
checkRole('admin');

$pageTitle = 'Score Attempts';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['score_attempt'])) {
    if (!validateCsrfToken()) {
        setFlash('danger', 'Invalid form submission.');
        redirect('scores.php');
    }

    $attemptId = (int)($_POST['attempt_id'] ?? 0);
    $score = $_POST['score'] ?? '';

    if ($attemptId > 0 && is_numeric($score) && $score >= 0 && $score <= 9) {
        prepareAndExecute($conn,
            'UPDATE test_attempts SET score = ?, status = ? WHERE id = ?',
            'dsi',
            [$score, 'scored', $attemptId]
        );
        setFlash('success', 'Score saved successfully.');
    } else {
        setFlash('danger', 'Invalid score. Must be between 0 and 9.');
    }
    redirect('scores.php');
}
$stmt = prepareAndExecute($conn, "
    SELECT ta.id, ta.answer_text, ta.word_count, ta.submitted_at,
           u.name AS student_name, u.email,
           t.title AS test_title, t.category, t.min_words, t.question_text
    FROM test_attempts ta
    JOIN users u ON u.id = ta.user_id
    JOIN tests t ON t.id = ta.test_id
    WHERE ta.score IS NULL AND ta.status = 'submitted'
    ORDER BY ta.submitted_at DESC
");
$pendingAttempts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$scoredStmt = prepareAndExecute($conn, '
    SELECT ta.id, ta.answer_text, ta.word_count, ta.score, ta.submitted_at,
           u.name AS student_name,
           t.title AS test_title, t.category
    FROM test_attempts ta
    JOIN users u ON u.id = ta.user_id
    JOIN tests t ON t.id = ta.test_id
    WHERE ta.score IS NOT NULL
    ORDER BY ta.submitted_at DESC
    LIMIT 20
');
$scoredAttempts = $scoredStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$csrfToken = generateCsrfToken();
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="bi bi-star me-2"></i>Score Attempts</h2>
            <p class="mb-0 opacity-75 small">Grade student test submissions</p>
        </div>
        <a href="dashboard.php" class="btn btn-outline-light btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Dashboard
        </a>
    </div>
    <h4 class="mb-3">Pending Scores (<?= count($pendingAttempts) ?>)</h4>

    <?php if (empty($pendingAttempts)): ?>
        <div class="alert alert-success">
            <i class="bi bi-check-circle me-2"></i>All attempts have been scored! Great job.
        </div>
    <?php else: ?>
        <?php foreach ($pendingAttempts as $attempt): ?>
            <div class="card mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <div>
                        <h6 class="mb-0"><?= e($attempt['test_title']) ?></h6>
                        <small class="text-muted">
                            by <?= e($attempt['student_name']) ?> (<?= e($attempt['email']) ?>)
                            &bull; <?= formatDate($attempt['submitted_at']) ?>
                        </small>
                    </div>
                    <span class="badge <?= categoryBadge($attempt['category']) ?>"><?= e(categoryLabel($attempt['category'])) ?></span>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-lg-4">
                            <h6 class="text-muted small text-uppercase">Question</h6>
                            <p class="small"><?= nl2br(e($attempt['question_text'])) ?></p>
                            <div class="d-flex gap-3 small text-muted">
                                <span><i class="bi bi-type me-1"></i><?= (int)$attempt['word_count'] ?> words</span>
                                <span><i class="bi bi-check-circle me-1"></i>Min <?= (int)$attempt['min_words'] ?></span>
                            </div>
                        </div>
                        <div class="col-lg-8">
                            <h6 class="text-muted small text-uppercase">Student Answer</h6>
                            <div class="bg-light rounded p-3 mb-3" style="white-space: pre-wrap; max-height: 300px; overflow-y: auto;">
                                <?= e($attempt['answer_text']) ?>
                            </div>

                            <form method="POST" action="scores.php" class="d-flex align-items-end gap-3">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="attempt_id" value="<?= (int)$attempt['id'] ?>">

                                <div class="flex-grow-1">
                                    <label class="form-label small">Score (0-9)</label>
                                    <input type="number" name="score" class="form-control score-input"
                                           min="0" max="9" step="0.5" required placeholder="Enter score">
                                </div>
                                <button type="submit" name="score_attempt" class="btn btn-accent fw-semibold">
                                    <i class="bi bi-check-lg me-2"></i>Save Score
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    <?php if (!empty($scoredAttempts)): ?>
        <h4 class="mb-3 mt-5">Recently Scored</h4>
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Test</th>
                            <th>Words</th>
                            <th>Score</th>
                            <th>Date</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($scoredAttempts as $a): ?>
                            <tr>
                                <td><?= e($a['student_name']) ?></td>
                                <td class="fw-medium"><?= e($a['test_title']) ?></td>
                                <td><?= (int)$a['word_count'] ?></td>
                                <td><span class="badge bg-success fs-6"><?= e($a['score']) ?>/9</span></td>
                                <td class="small text-muted"><?= formatDate($a['submitted_at']) ?></td>
                                <td>
                                    <a href="../test_result.php?attempt_id=<?= (int)$a['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

</div>

