<?php
/**
 * Admin publishing for the public photo gallery.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('super_admin', 'office_admin');
$db = getDB();
$currentUser = getCurrentUser();
$categories = [
    'Technology Demonstration',
    'Innovation Exhibition',
    'Training Activity',
    'Expert Activity',
    'Project Implementation',
    'Community Technology',
];
$formValues = [
    'title' => '',
    'category' => $categories[0],
    'caption' => '',
    'event_date' => '',
];
$formError = null;
$editPostId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$editPostId = $editPostId === false ? 0 : (int) $editPostId;
$currentImagePaths = [];
const MAX_GALLERY_IMAGES = 10;

function deleteAdminGalleryImage(string $mediaPath): void {
    $normalizedPath = str_replace('\\', '/', $mediaPath);
    if (strpos($normalizedPath, 'uploads/gallery/') !== 0) {
        return;
    }

    $storedFile = ROOT_PATH . str_replace('/', DIRECTORY_SEPARATOR, $normalizedPath);
    if (is_file($storedFile) && !unlink($storedFile)) {
        error_log('Gallery image cleanup failed: ' . $storedFile);
    }
}

function deleteAdminGalleryImages(array $mediaPaths): void {
    foreach (array_unique($mediaPaths) as $mediaPath) {
        deleteAdminGalleryImage((string) $mediaPath);
    }
}

function normalizeAdminGalleryUploads($fileField): array {
    if ($fileField === null) {
        return [];
    }

    if (!is_array($fileField) || !isset($fileField['name'], $fileField['tmp_name'], $fileField['error'], $fileField['size'])
        || !is_array($fileField['name']) || !is_array($fileField['tmp_name'])
        || !is_array($fileField['error']) || !is_array($fileField['size'])) {
        throw new InvalidArgumentException('Select valid JPG or PNG photos to upload.');
    }

    $files = [];
    foreach ($fileField['name'] as $index => $name) {
        $error = $fileField['error'][$index] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if (!is_string($name) || !isset($fileField['tmp_name'][$index], $fileField['size'][$index])) {
            throw new InvalidArgumentException('One or more selected photos could not be processed.');
        }

        $files[] = [
            'name' => $name,
            'type' => $fileField['type'][$index] ?? '',
            'tmp_name' => $fileField['tmp_name'][$index],
            'error' => $error,
            'size' => $fileField['size'][$index],
        ];
    }

    if (count($files) > MAX_GALLERY_IMAGES) {
        throw new InvalidArgumentException('Upload no more than ' . MAX_GALLERY_IMAGES . ' photos per post.');
    }

    return $files;
}

function getAdminGalleryImagePaths(PDO $db, int $postId, string $fallbackPath): array {
    $statement = $db->prepare('SELECT media_path FROM gallery_images WHERE gallery_id = :gallery_id ORDER BY sort_order ASC, id ASC');
    $statement->execute([':gallery_id' => $postId]);
    $mediaPaths = $statement->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array($fallbackPath, $mediaPaths, true)) {
        array_unshift($mediaPaths, $fallbackPath);
    }

    return $mediaPaths;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFOrDie();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $postedPostId = filter_var($_POST['post_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $editPostId = $postedPostId === false ? 0 : (int) $postedPostId;

    if ($action === 'delete_gallery_post') {
        if ($postedPostId === false) {
            $formError = 'Select a valid gallery post to delete.';
        } else {
            $findPost = $db->prepare('SELECT id, media_path FROM gallery WHERE id = :id AND author_id IS NOT NULL');
            $findPost->execute([':id' => (int) $postedPostId]);
            $postToDelete = $findPost->fetch();
            if (!$postToDelete) {
                setFlash('warning', 'That administrator gallery post could not be found.');
            } else {
                $mediaPaths = getAdminGalleryImagePaths($db, (int) $postedPostId, (string) $postToDelete['media_path']);
                $delete = $db->prepare('DELETE FROM gallery WHERE id = :id AND author_id IS NOT NULL');
                $delete->execute([':id' => (int) $postedPostId]);
                deleteAdminGalleryImages($mediaPaths);
                logAudit('Deleted Gallery Post', 'gallery', (int) $postedPostId);
                setFlash('success', 'Gallery post and its uploaded photos deleted.');
            }
            header('Location: gallery.php');
            exit;
        }
    }

    foreach ($formValues as $field => $default) {
        $postedValue = $_POST[$field] ?? $default;
        $formValues[$field] = is_string($postedValue) ? trim($postedValue) : '';
    }

    if (in_array($action, ['create_gallery_post', 'update_gallery_post'], true)) {
        $eventDate = $formValues['event_date'] === ''
            ? null
            : DateTimeImmutable::createFromFormat('!Y-m-d', $formValues['event_date']);
        $dateIsValid = $eventDate !== null
            && $eventDate !== false
            && $eventDate->format('Y-m-d') === $formValues['event_date'];
        $photoFiles = [];
        try {
            $photoFiles = normalizeAdminGalleryUploads($_FILES['photos'] ?? null);
        } catch (InvalidArgumentException $e) {
            $formError = $e->getMessage();
        }
        $valid = ($action !== 'update_gallery_post' || $editPostId > 0)
            && $formValues['title'] !== ''
            && mb_strlen($formValues['title']) <= 200
            && in_array($formValues['category'], $categories, true)
            && $dateIsValid
            && ($action === 'update_gallery_post' || count($photoFiles) > 0);

        if (!$valid && $formError === null) {
            $formError = 'Provide a title, category, valid date, and at least one photo when creating a post.';
        } elseif ($formError === null) {
            $existingPost = null;
            if ($action === 'update_gallery_post') {
                $findPost = $db->prepare('SELECT media_path FROM gallery WHERE id = :id AND author_id IS NOT NULL');
                $findPost->execute([':id' => $editPostId]);
                $existingPost = $findPost->fetch();
                if (!$existingPost) {
                    $formError = 'That administrator gallery post could not be found.';
                }
            }

            if ($formError === null) {
                $newMediaPaths = [];
                $saveSucceeded = false;
                try {
                    foreach ($photoFiles as $photoFile) {
                        $newMediaPaths[] = handleSecureUpload($photoFile, 'gallery', ['jpg', 'jpeg', 'png'], 2 * 1024 * 1024);
                    }

                    $db->beginTransaction();
                    if ($action === 'update_gallery_post') {
                        $save = $db->prepare(
                            'UPDATE gallery
                             SET title = :title, category = :category, caption = :caption,
                                 event_date = :event_date
                             WHERE id = :id AND author_id IS NOT NULL'
                        );
                        $save->execute([
                            ':title' => $formValues['title'],
                            ':category' => $formValues['category'],
                            ':caption' => $formValues['caption'] !== '' ? $formValues['caption'] : null,
                            ':event_date' => $formValues['event_date'] !== '' ? $formValues['event_date'] : null,
                            ':id' => $editPostId,
                        ]);
                        $postId = $editPostId;
                    } else {
                        $insert = $db->prepare(
                            'INSERT INTO gallery (title, category, media_type, media_path, caption, event_date, author_id)
                             VALUES (:title, :category, :media_type, :media_path, :caption, :event_date, :author_id)'
                        );
                        $insert->execute([
                            ':title' => $formValues['title'],
                            ':category' => $formValues['category'],
                            ':media_type' => 'image',
                            ':media_path' => $newMediaPaths[0],
                            ':caption' => $formValues['caption'] !== '' ? $formValues['caption'] : null,
                            ':event_date' => $formValues['event_date'] !== '' ? $formValues['event_date'] : null,
                            ':author_id' => (int) $currentUser['id'],
                        ]);
                        $postId = (int) $db->lastInsertId();
                    }

                    $nextSortOrderStatement = $db->prepare('SELECT COALESCE(MAX(sort_order) + 1, 0) FROM gallery_images WHERE gallery_id = :gallery_id');
                    $nextSortOrderStatement->execute([':gallery_id' => $postId]);
                    $sortOrder = (int) $nextSortOrderStatement->fetchColumn();
                    $saveImage = $db->prepare('INSERT INTO gallery_images (gallery_id, media_path, sort_order) VALUES (:gallery_id, :media_path, :sort_order)');
                    foreach ($newMediaPaths as $mediaPath) {
                        $saveImage->execute([
                            ':gallery_id' => $postId,
                            ':media_path' => $mediaPath,
                            ':sort_order' => $sortOrder++,
                        ]);
                    }
                    $db->commit();
                    $saveSucceeded = true;

                    if ($action === 'update_gallery_post') {
                        logAudit('Updated Gallery Post', 'gallery', $postId, 'Updated gallery item: ' . $formValues['title']);
                        setFlash('success', count($newMediaPaths) > 0
                            ? 'Gallery post updated and new photos added.'
                            : 'Gallery post updated.');
                    } else {
                        logAudit('Created Gallery Post', 'gallery', $postId, 'Created gallery item: ' . $formValues['title']);
                        setFlash('success', 'Gallery post published with ' . count($newMediaPaths) . ' photo' . (count($newMediaPaths) === 1 ? '' : 's') . '.');
                    }
                } catch (InvalidArgumentException $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    $formError = $e->getMessage();
                } catch (RuntimeException $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    $formError = $e->getMessage();
                } catch (PDOException $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    error_log('Gallery post save failed: ' . $e->getMessage());
                    $formError = 'The gallery post could not be saved. Please try again.';
                } finally {
                    if (!$saveSucceeded) {
                        deleteAdminGalleryImages($newMediaPaths);
                    }
                }

                if ($saveSucceeded) {
                    header('Location: gallery.php');
                    exit;
                }
            }
        }
    }
}

if ($editPostId > 0) {
    $editStatement = $db->prepare(
        'SELECT title, category, media_path, caption, event_date
         FROM gallery WHERE id = :id AND author_id IS NOT NULL'
    );
    $editStatement->execute([':id' => $editPostId]);
    $editPost = $editStatement->fetch();
    if ($editPost) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            foreach ($formValues as $field => $default) {
                $formValues[$field] = (string) ($editPost[$field] ?? '');
            }
        }
        $currentImagePaths = getAdminGalleryImagePaths($db, $editPostId, (string) $editPost['media_path']);
    } else {
        setFlash('warning', 'That administrator gallery post could not be found.');
        header('Location: gallery.php');
        exit;
    }
}

$posts = $db->query(
    'SELECT g.id, g.title, g.category, g.media_path, g.event_date, g.created_at, u.full_name AS author_name,
            (SELECT COUNT(*) FROM gallery_images gi WHERE gi.gallery_id = g.id) AS image_count
     FROM gallery g
     LEFT JOIN users u ON u.id = g.author_id
     WHERE g.author_id IS NOT NULL
     ORDER BY g.created_at DESC
     LIMIT 100'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Gallery | KZIT Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f1f5f9; }
        .gallery-admin-page { min-width: 0; }
        .gallery-post-table { min-width: 680px; }
        .gallery-post-table td,
        .gallery-post-table th { vertical-align: middle; }
        .gallery-thumbnail { width: 4rem; height: 3rem; object-fit: cover; border-radius: 0.4rem; }
        .gallery-current-images { display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .gallery-current-images img { width: 5rem; height: 4rem; object-fit: cover; border-radius: 0.4rem; }
        .gallery-form-card { padding: 1rem !important; }
        .gallery-form-card .form-label { margin-bottom: 0.25rem; font-size: 0.9rem; }
        .gallery-form-card .form-control,
        .gallery-form-card .form-select {
            min-height: 2.25rem;
            padding: 0.4rem 0.65rem;
            font-size: 0.9rem;
        }
        @media (max-width: 767.98px) {
            body { padding: 0.75rem !important; }
            .gallery-post-table { min-width: 0; }
            .gallery-post-table thead { display: none; }
            .gallery-post-table,
            .gallery-post-table tbody,
            .gallery-post-table tr,
            .gallery-post-table td { display: block; width: 100%; }
            .gallery-post-table tbody { display: grid; gap: 0.75rem; }
            .gallery-post-table tr {
                padding: 0.25rem 0.75rem;
                border: 1px solid #dee2e6;
                border-radius: 0.75rem;
                background: #fff;
            }
            .gallery-post-table td {
                display: grid;
                grid-template-columns: minmax(85px, 38%) minmax(0, 1fr);
                gap: 0.75rem;
                align-items: center;
                border: 0;
                border-bottom: 1px solid #edf1f5;
                padding: 0.65rem 0;
                white-space: normal;
            }
            .gallery-post-table td:last-child { border-bottom: 0; }
            .gallery-post-table td::before {
                content: attr(data-label);
                color: #64748b;
                font-size: 0.75rem;
                font-weight: 700;
                text-transform: uppercase;
            }
            .gallery-post-table td.gallery-post-actions { display: flex; justify-content: flex-end; }
            .gallery-post-table td.gallery-post-actions::before { margin-right: auto; }
            .gallery-post-table td.gallery-empty::before { display: none; }
        }
        @media (max-width: 575.98px) {
            .gallery-admin-page .card { border-radius: 0.75rem !important; }
            .gallery-form-card { padding: 0.75rem !important; }
            .gallery-post-table td { grid-template-columns: minmax(74px, 34%) minmax(0, 1fr); }
        }
    </style>
</head>
<body class="p-3 p-lg-4">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<main class="container-fluid gallery-admin-page">
    <nav class="d-flex flex-wrap align-items-center gap-2 mb-4" aria-label="Latest post categories">
        <span class="small fw-semibold text-muted me-1">Latest posts:</span>
        <a class="btn btn-sm btn-outline-primary rounded-pill" href="news.php?news_type=<?= rawurlencode('Office Activity') ?>#postForm"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i>News</a>
        <a class="btn btn-sm btn-outline-primary rounded-pill" href="news.php?news_type=<?= rawurlencode('Official Announcement') ?>#postForm"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Announcement</a>
        <a class="btn btn-sm btn-primary rounded-pill" href="gallery.php#galleryForm" aria-current="page"><i class="bi bi-images me-1" aria-hidden="true"></i>Gallery</a>
        <a class="btn btn-sm btn-outline-primary rounded-pill" href="news.php?news_type=<?= rawurlencode('Vacancy') ?>#postForm"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Vacancy</a>
    </nav>

    <?php renderFlash(); ?>
    <?php if ($formError !== null): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($formError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="d-grid gap-4">
        <section class="card border-0 shadow-sm rounded-4 p-3 p-lg-4 gallery-form-card" id="galleryForm">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                <h2 class="h5 fw-bold mb-0"><?= $editPostId > 0 ? 'Edit Gallery Post' : 'Create a Gallery Post' ?></h2>
                <?php if ($editPostId > 0): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="gallery.php#galleryForm">Cancel</a>
                <?php endif; ?>
            </div>
            <form method="post" action="gallery.php" enctype="multipart/form-data">
                <?= getCSRFInput() ?>
                <input type="hidden" name="action" value="<?= $editPostId > 0 ? 'update_gallery_post' : 'create_gallery_post' ?>">
                <?php if ($editPostId > 0): ?>
                    <input type="hidden" name="post_id" value="<?= $editPostId ?>">
                <?php endif; ?>
                <div class="row g-2">
                    <div class="col-md-6 col-xl-4">
                        <label class="form-label fw-semibold" for="gallery-title">Title</label>
                        <input class="form-control" id="gallery-title" name="title" maxlength="200" value="<?= htmlspecialchars($formValues['title'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-6 col-xl-4">
                        <label class="form-label fw-semibold" for="gallery-category">Category</label>
                        <select class="form-select" id="gallery-category" name="category" required>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>" <?= $formValues['category'] === $category ? 'selected' : '' ?>><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 col-xl-4">
                        <label class="form-label fw-semibold" for="gallery-event-date">Date</label>
                        <input class="form-control" id="gallery-event-date" name="event_date" type="date" value="<?= htmlspecialchars($formValues['event_date'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="gallery-photos">Photos (JPG or PNG, up to 2 MB each; maximum <?= MAX_GALLERY_IMAGES ?>)<?= $editPostId > 0 ? ' (optional, adds to this post)' : '' ?></label>
                        <input class="form-control" id="gallery-photos" name="photos[]" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple<?= $editPostId > 0 ? '' : ' required' ?>>
                        <div class="form-text">Select multiple images at once.<?= $editPostId > 0 ? ' New photos will be added; existing photos will remain.' : ' Select at least one photo.' ?></div>
                        <?php if ($currentImagePaths): ?>
                            <div class="gallery-current-images mt-2" aria-label="Current photos in this gallery post">
                                <?php foreach ($currentImagePaths as $imageIndex => $imagePath): ?>
                                    <img src="<?= BASE_URL . htmlspecialchars(ltrim($imagePath, '/'), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($formValues['title'], ENT_QUOTES, 'UTF-8') ?> photo <?= $imageIndex + 1 ?>" loading="lazy">
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="gallery-caption">Caption <span class="text-muted fw-normal">(optional)</span></label>
                        <textarea class="form-control" id="gallery-caption" name="caption" rows="2"><?= htmlspecialchars($formValues['caption'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-2">
                        <button class="btn btn-primary fw-bold" type="submit"><i class="bi bi-images me-1"></i> <?= $editPostId > 0 ? 'Update Gallery Post' : 'Publish Gallery Post' ?></button>
                    </div>
                </div>
            </form>
        </section>

        <section class="card border-0 shadow-sm rounded-4 p-3 p-lg-4">
            <h2 class="h5 fw-bold mb-3">Gallery Posts Created by Administrators</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle gallery-post-table">
                    <thead class="table-light">
                        <tr><th>Photos</th><th>Title</th><th>Category</th><th>Date</th><th>Author</th><th>Manage</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $post): ?>
                            <tr>
                                <td data-label="Photos">
                                    <img class="gallery-thumbnail" src="<?= BASE_URL . htmlspecialchars(ltrim($post['media_path'], '/'), ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                                    <span class="badge bg-light text-dark"><?= max(1, (int) $post['image_count']) ?></span>
                                </td>
                                <td data-label="Title"><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td data-label="Category"><?= htmlspecialchars($post['category'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td data-label="Date"><?= htmlspecialchars($post['event_date'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td data-label="Author"><?= htmlspecialchars($post['author_name'] ?? 'Administrator', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-nowrap gallery-post-actions" data-label="Manage">
                                    <a class="btn btn-sm btn-outline-primary" href="gallery.php?edit=<?= (int) $post['id'] ?>#galleryForm" aria-label="Edit <?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                                    </a>
                                    <form method="post" action="gallery.php" class="d-inline" onsubmit="return confirm('Delete this gallery post and all its uploaded photos?');">
                                        <?= getCSRFInput() ?>
                                        <input type="hidden" name="action" value="delete_gallery_post">
                                        <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete <?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>">
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$posts): ?>
                            <tr><td class="text-muted text-center py-4 gallery-empty" colspan="6">No administrator gallery posts yet.</td></tr>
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
