<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_guard.php';
checkRole('admin');

$pageTitle = 'Admin Dashboard';

$statsQuery = "
    SELECT
        SUM(role = 'student') AS total_students,
        SUM(role = 'student' AND DATE(created_at) = CURDATE()) AS new_today,
        (SELECT COUNT(*) FROM test_attempts) AS total_attempts,
        (SELECT COUNT(*) FROM test_attempts WHERE DATE(submitted_at) = CURDATE()) AS attempts_today,
        (SELECT COUNT(*) FROM tests WHERE is_active = 1) AS active_tests
    FROM users
";
$statsResult = $conn->query($statsQuery);
$GLOBALS['query_count']++;
$stats = $statsResult->fetch_assoc();

$recentStmt = prepareAndExecute($conn, '
    SELECT ta.id, ta.word_count, ta.score, ta.status, ta.submitted_at,
           u.name AS student_name,
           t.title AS test_title, t.category
    FROM test_attempts ta
    JOIN users u ON u.id = ta.user_id
    JOIN tests t ON t.id = ta.test_id
    ORDER BY ta.submitted_at DESC
    LIMIT 10
');
$recentAttempts = $recentStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$studentStmt = prepareAndExecute($conn, "
    SELECT u.id, u.name, u.email, u.created_at, u.is_expired, u.expiry_date,
           COUNT(ta.id) AS tests_taken
    FROM users u
    LEFT JOIN test_attempts ta ON ta.user_id = u.id
    WHERE u.role = 'student'
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$students = $studentStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$pendingStmt = prepareAndExecute($conn, "
    SELECT ta.id, ta.word_count, ta.submitted_at, ta.status,
           u.name AS student_name,
           t.title AS test_title, t.category
    FROM test_attempts ta
    JOIN users u ON u.id = ta.user_id
    JOIN tests t ON t.id = ta.test_id
    WHERE ta.score IS NULL AND ta.status = 'submitted'
    ORDER BY ta.submitted_at DESC
    LIMIT 5
");
$pendingScores = $pendingStmt->get_result()->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="bi bi-speedometer2 me-2"></i>Admin Dashboard</h2>
            <p class="mb-0 opacity-75 small">Welcome, <?= e($_SESSION['user_name']) ?></p>
        </div>
        <span class="badge bg-warning text-dark fs-6">
            <i class="bi bi-shield-check me-1"></i>Administrator
        </span>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <a href="tests.php" class="card text-center p-3 text-decoration-none h-100">
                <i class="bi bi-journal-text fs-2 text-accent mb-2"></i>
                <h6 class="mb-0">Manage Tests</h6>
                <small class="text-muted">Create, Edit, Delete</small>
            </a>
        </div>
        <div class="col-md-3">
            <a href="scores.php" class="card text-center p-3 text-decoration-none h-100">
                <i class="bi bi-star fs-2 text-accent mb-2"></i>
                <h6 class="mb-0">Score Attempts</h6>
                <small class="text-muted">Grade student answers</small>
            </a>
        </div>
        <div class="col-md-3">
            <a href="students.php" class="card text-center p-3 text-decoration-none h-100">
                <i class="bi bi-people fs-2 text-accent mb-2"></i>
                <h6 class="mb-0">All Students</h6>
                <small class="text-muted">View & manage users</small>
            </a>
        </div>
        <div class="col-md-3">
            <a href="../test_list.php" class="card text-center p-3 text-decoration-none h-100">
                <i class="bi bi-eye fs-2 text-accent mb-2"></i>
                <h6 class="mb-0">View Tests</h6>
                <small class="text-muted">Public test list</small>
            </a>
        </div>
    </div>
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-number"><?= (int)$stats['total_students'] ?></div>
                        <div class="text-muted small">Total Students</div>
                    </div>
                    <i class="bi bi-people fs-3 text-accent opacity-75"></i>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-number"><?= (int)$stats['new_today'] ?></div>
                        <div class="text-muted small">New Today</div>
                    </div>
                    <i class="bi bi-person-plus fs-3 text-accent opacity-75"></i>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-number"><?= (int)$stats['total_attempts'] ?></div>
                        <div class="text-muted small">Total Attempts</div>
                    </div>
                    <i class="bi bi-journal-text fs-3 text-accent opacity-75"></i>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-number"><?= (int)$stats['active_tests'] ?></div>
                        <div class="text-muted small">Active Tests</div>
                    </div>
                    <i class="bi bi-collection fs-3 text-accent opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    <?php if (!empty($pendingScores)): ?>
        <div class="alert alert-warning d-flex align-items-center mb-4">
            <i class="bi bi-star-fill me-3 fs-4"></i>
            <div>
                <strong><?= count($pendingScores) ?> attempt<?= count($pendingScores) > 1 ? 's' : '' ?></strong> waiting to be scored.
                <a href="scores.php" class="alert-link">Go to scoring page</a>
            </div>
        </div>
    <?php endif; ?>
    <div class="card mb-4">
        <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0"><i class="bi bi-clock-history me-2 text-accent"></i>Recent Attempts</h5>
            <a href="scores.php" class="btn btn-sm btn-accent">Score All</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Test</th>
                        <th>Category</th>
                        <th>Words</th>
                        <th>Score</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentAttempts)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No attempts yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($recentAttempts as $a): ?>
                        <?php
                        $badgeClass = match($a['status']) {
                            'scored'    => 'bg-success',
                            'submitted' => 'bg-warning text-dark',
                            'expired'   => 'bg-danger',
                            default     => 'bg-secondary'
                        };
                        ?>
                        <tr>
                            <td><?= e($a['student_name']) ?></td>
                            <td class="fw-medium"><?= e($a['test_title']) ?></td>
                            <td><span class="badge <?= categoryBadge($a['category']) ?>"><?= e(categoryLabel($a['category'])) ?></span></td>
                            <td><?= (int)$a['word_count'] ?></td>
                            <td>
                                <?php if ($a['score'] !== null): ?>
                                    <span class="badge bg-success"><?= e($a['score']) ?>/9</span>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= $badgeClass ?>"><?= ucfirst(e($a['status'])) ?></span></td>
                            <td class="small text-muted"><?= formatDate($a['submitted_at']) ?></td>
                            <td>
                                <a href="../test_result.php?attempt_id=<?= (int)$a['id'] ?>"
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
    <div class="card">
        <div class="card-header bg-white border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <h5 class="mb-0"><i class="bi bi-people me-2 text-accent"></i>All Students</h5>
            <input type="text" id="student-search" class="form-control form-control-sm" 
                   style="max-width:220px;" placeholder="Search students…">
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="student-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Registered</th>
                        <th>Tests Taken</th>
                        <th>Expiry</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No students yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($students as $s): ?>
                        <?php
                        $days    = daysUntilExpiry($s['expiry_date']);
                        $expired = $s['is_expired'] || ($days !== null && $days < 0);
                        ?>
                        <tr>
                            <td class="fw-medium"><?= e($s['name']) ?></td>
                            <td class="text-muted small"><?= e($s['email']) ?></td>
                            <td class="small"><?= formatDate($s['created_at']) ?></td>
                            <td><span class="badge bg-primary"><?= (int)$s['tests_taken'] ?></span></td>
                            <td class="small">
                                <?php if ($s['expiry_date']): ?>
                                    <?= formatDate($s['expiry_date']) ?>
                                    <?php if (!$expired && $days <= 7): ?>
                                        <span class="badge bg-warning text-dark ms-1">Expiring</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($expired): ?>
                                    <span class="badge bg-danger">Expired</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Active</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

