<?php
/**
 * Admin publishing for public project posts.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('super_admin', 'office_admin');
$db = getDB();
$currentUser = getCurrentUser();
$categories = ['Institutional', 'Community-based', 'Student Innovation', 'R&D'];
$statuses = ['draft', 'published'];
$formValues = [
    'title' => '',
    'content' => '',
    'category' => $categories[0],
    'status' => 'published',
];
$formError = null;
$editPostId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$editPostId = $editPostId === false ? 0 : (int) $editPostId;
$currentMediaPath = null;
$currentMediaType = null;

function deleteAdminProjectMedia(?string $mediaPath): void
{
    if ($mediaPath === null || $mediaPath === '') {
        return;
    }

    $normalizedPath = str_replace('\\', '/', $mediaPath);
    if (strpos($normalizedPath, 'uploads/projects/') !== 0) {
        return;
    }
    $fileName = substr($normalizedPath, strlen('uploads/projects/'));
    if ($fileName === '' || basename($fileName) !== $fileName) {
        return;
    }

    $storedFile = UPLOADS_PATH . 'projects' . DIRECTORY_SEPARATOR . $fileName;
    if (is_file($storedFile) && !unlink($storedFile)) {
        error_log('Project media cleanup failed: ' . $storedFile);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFOrDie();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $postedPostId = filter_var($_POST['post_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $editPostId = $postedPostId === false ? 0 : (int) $postedPostId;

    if ($action === 'delete_project_post') {
        if ($postedPostId === false) {
            $formError = 'Select a valid project post to delete.';
        } else {
            try {
                $findPost = $db->prepare('SELECT media_path FROM project_posts WHERE id = :id');
                $findPost->execute([':id' => $editPostId]);
                $postToDelete = $findPost->fetch();
                if (!$postToDelete) {
                    setFlash('warning', 'That project post could not be found.');
                } else {
                    $delete = $db->prepare('DELETE FROM project_posts WHERE id = :id');
                    $delete->execute([':id' => $editPostId]);
                    deleteAdminProjectMedia((string) $postToDelete['media_path']);
                    logAudit('Deleted Project Post', 'project_posts', $editPostId);
                    setFlash('success', 'Project post and its uploaded media deleted.');
                }
                header('Location: projects.php');
                exit;
            } catch (PDOException $exception) {
                error_log('Project post deletion failed: ' . $exception->getMessage());
                $formError = 'The project post could not be deleted. Please try again.';
            }
    }
    } elseif (in_array($action, ['create_project_post', 'update_project_post'], true)) {
        foreach ($formValues as $field => $default) {
            $postedValue = $_POST[$field] ?? $default;
            $formValues[$field] = is_string($postedValue) ? trim($postedValue) : '';
        }

        $existingPost = null;
        if ($action === 'update_project_post' && $editPostId > 0) {
            $findPost = $db->prepare('SELECT media_path, media_type FROM project_posts WHERE id = :id');
            $findPost->execute([':id' => $editPostId]);
            $existingPost = $findPost->fetch();
            if (!$existingPost) {
                $formError = 'That project post could not be found.';
            } else {
                $currentMediaPath = (string) $existingPost['media_path'];
                $currentMediaType = (string) $existingPost['media_type'];
            }
        }

        $mediaFile = $_FILES['media'] ?? null;
        $mediaProvided = is_array($mediaFile) && ($mediaFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $mediaExtension = $mediaProvided && is_string($mediaFile['name'] ?? null)
            ? strtolower(pathinfo($mediaFile['name'], PATHINFO_EXTENSION))
            : '';
        $imageExtensions = ['jpg', 'jpeg', 'png'];
        $videoExtensions = ['mp4', 'webm'];
        $mediaType = in_array($mediaExtension, $imageExtensions, true)
            ? 'image'
            : (in_array($mediaExtension, $videoExtensions, true) ? 'video' : null);
        $valid = $formError === null
            && in_array($action, ['create_project_post', 'update_project_post'], true)
            && ($action !== 'update_project_post' || ($editPostId > 0 && $existingPost !== null))
            && $formValues['title'] !== ''
            && mb_strlen($formValues['title']) <= 255
            && $formValues['content'] !== ''
            && mb_strlen($formValues['content']) <= 30000
            && in_array($formValues['category'], $categories, true)
            && in_array($formValues['status'], $statuses, true)
            && ($mediaProvided ? $mediaType !== null : $action === 'update_project_post');

        if (!$valid && $formError === null) {
            $formError = 'Provide a title, content, category, valid status, and an image or video file.';
        }

        if ($valid) {
            $uploadedMediaPath = null;
            $saveSucceeded = false;
            try {
                if ($mediaProvided) {
                    $uploadedMediaPath = handleSecureUpload(
                        $mediaFile,
                        'projects',
                        array_merge($imageExtensions, $videoExtensions)
                    );
                }

                $savedMediaPath = $uploadedMediaPath ?? $currentMediaPath;
                $savedMediaType = $mediaProvided ? $mediaType : $currentMediaType;
                $db->beginTransaction();
                if ($action === 'update_project_post') {
                    $save = $db->prepare(
                        'UPDATE project_posts
                         SET title = :title, content = :content, category = :category,
                             media_path = :media_path, media_type = :media_type, status = :status
                         WHERE id = :id'
                    );
                    $save->execute([
                        ':title' => $formValues['title'],
                        ':content' => $formValues['content'],
                        ':category' => $formValues['category'],
                        ':media_path' => $savedMediaPath,
                        ':media_type' => $savedMediaType,
                        ':status' => $formValues['status'],
                        ':id' => $editPostId,
                    ]);
                    $savedPostId = $editPostId;
                } else {
                    $save = $db->prepare(
                        'INSERT INTO project_posts
                            (title, content, category, media_path, media_type, status, author_id)
                         VALUES
                            (:title, :content, :category, :media_path, :media_type, :status, :author_id)'
                    );
                    $save->execute([
                        ':title' => $formValues['title'],
                        ':content' => $formValues['content'],
                        ':category' => $formValues['category'],
                        ':media_path' => $savedMediaPath,
                        ':media_type' => $savedMediaType,
                        ':status' => $formValues['status'],
                        ':author_id' => (int) ($currentUser['id'] ?? 0),
                    ]);
                    $savedPostId = (int) $db->lastInsertId();
                }
                $db->commit();
                $saveSucceeded = true;

                if ($uploadedMediaPath !== null && $currentMediaPath !== null) {
                    deleteAdminProjectMedia($currentMediaPath);
                }
                logAudit(
                    $action === 'update_project_post' ? 'Updated Project Post' : 'Created Project Post',
                    'project_posts',
                    $savedPostId,
                    $formValues['title']
                );
                setFlash('success', $action === 'update_project_post' ? 'Project post updated.' : 'Project post saved.');
            } catch (InvalidArgumentException $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                $formError = $exception->getMessage();
            } catch (RuntimeException $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                $formError = $exception->getMessage();
            } catch (PDOException $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                error_log('Project post save failed: ' . $exception->getMessage());
                $formError = 'The project post could not be saved. Please try again.';
            } finally {
                if (!$saveSucceeded) {
                    deleteAdminProjectMedia($uploadedMediaPath);
                }
            }

            if ($saveSucceeded) {
                header('Location: projects.php');
                exit;
            }
        }
    }
}

if ($editPostId > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $editStatement = $db->prepare(
        'SELECT title, content, category, status, media_path, media_type
         FROM project_posts WHERE id = :id'
    );
    $editStatement->execute([':id' => $editPostId]);
    $editPost = $editStatement->fetch();
    if ($editPost) {
        foreach ($formValues as $field => $default) {
            $formValues[$field] = (string) ($editPost[$field] ?? $default);
        }
        $currentMediaPath = (string) $editPost['media_path'];
        $currentMediaType = (string) $editPost['media_type'];
    } else {
        setFlash('warning', 'That project post could not be found.');
        header('Location: projects.php');
        exit;
    }
}

$posts = $db->query(
    'SELECT p.id, p.title, p.category, p.media_path, p.media_type, p.status, p.created_at,
            u.full_name AS author_name
     FROM project_posts p
     LEFT JOIN users u ON u.id = p.author_id
     ORDER BY p.created_at DESC, p.id DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Projects Page | KZIT Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background: #f1f5f9; }
        .project-admin-page { min-width: 0; }
        .project-admin-table { min-width: 720px; }
        .project-admin-table td, .project-admin-table th { vertical-align: middle; }
        .project-admin-thumbnail { width: 5rem; height: 3.5rem; border-radius: .4rem; object-fit: cover; background: #e2e8f0; }
        .project-admin-preview { max-width: 15rem; max-height: 10rem; border-radius: .5rem; object-fit: contain; background: #e2e8f0; }
        @media (max-width: 767.98px) {
            .project-admin-table { min-width: 0; }
            .project-admin-table thead { display: none; }
            .project-admin-table, .project-admin-table tbody, .project-admin-table tr, .project-admin-table td { display: block; width: 100%; }
            .project-admin-table tbody { display: grid; gap: .75rem; }
            .project-admin-table tr { padding: .25rem .75rem; border: 1px solid #dee2e6; border-radius: .75rem; background: #fff; }
            .project-admin-table td { display: grid; grid-template-columns: minmax(80px, 35%) minmax(0, 1fr); gap: .75rem; border: 0; border-bottom: 1px solid #edf1f5; padding: .65rem 0; }
            .project-admin-table td:last-child { border-bottom: 0; }
            .project-admin-table td::before { content: attr(data-label); color: #64748b; font-size: .75rem; font-weight: 700; text-transform: uppercase; }
            .project-admin-table td.project-admin-actions { display: flex; justify-content: flex-end; }
            .project-admin-table td.project-admin-actions::before { margin-right: auto; }
            .project-admin-table td.project-admin-empty::before { display: none; }
        }
    </style>
</head>
<body class="p-3 p-lg-4">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<main class="container-fluid project-admin-page">
    <?php renderFlash(); ?>
    <?php if ($formError !== null): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($formError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="d-grid gap-4">
        <section class="card border-0 shadow-sm rounded-4 p-3 p-lg-4" id="projectPostForm">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h5 fw-bold mb-0"><?= $editPostId > 0 ? 'Edit Project Post' : 'Create a Project Post' ?></h2>
                <?php if ($editPostId > 0): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="projects.php#projectPostForm">Cancel</a>
                <?php endif; ?>
            </div>
            <form method="post" action="projects.php" enctype="multipart/form-data">
                <?= getCSRFInput() ?>
                <input type="hidden" name="action" value="<?= $editPostId > 0 ? 'update_project_post' : 'create_project_post' ?>">
                <?php if ($editPostId > 0): ?>
                    <input type="hidden" name="post_id" value="<?= $editPostId ?>">
                <?php endif; ?>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold" for="project-title">Title</label>
                        <input class="form-control" id="project-title" name="title" maxlength="255" value="<?= htmlspecialchars($formValues['title'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="project-category">Category</label>
                        <select class="form-select" id="project-category" name="category" required>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>" <?= $formValues['category'] === $category ? 'selected' : '' ?>><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="project-content">Content</label>
                        <textarea class="form-control" id="project-content" name="content" rows="6" maxlength="30000" required><?= htmlspecialchars($formValues['content'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold" for="project-media">Image or video</label>
                        <input class="form-control" id="project-media" name="media" type="file" accept=".jpg,.jpeg,.png,.mp4,.webm,image/jpeg,image/png,video/mp4,video/webm"<?= $editPostId > 0 ? '' : ' required' ?>>
                        <div class="form-text">JPG, PNG, MP4, or WEBM; maximum <?= (int) (MAX_UPLOAD_SIZE / (1024 * 1024)) ?> MB. Select a replacement file to change existing media.</div>
                        <?php if ($currentMediaPath !== null): ?>
                            <div class="mt-2">
                                <?php $currentMediaUrl = BASE_URL . ltrim($currentMediaPath, '/'); ?>
                                <?php if ($currentMediaType === 'video'): ?>
                                    <video class="project-admin-preview" controls preload="metadata" src="<?= htmlspecialchars($currentMediaUrl, ENT_QUOTES, 'UTF-8') ?>"></video>
                                <?php else: ?>
                                    <img class="project-admin-preview" src="<?= htmlspecialchars($currentMediaUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Current project media">
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="project-status">Status</label>
                        <select class="form-select" id="project-status" name="status" required>
                            <?php foreach ($statuses as $status): ?>
                                <option value="<?= $status ?>" <?= $formValues['status'] === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary fw-bold" type="submit"><i class="bi bi-send me-1" aria-hidden="true"></i><?= $editPostId > 0 ? 'Update Project Post' : 'Save Project Post' ?></button>
                    </div>
                </div>
            </form>
        </section>

        <section class="card border-0 shadow-sm rounded-4 p-3 p-lg-4">
            <h2 class="h5 fw-bold mb-3">Project Posts</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle project-admin-table">
                    <thead class="table-light">
                        <tr><th>Media</th><th>Title</th><th>Category</th><th>Status</th><th>Author</th><th>Manage</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $post): ?>
                            <tr>
                                <td data-label="Media">
                                    <?php $thumbnailUrl = BASE_URL . ltrim((string) $post['media_path'], '/'); ?>
                                    <?php if ($post['media_type'] === 'video'): ?>
                                        <video class="project-admin-thumbnail" preload="metadata" src="<?= htmlspecialchars($thumbnailUrl, ENT_QUOTES, 'UTF-8') ?>"></video>
                                    <?php else: ?>
                                        <img class="project-admin-thumbnail" src="<?= htmlspecialchars($thumbnailUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                                    <?php endif; ?>
                                </td>
                                <td data-label="Title"><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td data-label="Category"><?= htmlspecialchars($post['category'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td data-label="Status"><span class="badge <?= $post['status'] === 'published' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= htmlspecialchars(ucfirst($post['status']), ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td data-label="Author"><?= htmlspecialchars($post['author_name'] ?? 'Administrator', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-nowrap project-admin-actions" data-label="Manage">
                                    <a class="btn btn-sm btn-outline-primary" href="projects.php?edit=<?= (int) $post['id'] ?>#projectPostForm">Edit</a>
                                    <form method="post" action="projects.php" class="d-inline" onsubmit="return confirm('Delete this project post and its uploaded media?');">
                                        <?= getCSRFInput() ?>
                                        <input type="hidden" name="action" value="delete_project_post">
                                        <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete <?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$posts): ?>
                            <tr><td class="text-muted text-center py-4 project-admin-empty" colspan="6">No project posts have been created yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</main>
<?php require __DIR__ . '/admin-footer.php'; ?>
</body>
</html>
