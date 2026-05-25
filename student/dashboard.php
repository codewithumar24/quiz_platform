<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_guard.php';
checkRole('student');

$pageTitle = 'My Dashboard';
$userId    = (int)$_SESSION['user_id'];
$userStmt = prepareAndExecute($conn, 'SELECT name, email, expiry_date, is_expired FROM users WHERE id = ?', 'i', [$userId]);
$student  = $userStmt->get_result()->fetch_assoc();

$statsStmt = prepareAndExecute($conn, '
    SELECT
        COUNT(*) AS total_tests,
        AVG(CASE WHEN score IS NOT NULL THEN score END) AS avg_score,
        MAX(submitted_at) AS last_attempt_date
    FROM test_attempts
    WHERE user_id = ?
', 'i', [$userId]);
$stats = $statsStmt->get_result()->fetch_assoc();

$lastTitleStmt = prepareAndExecute($conn, '
    SELECT t.title FROM test_attempts ta
    JOIN tests t ON t.id = ta.test_id
    WHERE ta.user_id = ?
    ORDER BY ta.submitted_at DESC
    LIMIT 1
', 'i', [$userId]);
$lastTest = $lastTitleStmt->get_result()->fetch_assoc();
$attemptsStmt = prepareAndExecute($conn, '
    SELECT ta.id, ta.word_count, ta.score, ta.status, ta.submitted_at,
           t.title, t.category, t.test_slug
    FROM test_attempts ta
    JOIN tests t ON t.id = ta.test_id
    WHERE ta.user_id = ?
    ORDER BY ta.submitted_at DESC
    LIMIT 10
', 'i', [$userId]);
$attempts = $attemptsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$testsStmt = prepareAndExecute($conn, '
    SELECT t.id, t.test_slug, t.title, t.category, t.time_limit_minutes, t.min_words,
           COUNT(ta.id) AS my_attempts
    FROM tests t
    LEFT JOIN test_attempts ta ON ta.test_id = t.id AND ta.user_id = ?
    WHERE t.is_active = 1
    GROUP BY t.id
    ORDER BY t.category, t.id
', 'i', [$userId]);
$allTests = $testsStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$testsByCategory = [];
foreach ($allTests as $t) {
    $testsByCategory[$t['category']][] = $t;
}

$daysLeft  = daysUntilExpiry($student['expiry_date']);
$isExpired = $student['is_expired'] || ($daysLeft !== null && $daysLeft < 0);

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h2 class="mb-1"><i class="bi bi-person-circle me-2"></i>My Dashboard</h2>
            <p class="mb-0 opacity-75 small">Welcome back, <?= e($student['name']) ?></p>
        </div>
        <?php if ($isExpired): ?>
            <span class="badge bg-danger fs-6"><i class="bi bi-x-circle me-1"></i>Account Expired</span>
        <?php elseif ($daysLeft !== null && $daysLeft <= 7): ?>
            <span class="badge bg-warning text-dark fs-6"><i class="bi bi-exclamation-triangle me-1"></i>Expires in <?= $daysLeft ?> day<?= $daysLeft !== 1 ? 's' : '' ?></span>
        <?php endif; ?>
    </div>

    <?php if (!$isExpired && $daysLeft !== null && $daysLeft <= 7): ?>
        <div class="alert alert-warning d-flex align-items-center mb-4">
            <i class="bi bi-exclamation-triangle-fill me-3 fs-4"></i>
            <div>
                <strong>Account Expiring Soon!</strong>
                Your account expires on <strong><?= formatDate($student['expiry_date']) ?></strong>
                (<?= $daysLeft ?> day<?= $daysLeft !== 1 ? 's' : '' ?> remaining). Please contact support to renew.
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4 align-items-stretch">
        <div class="col-sm-4">
            <div class="card stat-card text-center p-3 h-100 d-flex flex-column justify-content-center">
                <div class="stat-number text-accent"><?= (int)$stats['total_tests'] ?></div>
                <div class="text-muted small">Tests Taken</div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card stat-card text-center p-3 h-100 d-flex flex-column justify-content-center">
                <div class="stat-number text-accent">
                    <?= $stats['avg_score'] !== null ? number_format((float)$stats['avg_score'], 1) : '—' ?>
                </div>
                <div class="text-muted small">Average Score</div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card stat-card text-center p-3 h-100 d-flex flex-column justify-content-center">
                <div class="stat-number text-accent text-truncate px-2" style="font-size: 1.25rem;">
                    <?= $lastTest ? e($lastTest['title']) : 'None yet' ?>
                </div>
                <div class="text-muted small">Last Test</div>
                <?php if ($stats['last_attempt_date']): ?>
                    <div class="text-muted" style="font-size:.7rem;">
                        <?= formatDate($stats['last_attempt_date']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h5 class="mb-0"><i class="bi bi-clock-history me-2 text-accent"></i>My Recent Attempts</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Test Title</th>
                        <th>Category</th>
                        <th>Words</th>
                        <th>Score</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attempts)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                You haven't taken any tests yet.
                                <a href="../test_list.php" class="text-accent">Browse tests</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($attempts as $a): ?>
                        <?php
                        $badgeClass = match($a['status']) {
                            'scored'    => 'bg-success',
                            'submitted' => 'bg-warning text-dark',
                            'expired'   => 'bg-danger',
                            default     => 'bg-secondary'
                        };
                        ?>
                        <tr>
                            <td class="fw-medium"><?= e($a['title']) ?></td>
                            <td><span class="badge <?= categoryBadge($a['category']) ?>"><?= e(categoryLabel($a['category'])) ?></span></td>
                            <td><?= (int)$a['word_count'] ?></td>
                            <td>
                                <?php if ($a['score'] !== null): ?>
                                    <span class="badge bg-warning text-white"><?= e($a['score']) ?>/9</span>
                                <?php else: ?>
                                    <span class="text-muted">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= $badgeClass ?>"><?= ucfirst(e($a['status'])) ?></span></td>
                            <td class="small text-muted"><?= formatDate($a['submitted_at']) ?></td>
                            <td>
                                <a href="../test_result.php?attempt_id=<?= (int)$a['id'] ?>&test=<?= urlencode($a['test_slug']) ?>"
                                   class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <h4 class="mb-3"><i class="bi bi-collection me-2 text-accent"></i>Available Tests</h4>

    <?php foreach ($testsByCategory as $category => $catTests): ?>
        <div class="mb-4">
            <h5 class="category-header"><?= e(categoryLabel($category)) ?></h5>
            <div class="row g-3">
                <?php foreach ($catTests as $t): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body d-flex flex-column">
                                <h6 class="card-title"><?= e($t['title']) ?></h6>
                                <div class="text-muted small mb-2">
                                    <i class="bi bi-clock me-1"></i><?= e($t['time_limit_minutes']) ?> min &nbsp;|&nbsp;
                                    <i class="bi bi-type me-1"></i>Min <?= e($t['min_words']) ?> words
                                </div>
                                <p class="text-muted small mb-3">
                                    <i class="bi bi-arrow-repeat me-1"></i>Attempted <strong><?= (int)$t['my_attempts'] ?></strong> time<?= $t['my_attempts'] !== 1 ? 's' : '' ?>
                                </p>
                                <a href="../take_test.php?test=<?= urlencode($t['test_slug']) ?>"
                                   class="btn btn-accent btn-sm mt-auto">
                                    <i class="bi bi-play-fill me-1"></i>Take Test
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

</div>
