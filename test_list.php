<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Available Tests';
$userId    = $_SESSION['user_id'] ?? null;

$tests = [];
$stmt  = prepareAndExecute($conn, 'SELECT id, test_slug, title, category, time_limit_minutes, min_words FROM tests WHERE is_active = 1 ORDER BY category, id');
$res   = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $tests[$row['category']][] = $row;
}

$attemptMap = [];
if ($userId) {
    $astmt = prepareAndExecute(
        $conn,
        'SELECT test_id, COUNT(*) AS cnt FROM test_attempts WHERE user_id = ? GROUP BY test_id',
        'i',
        [$userId]
    );
    $ares = $astmt->get_result();
    while ($row = $ares->fetch_assoc()) {
        $attemptMap[$row['test_id']] = $row['cnt'];
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="hero-section">
    <div class="container text-center">
        <h1 class="fw-bold mb-3">Quiz Tests</h1>
        <p class="lead opacity-75">Practise, improve, and track your skills</p>
        <?php if (!$userId): ?>
            <a href="register.php" class="btn btn-accent btn-lg mt-2 fw-semibold">Get Started Free</a>
        <?php endif; ?>
    </div>
</div>

<div class="container py-5">

    <?php if (empty($tests)): ?>
        <div class="alert alert-info text-center">No tests are currently available.</div>
    <?php endif; ?>

    <?php foreach ($tests as $category => $testList): ?>
        <div class="section-gap">
            <h3 class="category-header">
                <span class="badge <?= categoryBadge($category) ?> me-2"><?= e(categoryLabel($category)) ?></span>
            </h3>

            <div class="row g-4">
                <?php foreach ($testList as $test): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body d-flex flex-column">
                                <span class="badge <?= categoryBadge($category) ?> mb-2 align-self-start">
                                    <?= e(categoryLabel($category)) ?>
                                </span>
                                <h5 class="card-title"><?= e($test['title']) ?></h5>
                                <div class="text-muted small mb-3">
                                    <i class="bi bi-clock me-1"></i><?= e($test['time_limit_minutes']) ?> min
                                    &nbsp;|&nbsp;
                                    <i class="bi bi-type me-1"></i>Min <?= e($test['min_words']) ?> words
                                </div>

                                <?php if ($userId): ?>
                                    <?php $cnt = $attemptMap[$test['id']] ?? 0; ?>
                                    <p class="text-muted small mb-3">
                                        <i class="bi bi-arrow-repeat me-1"></i>
                                        You've attempted this <strong><?= $cnt ?></strong> time<?= $cnt !== 1 ? 's' : '' ?>
                                    </p>
                                    <a href="take_test.php?test=<?= urlencode($test['test_slug']) ?>"
                                       class="btn btn-accent mt-auto fw-semibold">
                                        <i class="bi bi-play-fill me-1"></i>Take Test
                                    </a>
                                <?php else: ?>
                                    <a href="login.php" class="btn btn-outline-secondary mt-auto">
                                        <i class="bi bi-lock me-1"></i>Login to Start
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

