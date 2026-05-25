<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth_guard.php';
checkRole('admin');

$pageTitle = 'Manage Tests';
$errors = [];
$fieldErrors = [];
$success = '';

if (isset($_GET['delete'])) {
    $testId = (int)$_GET['delete'];
    prepareAndExecute($conn, 'DELETE FROM tests WHERE id = ?', 'i', [$testId]);
    setFlash('success', 'Test deleted successfully.');
    redirect('tests.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken()) {
        $errors[] = 'Invalid form submission.';
    } else {
        $testId     = (int)($_POST['test_id'] ?? 0);
        $title      = trim($_POST['title'] ?? '');
        $category   = $_POST['category'] ?? '';
        $question   = trim($_POST['question_text'] ?? '');
        $timeLimit  = (int)($_POST['time_limit_minutes'] ?? 20);
        $minWords   = (int)($_POST['min_words'] ?? 150);
        $isActive   = isset($_POST['is_active']) ? 1 : 0;
        if (empty($title)) $fieldErrors['title'] = 'Test title is required.';
        if (empty($category)) $fieldErrors['category'] = 'Category is required.';
        if (empty($question)) $fieldErrors['question_text'] = 'Question text is required.';
        if ($timeLimit < 1) $fieldErrors['time_limit_minutes'] = 'Time limit must be at least 1 minute.';
        if ($minWords < 1) $fieldErrors['min_words'] = 'Minimum words must be at least 1.';

        if (empty($fieldErrors)) {
            if ($testId > 0) {
                prepareAndExecute($conn,
                    'UPDATE tests SET title=?, category=?, question_text=?, time_limit_minutes=?, min_words=?, is_active=? WHERE id=?',
                    'sssiiii',
                    [$title, $category, $question, $timeLimit, $minWords, $isActive, $testId]
                );
                setFlash('success', 'Test updated successfully.');
            } else {
                $slug = generateSlug($title);
                prepareAndExecute($conn,
                    'INSERT INTO tests (test_slug, title, category, question_text, time_limit_minutes, min_words, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    'ssssiii',
                    [$slug, $title, $category, $question, $timeLimit, $minWords, $isActive]
                );
                setFlash('success', 'Test created successfully.');
            }
            redirect('tests.php');
        }
    }
}

$stmt = prepareAndExecute($conn, 'SELECT * FROM tests ORDER BY category, id DESC');
$tests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$editTest = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $estmt = prepareAndExecute($conn, 'SELECT * FROM tests WHERE id = ?', 'i', [$editId]);
    $editTest = $estmt->get_result()->fetch_assoc();
}

$csrfToken = generateCsrfToken();
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1"><i class="bi bi-journal-text me-2"></i>Manage Tests</h2>
            <p class="mb-0 opacity-75 small">Create, edit, and delete quiz tests</p>
        </div>
        <a href="dashboard.php" class="btn btn-outline-light btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Dashboard
        </a>
    </div>
    <div class="card mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0"><?= $editTest ? '<i class="bi bi-pencil me-2 text-accent"></i>Edit Test' : '<i class="bi bi-plus-circle me-2 text-accent"></i>Create New Test' ?></h5>
        </div>
        <div class="card-body">
            <form method="POST" action="tests.php" id="testForm">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <?php if ($editTest): ?>
                    <input type="hidden" name="test_id" value="<?= (int)$editTest['id'] ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Test Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control <?= isset($fieldErrors['title']) ? 'is-invalid' : '' ?>"
                               value="<?= e($editTest['title'] ?? '') ?>" required placeholder="Writing Task">
                        <div class="invalid-feedback"><?= e($fieldErrors['title'] ?? '') ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Category <span class="text-danger">*</span></label>
                        <select name="category" class="form-select <?= isset($fieldErrors['category']) ? 'is-invalid' : '' ?>" required>
                            <option value="">Select Category</option>
                            <option value="general_knowledge" <?= ($editTest['category'] ?? '') === 'general_knowledge' ? 'selected' : '' ?>>General Knowledge</option>
                            <option value="technical" <?= ($editTest['category'] ?? '') === 'technical' ? 'selected' : '' ?>>Technical</option>
                            <option value="aptitude" <?= ($editTest['category'] ?? '') === 'aptitude' ? 'selected' : '' ?>>Aptitude</option>
                            <option value="logical_reasoning" <?= ($editTest['category'] ?? '') === 'logical_reasoning' ? 'selected' : '' ?>>Logical Reasoning</option>
                            <option value="writing_task1" <?= ($editTest['category'] ?? '') === 'writing_task1' ? 'selected' : '' ?>>Writing Task 1</option>
                            <option value="writing_task2" <?= ($editTest['category'] ?? '') === 'writing_task2' ? 'selected' : '' ?>>Writing Task 2</option>
                            <option value="general" <?= ($editTest['category'] ?? '') === 'general' ? 'selected' : '' ?>>General Writing</option>
                        </select>
                        <div class="invalid-feedback"><?= e($fieldErrors['category'] ?? '') ?></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Question Text <span class="text-danger">*</span></label>
                        <textarea name="question_text" class="form-control <?= isset($fieldErrors['question_text']) ? 'is-invalid' : '' ?>"
                                  rows="4" required placeholder="Enter the question..."><?= e($editTest['question_text'] ?? '') ?></textarea>
                        <div class="invalid-feedback"><?= e($fieldErrors['question_text'] ?? '') ?></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Time Limit (minutes) <span class="text-danger">*</span></label>
                        <input type="number" name="time_limit_minutes" class="form-control <?= isset($fieldErrors['time_limit_minutes']) ? 'is-invalid' : '' ?>"
                               value="<?= e($editTest['time_limit_minutes'] ?? '20') ?>" min="1" required>
                        <div class="invalid-feedback"><?= e($fieldErrors['time_limit_minutes'] ?? '') ?></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Min Words <span class="text-danger">*</span></label>
                        <input type="number" name="min_words" class="form-control <?= isset($fieldErrors['min_words']) ? 'is-invalid' : '' ?>"
                               value="<?= e($editTest['min_words'] ?? '150') ?>" min="1" required>
                        <div class="invalid-feedback"><?= e($fieldErrors['min_words'] ?? '') ?></div>
                    </div>
                    <div class="col-md-4 d-flex align-items-center">
                        <div class="form-check mt-4">
                            <input type="checkbox" name="is_active" class="form-check-input" id="isActive"
                                   <?= ($editTest['is_active'] ?? 1) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="isActive">Active</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-accent fw-semibold">
                        <i class="bi bi-check-lg me-2"></i><?= $editTest ? 'Update Test' : 'Create Test' ?>
                    </button>
                    <?php if ($editTest): ?>
                        <a href="tests.php" class="btn btn-outline-secondary ms-2">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
            <h5 class="mb-0"><i class="bi bi-list me-2 text-accent"></i>All Tests</h5>
            <input type="text" id="test-search" class="form-control form-control-sm" style="max-width:220px;" placeholder="Search tests…">
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="tests-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Time</th>
                        <th>Min Words</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th style="width:120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tests)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No tests found. Create your first test above.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($tests as $t): ?>
                        <tr>
                            <td><?= (int)$t['id'] ?></td>
                            <td class="fw-medium"><?= e($t['title']) ?></td>
                            <td><span class="badge <?= categoryBadge($t['category']) ?>"><?= e(categoryLabel($t['category'])) ?></span></td>
                            <td><?= (int)$t['time_limit_minutes'] ?> min</td>
                            <td><?= (int)$t['min_words'] ?></td>
                            <td>
                                <?php if ($t['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted"><?= formatDate($t['created_at']) ?></td>
                            <td>
                                <a href="tests.php?edit=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="tests.php?delete=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-danger" title="Delete"
                                   onclick="return confirm('Are you sure you want to delete this test?');">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

