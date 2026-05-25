<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_guard.php';
checkRole('admin');

$pageTitle = 'All Students';
if (isset($_GET['toggle_expiry'])) {
    $userId = (int)$_GET['toggle_expiry'];
    $stmt = prepareAndExecute($conn, 'SELECT is_expired FROM users WHERE id = ?', 'i', [$userId]);
    $user = $stmt->get_result()->fetch_assoc();
    $newStatus = $user['is_expired'] ? 0 : 1;
    prepareAndExecute($conn, 'UPDATE users SET is_expired = ? WHERE id = ?', 'ii', [$newStatus, $userId]);
    setFlash('success', 'Account status updated.');
    redirect('students.php');
}

$stmt = prepareAndExecute($conn, "
    SELECT u.id, u.name, u.email, u.phone, u.created_at, u.is_expired, u.expiry_date,
           COUNT(ta.id) AS tests_taken
    FROM users u
    LEFT JOIN test_attempts ta ON ta.user_id = u.id
    WHERE u.role = 'student'
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="bi bi-people me-2"></i>All Students</h2>
            <p class="mb-0 opacity-75 small">Manage student accounts</p>
        </div>
        <a href="dashboard.php" class="btn btn-outline-light btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Dashboard
        </a>
    </div>

    <div class="card">
        <div class="card-header bg-white border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <h5 class="mb-0">Student List</h5>
            <input type="text" id="student-search" class="form-control form-control-sm" style="max-width:220px;" placeholder="Search students…">
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="student-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Tests</th>
                        <th>Registered</th>
                        <th>Expiry</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">No students yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($students as $s): ?>
                        <?php
                        $days    = daysUntilExpiry($s['expiry_date']);
                        $expired = $s['is_expired'] || ($days !== null && $days < 0);
                        ?>
                        <tr>
                            <td><?= (int)$s['id'] ?></td>
                            <td class="fw-medium"><?= e($s['name']) ?></td>
                            <td class="small"><?= e($s['email']) ?></td>
                            <td class="small"><?= e($s['phone'] ?? '—') ?></td>
                            <td><span class="badge bg-primary"><?= (int)$s['tests_taken'] ?></span></td>
                            <td class="small"><?= formatDate($s['created_at']) ?></td>
                            <td class="small">
                                <?= $s['expiry_date'] ? formatDate($s['expiry_date']) : '<span class="text-muted">—</span>' ?>
                            </td>
                            <td>
                                <?php if ($expired): ?>
                                    <span class="badge bg-danger">Expired</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Active</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="students.php?toggle_expiry=<?= (int)$s['id'] ?>" class="btn btn-sm <?= $expired ? 'btn-outline-success' : 'btn-outline-warning' ?>"
                                   title="<?= $expired ? 'Activate' : 'Expire' ?> Account"
                                   onclick="return confirm('Are you sure you want to <?= $expired ? 'activate' : 'expire' ?> this account?');">
                                    <i class="bi bi-<?= $expired ? 'check-circle' : 'x-circle' ?>"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

