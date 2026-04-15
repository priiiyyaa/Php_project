<?php
require_once 'db.php';
requireLogin();

$message = '';
$messageType = 'success';
$canManageNotices = isAdmin() || ($_SESSION['role'] === 'teacher');
$canLikeNotices = !isAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_notice' && $canManageNotices) {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');

        if ($title !== '' && $content !== '') {
            $stmt = $conn->prepare('INSERT INTO notices (title, content, created_by) VALUES (?, ?, ?)');
            $stmt->bind_param('ssi', $title, $content, $_SESSION['user_id']);
            $stmt->execute();
            $message = 'Notice added successfully.';
        } else {
            $message = 'Title and content are required.';
            $messageType = 'error';
        }
    }

    if ($action === 'update_notice' && $canManageNotices) {
        $noticeId = (int) ($_POST['notice_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');

        if ($noticeId > 0 && $title !== '' && $content !== '') {
            $stmt = $conn->prepare('UPDATE notices SET title = ?, content = ? WHERE id = ?');
            $stmt->bind_param('ssi', $title, $content, $noticeId);
            $stmt->execute();
            $message = 'Notice updated successfully.';
        } else {
            $message = 'Unable to update notice.';
            $messageType = 'error';
        }
    }

    if ($action === 'delete_notice' && $canManageNotices) {
        $noticeId = (int) ($_POST['notice_id'] ?? 0);

        if ($noticeId > 0) {
            $stmt = $conn->prepare('DELETE FROM notices WHERE id = ?');
            $stmt->bind_param('i', $noticeId);
            $stmt->execute();
            $message = 'Notice deleted successfully.';
        }
    }

    if ($action === 'like_notice' && $canLikeNotices) {
        $noticeId = (int) ($_POST['notice_id'] ?? 0);
        $userId = (int) $_SESSION['user_id'];

        if ($noticeId > 0) {
            $checkStmt = $conn->prepare('SELECT id FROM likes WHERE notice_id = ? AND user_id = ? LIMIT 1');
            $checkStmt->bind_param('ii', $noticeId, $userId);
            $checkStmt->execute();
            $existingLike = $checkStmt->get_result();

            if ($existingLike->num_rows > 0) {
                $deleteStmt = $conn->prepare('DELETE FROM likes WHERE notice_id = ? AND user_id = ?');
                $deleteStmt->bind_param('ii', $noticeId, $userId);
                $deleteStmt->execute();
                $message = 'Notice unliked.';
            } else {
                $insertStmt = $conn->prepare('INSERT INTO likes (notice_id, user_id) VALUES (?, ?)');
                $insertStmt->bind_param('ii', $noticeId, $userId);
                $insertStmt->execute();
                $message = 'Notice liked.';
            }
        }
    }
}

$userId = (int) $_SESSION['user_id'];
$notices = $conn->query("
    SELECT 
        notices.id,
        notices.title,
        notices.content,
        notices.created_at,
        users.name AS creator_name,
        COUNT(DISTINCT likes.id) AS total_likes,
        MAX(CASE WHEN likes.user_id = {$userId} THEN 1 ELSE 0 END) AS liked_by_user
    FROM notices
    LEFT JOIN users ON notices.created_by = users.id
    LEFT JOIN likes ON notices.id = likes.notice_id
    GROUP BY notices.id, notices.title, notices.content, notices.created_at, users.name
    ORDER BY notices.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | GBU Notice Board</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="dashboard-page">
    <header class="topbar">
        <div>
            <p class="eyebrow">Gautam Buddha University</p>
            <h1>
                <?php
                if (isAdmin()) {
                    echo 'Admin Dashboard';
                } elseif ($_SESSION['role'] === 'teacher') {
                    echo 'Teacher Dashboard';
                } else {
                    echo 'Student Dashboard';
                }
                ?>
            </h1>
        </div>
        <div class="topbar-actions">
            <div class="welcome-box">
                <strong><?php echo htmlspecialchars($_SESSION['name']); ?></strong>
                <span><?php echo ucfirst(htmlspecialchars($_SESSION['role'])); ?></span>
            </div>
            <a href="logout.php" class="btn btn-secondary">Logout</a>
        </div>
    </header>

    <main class="dashboard-layout">
        <?php if ($canManageNotices): ?>
            <section class="panel notice-form-panel">
                <h2>Create Notice</h2>
                <form method="POST" class="notice-form">
                    <input type="hidden" name="action" value="add_notice">
                    <label>
                        <span>Notice Title</span>
                        <input type="text" name="title" placeholder="Enter notice title" required>
                    </label>
                    <label>
                        <span>Description</span>
                        <textarea name="content" rows="6" placeholder="Write notice details..." required></textarea>
                    </label>
                    <button type="submit" class="btn btn-primary">Publish Notice</button>
                </form>
            </section>
        <?php endif; ?>

        <section class="panel notice-list-panel">
            <div class="section-header">
                <h2>Latest Notices</h2>
                <p>See published notices with dates and engagement.</p>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert <?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <div class="notice-list">
                <?php if ($notices && $notices->num_rows > 0): ?>
                    <?php while ($notice = $notices->fetch_assoc()): ?>
                        <article class="notice-card">
                            <div class="notice-head">
                                <div>
                                    <h3><?php echo htmlspecialchars($notice['title']); ?></h3>
                                    <p class="meta">
                                        Posted on <?php echo date('d M Y, h:i A', strtotime($notice['created_at'])); ?>
                                        by <?php echo htmlspecialchars($notice['creator_name'] ?? 'Admin'); ?>
                                    </p>
                                </div>
                                <?php if ($canLikeNotices): ?>
                                    <div class="like-badge"><?php echo (int) $notice['total_likes']; ?> likes</div>
                                <?php endif; ?>
                            </div>

                            <p class="notice-content"><?php echo nl2br(htmlspecialchars($notice['content'])); ?></p>

                            <div class="notice-actions">
                                <?php if ($canLikeNotices): ?>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="like_notice">
                                        <input type="hidden" name="notice_id" value="<?php echo (int) $notice['id']; ?>">
                                        <button type="submit" class="btn <?php echo ((int) $notice['liked_by_user'] === 1) ? 'btn-accent' : 'btn-outline'; ?>">
                                            <?php echo ((int) $notice['liked_by_user'] === 1) ? 'Unlike' : 'Like'; ?>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($canManageNotices): ?>
                                    <button type="button" class="btn btn-outline edit-toggle" data-target="edit-<?php echo (int) $notice['id']; ?>">
                                        Edit
                                    </button>

                                    <form method="POST" onsubmit="return confirm('Delete this notice?');">
                                        <input type="hidden" name="action" value="delete_notice">
                                        <input type="hidden" name="notice_id" value="<?php echo (int) $notice['id']; ?>">
                                        <button type="submit" class="btn btn-danger">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>

                            <?php if ($canManageNotices): ?>
                                <form method="POST" class="edit-form hidden" id="edit-<?php echo (int) $notice['id']; ?>">
                                    <input type="hidden" name="action" value="update_notice">
                                    <input type="hidden" name="notice_id" value="<?php echo (int) $notice['id']; ?>">
                                    <label>
                                        <span>Edit Title</span>
                                        <input type="text" name="title" value="<?php echo htmlspecialchars($notice['title']); ?>" required>
                                    </label>
                                    <label>
                                        <span>Edit Content</span>
                                        <textarea name="content" rows="4" required><?php echo htmlspecialchars($notice['content']); ?></textarea>
                                    </label>
                                    <button type="submit" class="btn btn-primary">Update Notice</button>
                                </form>
                            <?php endif; ?>
                        </article>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>No notices yet</h3>
                        <p>Admin or teacher can publish the first university notice from this dashboard.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <script src="assets/js/app.js"></script>
</body>
</html>
