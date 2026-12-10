<?php
/**
 * Admin inbox for messages submitted through the public contact form.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/authentication.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('super_admin', 'office_admin');
$db = getDB();
$currentUser = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFOrDie();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $messageId = filter_var($_POST['message_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $filter = is_string($_POST['filter'] ?? null) && in_array($_POST['filter'], ['all', 'unread', 'read'], true)
        ? $_POST['filter']
        : 'all';

    if ($messageId === false) {
        setFlash('danger', 'Select a valid contact message.');
        header('Location: messages.php?status=' . rawurlencode($filter));
        exit;
    }

    if ($action === 'record_reply') {
        $replyText = is_string($_POST['reply_text'] ?? null) ? trim($_POST['reply_text']) : '';
        if ($replyText === '' || mb_strlen($replyText) > 20000) {
            setFlash('danger', 'Enter a response of no more than 20,000 characters.');
            header('Location: messages.php?id=' . (int) $messageId . '&status=' . rawurlencode($filter));
            exit;
        }

        try {
            $db->beginTransaction();
            $messageExistsStatement = $db->prepare('SELECT id FROM contact_messages WHERE id = :id FOR UPDATE');
            $messageExistsStatement->execute([':id' => (int) $messageId]);
            if (!$messageExistsStatement->fetchColumn()) {
                $db->rollBack();
                setFlash('warning', 'That contact message could not be found.');
                header('Location: messages.php?status=' . rawurlencode($filter));
                exit;
            }

            $insertReply = $db->prepare(
                'INSERT INTO contact_message_replies (message_id, admin_id, reply_text)
                 VALUES (:message_id, :admin_id, :reply_text)'
            );
            $insertReply->execute([
                ':message_id' => (int) $messageId,
                ':admin_id' => (int) $currentUser['id'],
                ':reply_text' => $replyText,
            ]);
            $replyId = (int) $db->lastInsertId();

            $updateMessage = $db->prepare(
                'UPDATE contact_messages SET is_read = 1, replied_at = NOW() WHERE id = :id'
            );
            $updateMessage->execute([':id' => (int) $messageId]);
            $db->commit();

            logAudit('Recorded Contact Message Reply', 'contact_message_replies', $replyId);
            setFlash('success', 'Response recorded in the contact message history.');
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Contact message reply failed: ' . $e->getMessage());
            setFlash('danger', 'The response could not be saved. Please try again.');
        }
        header('Location: messages.php?id=' . (int) $messageId . '&status=' . rawurlencode($filter));
        exit;
    }

    if ($action === 'update_read_status') {
        $isRead = $_POST['is_read'] ?? null;
        if (!in_array($isRead, ['0', '1'], true)) {
            setFlash('danger', 'Choose a valid message status.');
            header('Location: messages.php?id=' . (int) $messageId . '&status=' . rawurlencode($filter));
            exit;
        }

        $update = $db->prepare('UPDATE contact_messages SET is_read = :is_read WHERE id = :id');
        $update->execute([':is_read' => (int) $isRead, ':id' => (int) $messageId]);
        if ($update->rowCount() > 0) {
            logAudit('Updated Contact Message Status', 'contact_messages', (int) $messageId, (int) $isRead === 1 ? 'Marked as read' : 'Marked as unread');
            setFlash('success', (int) $isRead === 1 ? 'Message marked as read.' : 'Message marked as unread.');
        } else {
            $exists = $db->prepare('SELECT id FROM contact_messages WHERE id = :id');
            $exists->execute([':id' => (int) $messageId]);
            $messageExists = (bool) $exists->fetchColumn();
            setFlash($messageExists ? 'info' : 'warning', $messageExists ? 'Message status is unchanged.' : 'That contact message could not be found.');
        }
        header('Location: messages.php?id=' . (int) $messageId . '&status=' . rawurlencode($filter));
        exit;
    }

    if ($action === 'delete_message') {
        $delete = $db->prepare('DELETE FROM contact_messages WHERE id = :id');
        $delete->execute([':id' => (int) $messageId]);
        if ($delete->rowCount() > 0) {
            logAudit('Deleted Contact Message', 'contact_messages', (int) $messageId);
            setFlash('success', 'Contact message deleted.');
        } else {
            setFlash('warning', 'That contact message could not be found.');
        }
        header('Location: messages.php?status=' . rawurlencode($filter));
        exit;
    }

    setFlash('danger', 'The requested message action is not valid.');
    header('Location: messages.php?status=' . rawurlencode($filter));
    exit;
}

$statusFilter = $_GET['status'] ?? 'all';
$statusFilter = is_string($statusFilter) && in_array($statusFilter, ['all', 'unread', 'read'], true)
    ? $statusFilter
    : 'all';
$messageQuery = 'SELECT id, sender_name, sender_email, sender_phone, subject, is_read, replied_at, created_at FROM contact_messages';
if ($statusFilter === 'unread') {
    $messageQuery .= ' WHERE is_read = 0';
} elseif ($statusFilter === 'read') {
    $messageQuery .= ' WHERE is_read = 1';
}
$messageQuery .= ' ORDER BY created_at DESC';
$messages = $db->query($messageQuery)->fetchAll();
$totalMessageCount = (int) $db->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();

$selectedId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$selectedId = $selectedId === false ? 0 : (int) $selectedId;
$activeMessage = null;
if ($selectedId > 0) {
    $selectedMessageStatement = $db->prepare('SELECT * FROM contact_messages WHERE id = :id');
    $selectedMessageStatement->execute([':id' => $selectedId]);
    $activeMessage = $selectedMessageStatement->fetch() ?: null;
}
$messageReplies = [];
if ($activeMessage) {
    $repliesStatement = $db->prepare(
        'SELECT r.reply_text, r.created_at, u.full_name AS admin_name
         FROM contact_message_replies r
         LEFT JOIN users u ON u.id = r.admin_id
         WHERE r.message_id = :message_id
         ORDER BY r.created_at ASC, r.id ASC'
    );
    $repliesStatement->execute([':message_id' => (int) $activeMessage['id']]);
    $messageReplies = $repliesStatement->fetchAll();
}
$unreadCount = (int) $db->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages | KZIT Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f1f5f9;
        }
    </style>
</head>
<body class="p-3 p-lg-4">
<?php require __DIR__ . '/admin-navigation.php'; ?>
<main class="container-fluid">
    <?php renderFlash(); ?>

    <div class="row g-4 align-items-start">
        <div class="col-12">
            <section class="card border-0 shadow-sm rounded-4 p-3 p-lg-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h5 fw-bold mb-0">Inbox <span class="badge bg-warning text-dark"><?= $unreadCount ?> unread</span></h2>
                    <nav class="btn-group btn-group-sm" aria-label="Filter contact messages">
                        <?php foreach (['all' => 'All', 'unread' => 'Unread', 'read' => 'Read'] as $filterKey => $filterLabel): ?>
                            <a class="btn <?= $statusFilter === $filterKey ? 'btn-primary' : 'btn-outline-primary' ?>" href="messages.php?status=<?= rawurlencode($filterKey) ?>"><?= htmlspecialchars($filterLabel, ENT_QUOTES, 'UTF-8') ?></a>
                        <?php endforeach; ?>
                    </nav>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr><th>Sender</th><th>Subject</th><th>Date</th><th>Status</th><th>Reply</th><th class="text-end">Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($messages as $message): ?>
                                <tr class="<?= $selectedId === (int) $message['id'] ? 'table-primary' : '' ?>">
                                    <td><?= htmlspecialchars($message['sender_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><a href="messages.php?id=<?= (int) $message['id'] ?>&status=<?= rawurlencode($statusFilter) ?>" class="fw-semibold text-decoration-none"><?= htmlspecialchars($message['subject'], ENT_QUOTES, 'UTF-8') ?></a></td>
                                    <td class="text-nowrap"><?= htmlspecialchars(date('M d, Y', strtotime($message['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><span class="badge <?= empty($message['is_read']) ? 'bg-primary' : 'bg-secondary' ?>"><?= empty($message['is_read']) ? 'Unread' : 'Read' ?></span></td>
                                    <td><span class="badge <?= empty($message['replied_at']) ? 'bg-light text-secondary' : 'bg-success' ?>"><?= empty($message['replied_at']) ? 'No reply' : 'Replied' ?></span></td>
                                    <td class="text-end">
                                        <form method="post" action="messages.php" class="d-inline" onsubmit="return confirm('Permanently delete this contact message?');">
                                            <?= getCSRFInput() ?>
                                            <input type="hidden" name="action" value="delete_message">
                                            <input type="hidden" name="message_id" value="<?= (int) $message['id'] ?>">
                                            <input type="hidden" name="filter" value="<?= htmlspecialchars($statusFilter, ENT_QUOTES, 'UTF-8') ?>">
                                            <button class="btn btn-outline-danger btn-sm" type="submit" title="Delete message" aria-label="Delete message from <?= htmlspecialchars($message['sender_name'], ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$messages): ?>
                                <tr><td class="text-muted text-center py-4" colspan="6">No messages in this view.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div class="col-12">
            <section class="card border-0 shadow-sm rounded-4 p-3 p-lg-4">
                <?php if ($activeMessage): ?>
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h2 class="h5 fw-bold mb-1"><?= htmlspecialchars($activeMessage['subject'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="small text-muted mb-0">Received <?= htmlspecialchars(date('M d, Y H:i', strtotime($activeMessage['created_at'])), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <span class="badge <?= empty($activeMessage['is_read']) ? 'bg-primary' : 'bg-secondary' ?>"><?= empty($activeMessage['is_read']) ? 'Unread' : 'Read' ?></span>
                    </div>
                    <div class="bg-light rounded-3 p-3 small mb-3">
                        <p class="mb-1"><strong>From:</strong> <?= htmlspecialchars($activeMessage['sender_name'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="mb-1"><strong>Email:</strong> <a href="mailto:<?= htmlspecialchars($activeMessage['sender_email'], ENT_QUOTES, 'UTF-8') ?>?subject=<?= rawurlencode('Re: ' . $activeMessage['subject']) ?>"><?= htmlspecialchars($activeMessage['sender_email'], ENT_QUOTES, 'UTF-8') ?></a></p>
                        <p class="mb-0"><strong>Phone:</strong> <?= htmlspecialchars($activeMessage['sender_phone'] ?: 'Not provided', ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="border rounded-3 p-3 mb-3" style="white-space: pre-wrap;"><?= htmlspecialchars($activeMessage['message'], ENT_QUOTES, 'UTF-8') ?></div>
                    <h3 class="h6 fw-bold">Response history</h3>
                    <?php if ($messageReplies): ?>
                        <div class="d-grid gap-2 mb-3">
                            <?php foreach ($messageReplies as $reply): ?>
                                <article class="border rounded-3 p-3 bg-light">
                                    <div class="d-flex justify-content-between gap-2 mb-2">
                                        <strong class="small"><?= htmlspecialchars($reply['admin_name'] ?? 'Former administrator', ENT_QUOTES, 'UTF-8') ?></strong>
                                        <time class="small text-muted text-nowrap" datetime="<?= htmlspecialchars($reply['created_at'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(date('M d, Y H:i', strtotime($reply['created_at'])), ENT_QUOTES, 'UTF-8') ?></time>
                                    </div>
                                    <div class="small" style="white-space: pre-wrap;"><?= htmlspecialchars($reply['reply_text'], ENT_QUOTES, 'UTF-8') ?></div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="small text-muted">No responses have been recorded.</p>
                    <?php endif; ?>
                    <p class="small text-muted">Use the email reply link below to send a response, then record a copy here in the database.</p>
                    <form method="post" action="messages.php" class="mb-3">
                        <?= getCSRFInput() ?>
                        <input type="hidden" name="action" value="record_reply">
                        <input type="hidden" name="message_id" value="<?= (int) $activeMessage['id'] ?>">
                        <input type="hidden" name="filter" value="<?= htmlspecialchars($statusFilter, ENT_QUOTES, 'UTF-8') ?>">
                        <label class="form-label fw-semibold" for="reply-text">Record a response in the database</label>
                        <textarea class="form-control mb-2" id="reply-text" name="reply_text" rows="4" maxlength="20000" required></textarea>
                        <button class="btn btn-success btn-sm" type="submit"><i class="bi bi-save me-1" aria-hidden="true"></i> Save response</button>
                    </form>
                    <div class="d-flex flex-wrap gap-2">
                        <form method="post" action="messages.php">
                            <?= getCSRFInput() ?>
                            <input type="hidden" name="action" value="update_read_status">
                            <input type="hidden" name="message_id" value="<?= (int) $activeMessage['id'] ?>">
                            <input type="hidden" name="filter" value="<?= htmlspecialchars($statusFilter, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="is_read" value="<?= empty($activeMessage['is_read']) ? '1' : '0' ?>">
                            <button class="btn btn-outline-primary btn-sm" type="submit"><?= empty($activeMessage['is_read']) ? 'Mark as read' : 'Mark as unread' ?></button>
                        </form>
                        <a class="btn btn-primary btn-sm" href="mailto:<?= htmlspecialchars($activeMessage['sender_email'], ENT_QUOTES, 'UTF-8') ?>?subject=<?= rawurlencode('Re: ' . $activeMessage['subject']) ?>"><i class="bi bi-reply me-1" aria-hidden="true"></i> Reply by email</a>
                        <form method="post" action="messages.php" onsubmit="return confirm('Permanently delete this contact message?');">
                            <?= getCSRFInput() ?>
                            <input type="hidden" name="action" value="delete_message">
                            <input type="hidden" name="message_id" value="<?= (int) $activeMessage['id'] ?>">
                            <input type="hidden" name="filter" value="<?= htmlspecialchars($statusFilter, ENT_QUOTES, 'UTF-8') ?>">
                            <button class="btn btn-outline-danger btn-sm" type="submit"><i class="bi bi-trash me-1" aria-hidden="true"></i> Delete</button>
                        </form>
                    </div>
                <?php else: ?>
                    <h2 class="h5 fw-bold mb-2">Message details</h2>
                    <p class="text-muted mb-0">Choose a message from the inbox to review it and update its status.</p>
                <?php endif; ?>
            </section>
        </div>
    </div>
</main>
<?php require __DIR__ . '/admin-footer.php'; ?>
</body>
</html>
