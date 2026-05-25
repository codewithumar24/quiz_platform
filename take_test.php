<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth_guard.php';

$pageTitle = 'Take Test';
$userId    = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCsrfToken()) {
        setFlash('danger', 'Invalid form submission.');
        redirect('test_list.php');
    }

    $testId     = (int)($_POST['test_id'] ?? 0);
    $answerText = trim($_POST['answer_text'] ?? '');
    $wordCount = countWords($answerText);

    if ($testId < 1 || empty($answerText)) {
        setFlash('danger', 'Invalid submission. Please try again.');
        redirect('test_list.php');
    }

    $stmt = prepareAndExecute(
        $conn,
        'INSERT INTO test_attempts (user_id, test_id, answer_text, word_count, status) VALUES (?, ?, ?, ?, ?)',
        'iisis',
        [$userId, $testId, $answerText, $wordCount, 'submitted']
    );

    $attemptId = $conn->insert_id;
    unset($_SESSION['csrf_token']);
    setFlash('success', 'Test submitted successfully! Your answer has been recorded.');
    redirect("test_result.php?attempt_id={$attemptId}");
}

$slug = trim($_GET['test'] ?? '');

if (empty($slug)) {
    redirect('test_list.php');
}

$stmt = prepareAndExecute(
    $conn,
    'SELECT id, title, category, question_text, time_limit_minutes, min_words FROM tests WHERE test_slug = ? AND is_active = 1',
    's',
    [$slug]
);
$result = $stmt->get_result();
$test   = $result->fetch_assoc();

if (!$test) {
    http_response_code(404);
    $pageTitle = 'Test Not Found';
    include __DIR__ . '/includes/header.php';
    echo '<div class="container py-5 text-center"><h2 class="text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Test Not Found</h2><p class="text-muted">This test does not exist or is no longer available.</p><a href="test_list.php" class="btn btn-accent">Browse Tests</a></div>';
    include __DIR__ . '/includes/footer.php';
    exit();
}

$pageTitle   = e($test['title']);
$csrfToken   = generateCsrfToken();
$totalSeconds = $test['time_limit_minutes'] * 60;

include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">

    <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="badge <?= categoryBadge($test['category']) ?> mb-1">
                <?= e(categoryLabel($test['category'])) ?>
            </span>
            <h2 class="mb-0"><?= e($test['title']) ?></h2>
        </div>
        <div class="timer-box" id="countdown-timer" data-seconds="<?= e($totalSeconds) ?>">
            <?= str_pad($test['time_limit_minutes'], 2, '0', STR_PAD_LEFT) ?>:00
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-question-circle me-2 text-accent"></i>Question</h5>
                    <p class="card-text"><?= nl2br(e($test['question_text'])) ?></p>
                    <hr>
                    <ul class="list-unstyled text-muted small mb-0">
                        <li><i class="bi bi-clock me-1"></i>Time: <?= e($test['time_limit_minutes']) ?> minutes</li>
                        <li><i class="bi bi-type me-1"></i>Minimum words: <strong><?= e($test['min_words']) ?></strong></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><i class="bi bi-pencil me-2 text-accent"></i>Your Answer</h5>
                        <span class="word-counter" id="word-count-display">0 words</span>
                    </div>

                    <form id="test-form" method="POST" action="take_test.php">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="test_id"    value="<?= (int)$test['id'] ?>">

                        <textarea
                            id="answer-textarea"
                            name="answer_text"
                            class="form-control mb-3"
                            data-min-words="<?= (int)$test['min_words'] ?>"
                            placeholder="Write your answer here..."
                            required></textarea>

                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                <i class="bi bi-info-circle me-1"></i>
                                Your answer is saved when you click Submit.
                            </small>
                            <button type="button" id="submit-test-btn" class="btn btn-accent fw-semibold px-4">
                                <i class="bi bi-send me-2"></i>Submit Test
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="confirmModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title text-warning"><i class="bi bi-exclamation-triangle me-2"></i>Word Count Warning</h5>
            </div>
            <div class="modal-body">
                <p>
                    You've written <strong id="confirm-word-count">0</strong> words, but this test
                    requires a minimum of <strong id="confirm-min-words">0</strong> words.
                </p>
                <p class="text-muted">Submitting below the minimum may affect your score. Are you sure?</p>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    Keep Writing
                </button>
                <button type="button" id="force-submit-btn" class="btn btn-danger">
                    Submit Anyway
                </button>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
