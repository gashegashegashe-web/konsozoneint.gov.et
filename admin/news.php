<?php
/**
 * Admin publishing for public Latest news and announcements.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('super_admin', 'office_admin');
$db = getDB();
$currentUser = getCurrentUser();
$newsTypes = [
    'Office Activity',
    'Exhibition',
    'Competition',
    'Training',
    'Workshop',
    'Research',
    'Community',
    'Official Announcement',
    'Vacancy',
];
$requestedNewsType = $_GET['news_type'] ?? '';
$initialNewsType = is_string($requestedNewsType) && in_array($requestedNewsType, $newsTypes, true)
    ? $requestedNewsType
    : 'Office Activity';
$formValues = [
    'title' => '',
    'news_type' => $initialNewsType,
    'content' => '',
    'publication_date' => date('Y-m-d'),
    'status' => 'draft',
    'vacancy_organization_title' => '',
    'vacancy_position_id' => '',
    'vacancy_directorate' => '',
    'vacancy_salary' => '',
    'vacancy_employment_type' => '',
    'vacancy_contact_phone' => '',
    'vacancy_education_level' => '',
    'vacancy_field_of_study' => '',
    'vacancy_application_period' => '',
    'vacancy_duty_station' => '',
    'vacancy_experience' => '',
];
$formError = null;
$currentVacancyDocumentPath = null;
$currentNewsImagePath = null;
$currentNewsVideoPath = null;
$editPostId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$editPostId = $editPostId === false ? 0 : (int) $editPostId;

function removeAdminNewsMedia(?string $mediaPath): void {
    if ($mediaPath === null || $mediaPath === '') {
        return;
    }

    $normalizedPath = str_replace('\\', '/', $mediaPath);
    if (strpos($normalizedPath, 'uploads/latest/') !== 0) {
        return;
    }
    $fileName = substr($normalizedPath, strlen('uploads/latest/'));
    if ($fileName === '' || basename($fileName) !== $fileName) {
        return;
    }

    $storedFile = UPLOADS_PATH . 'latest' . DIRECTORY_SEPARATOR . $fileName;
    if (is_file($storedFile) && !unlink($storedFile)) {
        error_log('Latest media cleanup failed: ' . $storedFile);
    }
}

function removeAdminVacancyDocument(?string $documentPath): void {
    if ($documentPath === null || $documentPath === '') {
        return;
    }

    $normalizedPath = str_replace('\\', '/', $documentPath);
    if (strpos($normalizedPath, 'uploads/documents/') !== 0) {
        return;
    }
    $fileName = substr($normalizedPath, strlen('uploads/documents/'));
    if ($fileName === '' || basename($fileName) !== $fileName) {
        return;
    }

    $storedFile = UPLOADS_PATH . 'documents' . DIRECTORY_SEPARATOR . $fileName;
    if (is_file($storedFile) && !unlink($storedFile)) {
        error_log('Vacancy document cleanup failed: ' . $storedFile);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFOrDie();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $postedPostId = filter_var($_POST['post_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($action === 'delete_post') {
        if ($postedPostId === false) {
            $formError = 'Select a valid post to delete.';
        } else {
            try {
                $documentStatement = $db->prepare(
                    'SELECT vacancy_document_path, featured_image, featured_video
                     FROM news WHERE id = :id AND author_id IS NOT NULL'
                );
                $documentStatement->execute([':id' => (int) $postedPostId]);
                $postMedia = $documentStatement->fetch() ?: [];
                $delete = $db->prepare('DELETE FROM news WHERE id = :id AND author_id IS NOT NULL');
                $delete->execute([':id' => (int) $postedPostId]);
                if ($delete->rowCount() > 0) {
                    removeAdminVacancyDocument(is_string($postMedia['vacancy_document_path'] ?? null) ? $postMedia['vacancy_document_path'] : null);
                    removeAdminNewsMedia(is_string($postMedia['featured_image'] ?? null) ? $postMedia['featured_image'] : null);
                    removeAdminNewsMedia(is_string($postMedia['featured_video'] ?? null) ? $postMedia['featured_video'] : null);
                    logAudit('Deleted Latest Post', 'news', (int) $postedPostId);
                    setFlash('success', 'Latest post deleted.');
                } else {
                    setFlash('warning', 'That administrator post could not be found.');
                }
                header('Location: news.php');
                exit;
            } catch (PDOException $e) {
                error_log('Latest post deletion failed: ' . $e->getMessage());
                $formError = 'The post could not be deleted. Please try again.';
            }
        }
    } else {
        foreach ($formValues as $field => $default) {
            $postedValue = $_POST[$field] ?? $default;
            $formValues[$field] = is_string($postedValue) ? trim($postedValue) : '';
        }
        $editPostId = $postedPostId === false ? 0 : (int) $postedPostId;

        $existingPost = null;
        if ($action === 'update_post' && $editPostId > 0) {
            $existingStatement = $db->prepare(
                'SELECT vacancy_document_path, featured_image, featured_video
                 FROM news WHERE id = :id AND author_id IS NOT NULL'
            );
            $existingStatement->execute([':id' => $editPostId]);
            $existingPost = $existingStatement->fetch();
            if (!$existingPost) {
                $formError = 'That administrator post could not be found.';
            } else {
                $currentVacancyDocumentPath = is_string($existingPost['vacancy_document_path'])
                    ? $existingPost['vacancy_document_path']
                    : null;
                $currentNewsImagePath = is_string($existingPost['featured_image'])
                    ? $existingPost['featured_image']
                    : null;
                $currentNewsVideoPath = is_string($existingPost['featured_video'])
                    ? $existingPost['featured_video']
                    : null;
            }
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $formValues['publication_date']);
        $dateIsValid = $date !== false && $date->format('Y-m-d') === $formValues['publication_date'];
        $isVacancy = $formValues['news_type'] === 'Vacancy';
        $isAnnouncement = $formValues['news_type'] === 'Official Announcement';
        $mediaProvided = isset($_FILES['post_media'])
            && is_array($_FILES['post_media'])
            && ($_FILES['post_media']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $mediaExtension = $mediaProvided && is_string($_FILES['post_media']['name'] ?? null)
            ? strtolower(pathinfo($_FILES['post_media']['name'], PATHINFO_EXTENSION))
            : '';
        $imageExtensions = ['jpg', 'jpeg', 'png'];
        $videoExtensions = ['mp4', 'webm'];
        $mediaIsImage = in_array($mediaExtension, $imageExtensions, true);
        $mediaIsVideo = in_array($mediaExtension, $videoExtensions, true);
        $mediaIsAllowedForPost = !$mediaProvided
            || (!$isVacancy && ($mediaIsImage || (!$isAnnouncement && $mediaIsVideo)));
        $announcementHasTextOrImage = $formValues['content'] !== ''
            || $currentNewsImagePath !== null
            || ($mediaProvided && $mediaIsImage);
        $vacancyFieldLimits = [
            'vacancy_organization_title' => 255,
            'vacancy_position_id' => 100,
            'vacancy_directorate' => 200,
            'vacancy_salary' => 120,
            'vacancy_employment_type' => 100,
            'vacancy_contact_phone' => 50,
            'vacancy_education_level' => 150,
            'vacancy_field_of_study' => 255,
            'vacancy_application_period' => 150,
            'vacancy_duty_station' => 200,
            'vacancy_experience' => 255,
        ];
        $vacancyFieldsAreValid = true;
        if ($isVacancy) {
            foreach ($vacancyFieldLimits as $field => $maxLength) {
                if ($formValues[$field] === '' || mb_strlen($formValues[$field]) > $maxLength) {
                    $vacancyFieldsAreValid = false;
                    break;
                }
            }
        }
        $vacancyDocumentProvided = isset($_FILES['vacancy_document'])
            && is_array($_FILES['vacancy_document'])
            && ($_FILES['vacancy_document']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $hasVacancyDocument = $currentVacancyDocumentPath !== null || $vacancyDocumentProvided;
        $valid = in_array($action, ['create_post', 'update_post'], true)
            && ($action !== 'update_post' || ($editPostId > 0 && $existingPost !== null))
            && $formValues['title'] !== ''
            && mb_strlen($formValues['title']) <= 255
            && in_array($formValues['news_type'], $newsTypes, true)
            && ($isAnnouncement ? $announcementHasTextOrImage : $formValues['content'] !== '')
            && $dateIsValid
            && in_array($formValues['status'], ['draft', 'published'], true)
            && $mediaIsAllowedForPost
            && (!$isVacancy || ($vacancyFieldsAreValid && $hasVacancyDocument));

        if (!$valid) {
            if ($formError === null) {
                if ($isVacancy) {
                    $formError = 'Complete all vacancy details and upload the required PDF announcement.';
                } elseif ($isAnnouncement) {
                    $formError = 'Provide announcement text or an image, plus a valid title and publication date.';
                } elseif (!$mediaIsAllowedForPost) {
                    $formError = 'News posts accept JPG/PNG images or MP4/WEBM videos. Announcements accept images only.';
                } else {
                    $formError = 'Complete all required fields with a valid title, category, content, and publication date.';
                }
            }
        } else {
            $uploadedVacancyDocumentPath = null;
            $uploadedNewsMediaPath = null;
            try {
                if ($mediaProvided) {
                    $allowedMediaExtensions = $isAnnouncement
                        ? $imageExtensions
                        : array_merge($imageExtensions, $videoExtensions);
                    $uploadedNewsMediaPath = handleSecureUpload(
                        $_FILES['post_media'],
                        'latest',
                        $allowedMediaExtensions
                    );
                }

                if ($isVacancy) {
                    $duplicateIdQuery = $editPostId > 0
                        ? 'SELECT id FROM news WHERE vacancy_position_id = :position_id AND id <> :exclude_id LIMIT 1'
                        : 'SELECT id FROM news WHERE vacancy_position_id = :position_id LIMIT 1';
                    $duplicateIdStatement = $db->prepare($duplicateIdQuery);
                    $duplicateIdParameters = [':position_id' => $formValues['vacancy_position_id']];
                    if ($editPostId > 0) {
                        $duplicateIdParameters[':exclude_id'] = $editPostId;
                    }
                    $duplicateIdStatement->execute($duplicateIdParameters);
                    if ($duplicateIdStatement->fetchColumn()) {
                        throw new InvalidArgumentException('That position ID is already in use. Enter a unique vacancy ID.');
                    }
                }

                if ($isVacancy && $vacancyDocumentProvided) {
                    $uploadedVacancyDocumentPath = handleSecureUpload(
                        $_FILES['vacancy_document'],
                        'documents',
                        ['pdf']
                    );
                }
                $vacancyDocumentPath = $isVacancy
                    ? ($uploadedVacancyDocumentPath ?? $currentVacancyDocumentPath)
                    : null;
                $featuredImagePath = null;
                $featuredVideoPath = null;
                if (!$isVacancy) {
                    if ($uploadedNewsMediaPath !== null) {
                        if ($mediaIsImage) {
                            $featuredImagePath = $uploadedNewsMediaPath;
                        } else {
                            $featuredVideoPath = $uploadedNewsMediaPath;
                        }
                    } elseif ($isAnnouncement) {
                        $featuredImagePath = $currentNewsImagePath;
                    } else {
                        $featuredImagePath = $currentNewsImagePath;
                        $featuredVideoPath = $currentNewsVideoPath;
                    }
                }
                $summaryToSave = $isVacancy
                    ? ''
                    : mb_substr(trim(strip_tags($formValues['content'])), 0, 500);
                $vacancyParameters = [
                    ':vacancy_organization_title' => $isVacancy ? $formValues['vacancy_organization_title'] : null,
                    ':vacancy_position_id' => $isVacancy ? $formValues['vacancy_position_id'] : null,
                    ':vacancy_directorate' => $isVacancy ? $formValues['vacancy_directorate'] : null,
                    ':vacancy_salary' => $isVacancy ? $formValues['vacancy_salary'] : null,
                    ':vacancy_employment_type' => $isVacancy ? $formValues['vacancy_employment_type'] : null,
                    ':vacancy_contact_phone' => $isVacancy ? $formValues['vacancy_contact_phone'] : null,
                    ':vacancy_document_path' => $vacancyDocumentPath,
                    ':vacancy_education_level' => $isVacancy ? $formValues['vacancy_education_level'] : null,
                    ':vacancy_field_of_study' => $isVacancy ? $formValues['vacancy_field_of_study'] : null,
                    ':vacancy_application_period' => $isVacancy ? $formValues['vacancy_application_period'] : null,
                    ':vacancy_duty_station' => $isVacancy ? $formValues['vacancy_duty_station'] : null,
                    ':vacancy_experience' => $isVacancy ? $formValues['vacancy_experience'] : null,
                ];
                if ($action === 'update_post') {
                    $save = $db->prepare(
                        'UPDATE news
                         SET title = :title, news_type = :news_type, summary = :summary, content = :content,
                             publication_date = :publication_date, status = :status,
                             featured_image = :featured_image, featured_video = :featured_video,
                             vacancy_organization_title = :vacancy_organization_title,
                             vacancy_position_id = :vacancy_position_id,
                             vacancy_directorate = :vacancy_directorate,
                             vacancy_salary = :vacancy_salary,
                             vacancy_employment_type = :vacancy_employment_type,
                             vacancy_contact_phone = :vacancy_contact_phone,
                             vacancy_document_path = :vacancy_document_path,
                             vacancy_education_level = :vacancy_education_level,
                             vacancy_field_of_study = :vacancy_field_of_study,
                             vacancy_application_period = :vacancy_application_period,
                             vacancy_duty_station = :vacancy_duty_station,
                             vacancy_experience = :vacancy_experience
                         WHERE id = :id AND author_id IS NOT NULL'
                    );
                    $save->execute([
                        ':title' => $formValues['title'],
                        ':news_type' => $formValues['news_type'],
                        ':summary' => $summaryToSave,
                        ':content' => $formValues['content'],
                        ':publication_date' => $formValues['publication_date'],
                        ':status' => $formValues['status'],
                        ':featured_image' => $featuredImagePath,
                        ':featured_video' => $featuredVideoPath,
                        ':id' => $editPostId,
                    ] + $vacancyParameters);
                    if ($currentVacancyDocumentPath !== $vacancyDocumentPath) {
                        removeAdminVacancyDocument($currentVacancyDocumentPath);
                    }
                    if ($currentNewsImagePath !== $featuredImagePath) {
                        removeAdminNewsMedia($currentNewsImagePath);
                    }
                    if ($currentNewsVideoPath !== $featuredVideoPath) {
                        removeAdminNewsMedia($currentNewsVideoPath);
                    }
                    if ($save->rowCount() === 0) {
                        $exists = $db->prepare('SELECT id FROM news WHERE id = :id AND author_id IS NOT NULL');
                        $exists->execute([':id' => $editPostId]);
                        if (!$exists->fetchColumn()) {
                            $formError = 'That administrator post could not be found.';
                        }
                    }
                    if ($formError === null) {
                        logAudit('Updated Latest Post', 'news', $editPostId, 'Updated post: ' . $formValues['title']);
                    }
                } else {
                    $slugBase = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $formValues['title']), '-'));
                    $slug = ($slugBase !== '' ? $slugBase : 'latest-post') . '-' . bin2hex(random_bytes(4));
                    $save = $db->prepare(
                        'INSERT INTO news (
                            title, slug, news_type, summary, content, publication_date, status, author_id,
                            featured_image, featured_video,
                            vacancy_organization_title, vacancy_position_id, vacancy_directorate,
                            vacancy_salary, vacancy_employment_type, vacancy_contact_phone,
                            vacancy_document_path, vacancy_education_level, vacancy_field_of_study,
                            vacancy_application_period, vacancy_duty_station, vacancy_experience
                         ) VALUES (
                            :title, :slug, :news_type, :summary, :content, :publication_date, :status, :author_id,
                            :featured_image, :featured_video,
                            :vacancy_organization_title, :vacancy_position_id, :vacancy_directorate,
                            :vacancy_salary, :vacancy_employment_type, :vacancy_contact_phone,
                            :vacancy_document_path, :vacancy_education_level, :vacancy_field_of_study,
                            :vacancy_application_period, :vacancy_duty_station, :vacancy_experience
                         )'
                    );
                    $save->execute([
                        ':title' => $formValues['title'],
                        ':slug' => $slug,
                        ':news_type' => $formValues['news_type'],
                        ':summary' => $summaryToSave,
                        ':content' => $formValues['content'],
                        ':publication_date' => $formValues['publication_date'],
                        ':status' => $formValues['status'],
                        ':author_id' => (int) $currentUser['id'],
                        ':featured_image' => $featuredImagePath,
                        ':featured_video' => $featuredVideoPath,
                    ] + $vacancyParameters);
                    $editPostId = (int) $db->lastInsertId();
                    logAudit('Created Latest Post', 'news', $editPostId, 'Created post: ' . $formValues['title']);
                }

                if ($formError === null) {
                    setFlash('success', $formValues['status'] === 'published'
                        ? "Post published. It is available in Latest and may appear in the Home page's recent updates."
                        : 'Draft saved. Publish it when it is ready for the public site.');
                    header('Location: news.php');
                    exit;
                }
            } catch (InvalidArgumentException $e) {
                removeAdminVacancyDocument($uploadedVacancyDocumentPath);
                removeAdminNewsMedia($uploadedNewsMediaPath);
                $formError = $e->getMessage();
            } catch (RuntimeException $e) {
                removeAdminVacancyDocument($uploadedVacancyDocumentPath);
                removeAdminNewsMedia($uploadedNewsMediaPath);
                $formError = $e->getMessage();
            } catch (PDOException $e) {
                removeAdminVacancyDocument($uploadedVacancyDocumentPath);
                removeAdminNewsMedia($uploadedNewsMediaPath);
                error_log('Latest post save failed: ' . $e->getMessage());
                $formError = 'The post could not be saved. Please try again.';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $editPostId > 0) {
    $editStatement = $db->prepare(
        'SELECT title, news_type, content, publication_date, status,
                featured_image, featured_video,
                vacancy_organization_title, vacancy_position_id, vacancy_directorate,
                vacancy_salary, vacancy_employment_type, vacancy_contact_phone,
                vacancy_document_path, vacancy_education_level, vacancy_field_of_study,
                vacancy_application_period, vacancy_duty_station, vacancy_experience
         FROM news WHERE id = :id AND author_id IS NOT NULL'
    );
    $editStatement->execute([':id' => $editPostId]);
    $editPost = $editStatement->fetch();
    if ($editPost) {
        foreach ($formValues as $field => $default) {
            $formValues[$field] = (string) ($editPost[$field] ?? '');
        }
        $currentVacancyDocumentPath = is_string($editPost['vacancy_document_path'])
            ? $editPost['vacancy_document_path']
            : null;
        $currentNewsImagePath = is_string($editPost['featured_image'])
            ? $editPost['featured_image']
            : null;
        $currentNewsVideoPath = is_string($editPost['featured_video'])
            ? $editPost['featured_video']
            : null;
    } else {
        setFlash('warning', 'That administrator post could not be found.');
        header('Location: news.php');
        exit;
    }
}

$posts = $db->query(
    'SELECT n.id, n.title, n.news_type, n.vacancy_position_id, n.publication_date, n.status, n.created_at, u.full_name AS author_name
     FROM news n
     LEFT JOIN users u ON u.id = n.author_id
     WHERE n.author_id IS NOT NULL
     ORDER BY n.created_at DESC
     LIMIT 100'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Latest Posts | KZIT Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f1f5f9; }
        .news-admin-page { min-width: 0; }
        .news-post-table { min-width: 680px; }
        .news-post-table td,
        .news-post-table th { vertical-align: middle; }
        .news-post-title { max-width: 220px; }
        .news-form-card textarea { resize: vertical; }
        .news-form-card { padding: 1rem !important; }
        .news-form-card .form-label {
            margin-bottom: 0.25rem;
            font-size: 0.9rem;
        }
        .news-form-card .form-control,
        .news-form-card .form-select {
            min-height: 2.25rem;
            padding: 0.4rem 0.65rem;
            font-size: 0.9rem;
        }
        .news-form-card textarea {
            min-height: 4.5rem;
        }
        .news-form-card #post-content {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            min-height: 3.5rem;
        }
        .news-admin-page .create-post-button {
            display: inline-flex;
            min-height: 2.6rem;
            align-items: center;
            padding: 0.55rem 1rem;
            border: 0;
            color: #fff;
            font-weight: 700;
            box-shadow: 0 5px 14px rgba(7, 30, 61, 0.14);
            transition: transform 160ms ease, box-shadow 160ms ease, filter 160ms ease;
        }
        .news-admin-page .create-post-button:hover {
            filter: brightness(0.94);
            transform: translateY(-2px);
            box-shadow: 0 9px 18px rgba(7, 30, 61, 0.2);
        }
        .news-admin-page .create-post-button--news { background: #123f73; color: #fff; }
        .news-admin-page .create-post-button--announcement { background: #fbbf24; color: #17263c; }
        .news-admin-page .create-post-button--gallery { background: #2474c8; color: #fff; }
        .news-admin-page .create-post-button--vacancy { background: #f79433; color: #fff; }
        @media (prefers-reduced-motion: reduce) {
            .news-admin-page .create-post-button { transition: none; }
        }
        .news-form-card.vacancy-form-card { padding: 0.75rem !important; }
        .news-form-card.vacancy-form-card > div:first-child { margin-bottom: 0.5rem !important; }
        .news-form-card.vacancy-form-card .form-label {
            margin-bottom: 0.15rem;
            font-size: 0.82rem;
            line-height: 1.2;
        }
        .news-form-card.vacancy-form-card .form-control,
        .news-form-card.vacancy-form-card .form-select {
            min-height: 2rem;
            padding: 0.28rem 0.5rem;
            font-size: 0.85rem;
        }
        .news-form-card.vacancy-form-card form > .row {
            --bs-gutter-x: 0.65rem;
            --bs-gutter-y: 0.35rem;
            margin-bottom: 0.35rem !important;
        }
        .news-form-card.vacancy-form-card .form-text {
            margin-top: 0.15rem;
            font-size: 0.75rem;
        }
        .news-form-card.vacancy-form-card #post-content { min-height: 3rem; }
        @media (max-width: 767.98px) {
            body { padding: 0.75rem !important; }
            .news-admin-page .news-post-table {
                min-width: 0;
            }
            .news-admin-page .news-post-table thead { display: none; }
            .news-admin-page .news-post-table,
            .news-admin-page .news-post-table tbody,
            .news-admin-page .news-post-table tr,
            .news-admin-page .news-post-table td {
                display: block;
                width: 100%;
            }
            .news-admin-page .news-post-table tbody { display: grid; gap: 0.75rem; }
            .news-admin-page .news-post-table tr {
                border: 1px solid #dee2e6;
                border-radius: 0.75rem;
                background: #fff;
                padding: 0.25rem 0.75rem;
            }
            .news-admin-page .news-post-table td {
                display: grid;
                grid-template-columns: minmax(85px, 38%) minmax(0, 1fr);
                gap: 0.75rem;
                align-items: center;
                border: 0;
                border-bottom: 1px solid #edf1f5;
                padding: 0.65rem 0;
                white-space: normal;
            }
            .news-admin-page .news-post-table td:last-child { border-bottom: 0; }
            .news-admin-page .news-post-table td::before {
                content: attr(data-label);
                color: #64748b;
                font-size: 0.75rem;
                font-weight: 700;
                text-transform: uppercase;
            }
            .news-admin-page .news-post-table td.news-post-actions {
                display: flex;
                justify-content: flex-end;
            }
            .news-admin-page .news-post-table td.news-post-actions::before {
                margin-right: auto;
            }
            .news-admin-page .news-post-title { max-width: none; }
            .news-admin-page .news-post-table td.news-empty::before { display: none; }
            .news-admin-page .news-form-card .btn-primary { width: 100%; }
        }
        @media (max-width: 575.98px) {
            .news-admin-page .card { border-radius: 0.75rem !important; }
            .news-admin-page .news-form-card .row > [class*="col-"] {
                width: 100%;
            }
            .news-admin-page .news-form-card { padding: 0.75rem !important; }
            .news-admin-page .news-form-card #post-content { min-height: 3rem; }
            .news-admin-page .news-form-card.vacancy-form-card { padding: 0.55rem !important; }
            .news-admin-page .news-form-card.vacancy-form-card form > .row {
                --bs-gutter-x: 0.5rem;
                --bs-gutter-y: 0.25rem;
                margin-bottom: 0.25rem !important;
            }
            .news-admin-page .news-form-card.vacancy-form-card .form-control,
            .news-admin-page .news-form-card.vacancy-form-card .form-select {
                padding: 0.25rem 0.45rem;
                font-size: 0.82rem;
            }
            .news-admin-page .news-form-card.vacancy-form-card #post-content { min-height: 2.5rem; }
            .news-admin-page .news-post-table td {
                grid-template-columns: minmax(74px, 34%) minmax(0, 1fr);
            }
        }
    </style>
</head>
<body class="p-3 p-lg-4">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<main class="container-fluid news-admin-page">
    <?php renderFlash(); ?>
    <?php if ($formError !== null): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($formError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <nav class="d-flex flex-wrap align-items-center gap-2 mb-4 create-post-links" aria-label="Create a post by category">
        <span class="small fw-semibold text-muted me-1">Create for:</span>
        <a class="btn rounded-pill create-post-button create-post-button--news" href="news.php?news_type=<?= rawurlencode('Office Activity') ?>#postForm"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i>News</a>
        <a class="btn rounded-pill create-post-button create-post-button--announcement" href="news.php?news_type=<?= rawurlencode('Official Announcement') ?>#postForm"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Announcement</a>
        <a class="btn rounded-pill create-post-button create-post-button--gallery" href="gallery.php#galleryForm"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Gallery</a>
        <a class="btn rounded-pill create-post-button create-post-button--vacancy" href="news.php?news_type=<?= rawurlencode('Vacancy') ?>#postForm"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Vacancy</a>
    </nav>

    <div class="row g-4 align-items-start">
        <div class="col-12">
            <section class="card border-0 shadow-sm rounded-4 p-3 p-lg-4 news-form-card<?= $formValues['news_type'] === 'Vacancy' ? ' vacancy-form-card' : '' ?>" id="postForm">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h5 fw-bold mb-0" id="post-form-heading" data-editing="<?= $editPostId > 0 ? 'true' : 'false' ?>" aria-live="polite">
                        <?= $editPostId > 0 ? 'Edit' : 'Create' ?> a <?= $formValues['news_type'] === 'Vacancy' ? 'Vacancy' : ($formValues['news_type'] === 'Official Announcement' ? 'Announcement' : 'News') ?> Post
                    </h2>
                    <?php if ($editPostId > 0): ?>
                        <a class="btn btn-sm btn-outline-secondary" href="news.php#postForm">Cancel</a>
                    <?php endif; ?>
                </div>
                <form method="post" action="news.php<?= $editPostId > 0 ? '?edit=' . $editPostId . '#postForm' : '' ?>" enctype="multipart/form-data">
                    <?= getCSRFInput() ?>
                    <input type="hidden" name="action" value="<?= $editPostId > 0 ? 'update_post' : 'create_post' ?>">
                    <?php if ($editPostId > 0): ?>
                        <input type="hidden" name="post_id" value="<?= $editPostId ?>">
                    <?php endif; ?>
                    <div class="row g-2 mb-2">
                        <div class="col-lg-6">
                            <label class="form-label fw-semibold" id="post-title-label" for="post-title"><?= $formValues['news_type'] === 'Vacancy' ? 'Position Title' : 'Title' ?></label>
                            <input class="form-control" id="post-title" name="title" maxlength="255" value="<?= htmlspecialchars($formValues['title'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="col-lg-3">
                            <label class="form-label fw-semibold" for="post-type">Category</label>
                            <select class="form-select" id="post-type" name="news_type" required>
                                <?php foreach ($newsTypes as $type): ?>
                                    <option value="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>" <?= $formValues['news_type'] === $type ? 'selected' : '' ?>><?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Choose the public section where this post should appear.</div>
                        </div>
                        <div class="col-lg-3">
                            <label class="form-label fw-semibold" for="post-date">Publication date</label>
                            <input class="form-control" id="post-date" name="publication_date" type="date" value="<?= htmlspecialchars($formValues['publication_date'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-2" id="vacancy-fields"<?= $formValues['news_type'] === 'Vacancy' ? '' : ' hidden' ?>>
                        <div class="col-lg-6">
                            <label class="form-label fw-semibold" for="vacancy-organization">Organization title *</label>
                            <input class="form-control" id="vacancy-organization" name="vacancy_organization_title" maxlength="255" value="<?= htmlspecialchars($formValues['vacancy_organization_title'], ENT_QUOTES, 'UTF-8') ?>" data-vacancy-required<?= $formValues['news_type'] === 'Vacancy' ? ' required' : '' ?>>
                        </div>
                        <div class="col-md-6 col-lg-3">
                            <label class="form-label fw-semibold" for="vacancy-position-id">Position ID *</label>
                            <input class="form-control" id="vacancy-position-id" name="vacancy_position_id" maxlength="100" value="<?= htmlspecialchars($formValues['vacancy_position_id'], ENT_QUOTES, 'UTF-8') ?>" aria-describedby="vacancy-position-id-help" data-vacancy-required<?= $formValues['news_type'] === 'Vacancy' ? ' required' : '' ?>>
                            <div class="form-text" id="vacancy-position-id-help">Must be unique.</div>
                        </div>
                        <div class="col-md-6 col-lg-3">
                            <label class="form-label fw-semibold" for="vacancy-directorate">Directorate *</label>
                            <input class="form-control" id="vacancy-directorate" name="vacancy_directorate" maxlength="200" value="<?= htmlspecialchars($formValues['vacancy_directorate'], ENT_QUOTES, 'UTF-8') ?>" data-vacancy-required<?= $formValues['news_type'] === 'Vacancy' ? ' required' : '' ?>>
                        </div>
                        <div class="col-md-6 col-lg-3">
                            <label class="form-label fw-semibold" for="vacancy-salary">Salary *</label>
                            <input class="form-control" id="vacancy-salary" name="vacancy_salary" maxlength="120" value="<?= htmlspecialchars($formValues['vacancy_salary'], ENT_QUOTES, 'UTF-8') ?>" data-vacancy-required<?= $formValues['news_type'] === 'Vacancy' ? ' required' : '' ?>>
                        </div>
                        <div class="col-md-6 col-lg-3">
                            <label class="form-label fw-semibold" for="vacancy-employment-type">Employment type *</label>
                            <input class="form-control" id="vacancy-employment-type" name="vacancy_employment_type" maxlength="100" value="<?= htmlspecialchars($formValues['vacancy_employment_type'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Permanent, contract, etc." data-vacancy-required<?= $formValues['news_type'] === 'Vacancy' ? ' required' : '' ?>>
                        </div>
                        <div class="col-md-6 col-lg-3">
                            <label class="form-label fw-semibold" for="vacancy-phone">Contact phone *</label>
                            <input class="form-control" id="vacancy-phone" name="vacancy_contact_phone" type="tel" maxlength="50" value="<?= htmlspecialchars($formValues['vacancy_contact_phone'], ENT_QUOTES, 'UTF-8') ?>" data-vacancy-required<?= $formValues['news_type'] === 'Vacancy' ? ' required' : '' ?>>
                        </div>
                        <div class="col-md-6 col-lg-3">
                            <label class="form-label fw-semibold" for="vacancy-education">Educational level *</label>
                            <input class="form-control" id="vacancy-education" name="vacancy_education_level" maxlength="150" value="<?= htmlspecialchars($formValues['vacancy_education_level'], ENT_QUOTES, 'UTF-8') ?>" data-vacancy-required<?= $formValues['news_type'] === 'Vacancy' ? ' required' : '' ?>>
                        </div>
                        <div class="col-md-6 col-lg-3">
                            <label class="form-label fw-semibold" for="vacancy-field">Field of study *</label>
                            <input class="form-control" id="vacancy-field" name="vacancy_field_of_study" maxlength="255" value="<?= htmlspecialchars($formValues['vacancy_field_of_study'], ENT_QUOTES, 'UTF-8') ?>" data-vacancy-required<?= $formValues['news_type'] === 'Vacancy' ? ' required' : '' ?>>
                        </div>
                        <div class="col-md-6 col-lg-3">
                            <label class="form-label fw-semibold" for="vacancy-period">Application period *</label>
                            <input class="form-control" id="vacancy-period" name="vacancy_application_period" maxlength="150" value="<?= htmlspecialchars($formValues['vacancy_application_period'], ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 15 days from publication" data-vacancy-required<?= $formValues['news_type'] === 'Vacancy' ? ' required' : '' ?>>
                        </div>
                        <div class="col-md-6 col-lg-3">
                            <label class="form-label fw-semibold" for="vacancy-place">Place / duty station *</label>
                            <input class="form-control" id="vacancy-place" name="vacancy_duty_station" maxlength="200" value="<?= htmlspecialchars($formValues['vacancy_duty_station'], ENT_QUOTES, 'UTF-8') ?>" data-vacancy-required<?= $formValues['news_type'] === 'Vacancy' ? ' required' : '' ?>>
                        </div>
                        <div class="col-md-6 col-lg-3">
                            <label class="form-label fw-semibold" for="vacancy-experience">Experience requirement *</label>
                            <input class="form-control" id="vacancy-experience" name="vacancy_experience" maxlength="255" value="<?= htmlspecialchars($formValues['vacancy_experience'], ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 2 years" data-vacancy-required<?= $formValues['news_type'] === 'Vacancy' ? ' required' : '' ?>>
                        </div>
                        <div class="col-md-6 col-lg-3">
                            <label class="form-label fw-semibold" for="vacancy-document">Vacancy document (PDF, up to 10 MB) *</label>
                            <input class="form-control" id="vacancy-document" name="vacancy_document" type="file" accept=".pdf,application/pdf" data-vacancy-required data-document-exists="<?= $currentVacancyDocumentPath !== null ? 'true' : 'false' ?>"<?= $formValues['news_type'] === 'Vacancy' && $currentVacancyDocumentPath === null ? ' required' : '' ?>>
                            <?php if ($currentVacancyDocumentPath !== null): ?>
                                <div class="form-text">Current file: <a href="<?= BASE_URL . htmlspecialchars(ltrim($currentVacancyDocumentPath, '/'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">View PDF</a>. Upload a new PDF to replace it.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="row g-2 mb-2" id="post-media-fields"<?= $formValues['news_type'] === 'Vacancy' ? ' hidden' : '' ?>>
                        <div class="col-lg-6">
                            <label class="form-label fw-semibold" id="post-media-label" for="post-media">
                                <?= $formValues['news_type'] === 'Official Announcement' ? 'Announcement image (JPG or PNG, up to 10 MB)' : 'News image or video (JPG, PNG, MP4, or WEBM, up to 10 MB)' ?>
                            </label>
                            <input class="form-control" id="post-media" name="post_media" type="file" accept="<?= $formValues['news_type'] === 'Official Announcement' ? '.jpg,.jpeg,.png,image/jpeg,image/png' : '.jpg,.jpeg,.png,.mp4,.webm,image/jpeg,image/png,video/mp4,video/webm' ?>">
                            <div class="form-text" id="post-media-help">
                                <?= $formValues['news_type'] === 'Official Announcement' ? 'Optional when announcement text is provided; image-only announcements are allowed.' : 'Optional; uploads are limited to 10 MB.' ?>
                            </div>
                            <?php if ($currentNewsImagePath !== null): ?>
                                <img class="img-thumbnail mt-2" src="<?= BASE_URL . htmlspecialchars(ltrim($currentNewsImagePath, '/'), ENT_QUOTES, 'UTF-8') ?>" alt="Current post image" style="max-width: 220px;">
                            <?php endif; ?>
                            <?php if ($currentNewsVideoPath !== null): ?>
                                <video class="w-100 mt-2 rounded-3" controls preload="metadata" style="max-width: 440px;">
                                    <source src="<?= BASE_URL . htmlspecialchars(ltrim($currentNewsVideoPath, '/'), ENT_QUOTES, 'UTF-8') ?>">
                                </video>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-12">
                            <label class="form-label fw-semibold" id="post-content-label" for="post-content">
                                <?= $formValues['news_type'] === 'Vacancy' ? 'Responsibilities *' : ($formValues['news_type'] === 'Official Announcement' ? 'Content (optional if an image is uploaded)' : 'Content *') ?>
                            </label>
                            <textarea class="form-control" id="post-content" name="content" rows="2"<?= $formValues['news_type'] === 'Official Announcement' ? '' : ' required' ?>><?= htmlspecialchars($formValues['content'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                    </div>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4 col-lg-3">
                            <label class="form-label fw-semibold" for="post-status">Publish status</label>
                            <select class="form-select" id="post-status" name="status" required>
                                <option value="draft" <?= $formValues['status'] === 'draft' ? 'selected' : '' ?>>Save as draft</option>
                                <option value="published" <?= $formValues['status'] === 'published' ? 'selected' : '' ?>>Publish now</option>
                            </select>
                        </div>
                        <div class="col-md-8 col-lg-9 d-flex justify-content-md-end">
                            <button class="btn btn-primary fw-bold" type="submit"><i class="bi bi-send me-1"></i> <?= $editPostId > 0 ? 'Update Post' : 'Save Post' ?></button>
                        </div>
                    </div>
                </form>
            </section>
        </div>

        <div class="col-12">
            <section class="card border-0 shadow-sm rounded-4 p-3 p-lg-4">
                <h2 class="h5 fw-bold mb-3">Posts created by administrators</h2>
                <div class="table-responsive">
                    <table class="table table-hover align-middle news-post-table">
                        <thead class="table-light">
                            <tr><th>Title</th><th>Category</th><th>Date</th><th>Status</th><th>Author</th><th>Manage</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($posts as $post): ?>
                                <tr>
                                    <td data-label="Title">
                                        <span class="news-post-title d-inline-block"><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if (!empty($post['vacancy_position_id'])): ?>
                                            <small class="d-block text-muted">Position ID: <?= htmlspecialchars($post['vacancy_position_id'], ENT_QUOTES, 'UTF-8') ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Category"><?= htmlspecialchars($post['news_type'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td data-label="Date"><?= htmlspecialchars($post['publication_date'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td data-label="Status"><span class="badge <?= $post['status'] === 'published' ? 'bg-success' : 'bg-secondary' ?>"><?= htmlspecialchars(ucfirst($post['status']), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td data-label="Author"><?= htmlspecialchars($post['author_name'] ?? 'Administrator', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-nowrap news-post-actions" data-label="Manage">
                                        <a class="btn btn-sm btn-outline-primary" href="news.php?edit=<?= (int) $post['id'] ?>#postForm" aria-label="Edit <?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
                                        <form method="post" action="news.php" class="d-inline" onsubmit="return confirm('Delete this Latest post?');">
                                            <?= getCSRFInput() ?>
                                            <input type="hidden" name="action" value="delete_post">
                                            <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete <?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$posts): ?>
                                <tr><td class="text-muted text-center py-4 news-empty" colspan="6">No administrator posts yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</main>
<script translate="no">
    const newsTypeSelect = document.getElementById('post-type');
    const vacancyFields = document.getElementById('vacancy-fields');
    const postFormCard = document.getElementById('postForm');
    const titleLabel = document.getElementById('post-title-label');
    const formHeading = document.getElementById('post-form-heading');
    const mediaFields = document.getElementById('post-media-fields');
    const mediaInput = document.getElementById('post-media');
    const mediaLabel = document.getElementById('post-media-label');
    const mediaHelp = document.getElementById('post-media-help');
    const contentInput = document.getElementById('post-content');
    const contentLabel = document.getElementById('post-content-label');

    function updatePostTypeFields() {
        const postType = newsTypeSelect.value;
        const isVacancy = postType === 'Vacancy';
        const isAnnouncement = postType === 'Official Announcement';
        vacancyFields.hidden = !isVacancy;
        postFormCard.classList.toggle('vacancy-form-card', isVacancy);
        mediaFields.hidden = isVacancy;
        contentInput.required = !isAnnouncement;
        titleLabel.textContent = isVacancy ? 'Position Title' : 'Title';
        const categoryLabel = isVacancy ? 'Vacancy' : (isAnnouncement ? 'Announcement' : 'News');
        const actionLabel = formHeading.dataset.editing === 'true' ? 'Edit' : 'Create';
        formHeading.textContent = `${actionLabel} a ${categoryLabel} Post`;
        contentLabel.textContent = isVacancy
            ? 'Responsibilities *'
            : (isAnnouncement ? 'Content (optional if an image is uploaded)' : 'Content *');
        mediaInput.accept = isAnnouncement
            ? '.jpg,.jpeg,.png,image/jpeg,image/png'
            : '.jpg,.jpeg,.png,.mp4,.webm,image/jpeg,image/png,video/mp4,video/webm';
        mediaLabel.textContent = isAnnouncement
            ? 'Announcement image (JPG or PNG, up to 10 MB)'
            : 'News image or video (JPG, PNG, MP4, or WEBM, up to 10 MB)';
        mediaHelp.textContent = isAnnouncement
            ? 'Provide announcement text or an image; either one is required, and both are allowed. Images are limited to 10 MB.'
            : 'Optional; uploads are limited to 10 MB.';
        vacancyFields.querySelectorAll('[data-vacancy-required]').forEach((field) => {
            const existingDocument = field.type === 'file' && field.dataset.documentExists === 'true';
            field.required = isVacancy && !existingDocument;
        });
    }

    newsTypeSelect.addEventListener('change', updatePostTypeFields);
    updatePostTypeFields();
</script>
<?php require __DIR__ . '/admin-footer.php'; ?>
</body>
</html>
