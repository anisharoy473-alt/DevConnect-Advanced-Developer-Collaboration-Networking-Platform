<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$currentUser = require_auth();
$uid = (int) $currentUser['id'];

$svc = new NotificationService();
$filterUnread = (($_GET['filter'] ?? '') === 'unread');
$items = $svc->getForUser($uid, 50, 0, $filterUnread);

$isDashboardLayout = true;
$pageTitle = 'Notifications';
$extraCss = ['dashboard.css'];
$hideFooter = true;
require BASE_PATH . '/includes/header.php';
?>
<div class="dash-layout">
    <?php require BASE_PATH . '/includes/sidebar.php'; ?>
    <main class="dash-main">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">Notifications</h1>
                <p class="small mb-0">Stay updated on invitations, team room messages, connections, and reviews.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= e(url('notifications.php')) ?>" class="filter-chip <?= !$filterUnread ? 'active' : '' ?>">All</a>
                <a href="<?= e(url('notifications.php?filter=unread')) ?>" class="filter-chip <?= $filterUnread ? 'active' : '' ?>">Unread Only</a>
                <button type="button" class="btn btn-dc-secondary btn-sm" id="pageMarkAllReadBtn">Mark All Read</button>
            </div>
        </div>

        <?php if (empty($items)): ?>
            <div class="dc-empty-state"><div class="dc-empty-icon"><i class="fa-regular fa-bell"></i></div><h5>You're all caught up!</h5><p class="mb-0">No notifications to display.</p></div>
        <?php else: ?>
            <div class="dc-card overflow-hidden">
                <?php foreach ($items as $n): ?>
                    <a href="<?= e($n['link'] ?: url('notifications.php')) ?>" class="notif-item p-3 <?= empty($n['is_read']) ? 'unread' : '' ?>" data-notif-id="<?= (int) $n['id'] ?>">
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div>
                                <div class="fw-semibold small text-light mb-1"><?= e($n['title']) ?></div>
                                <div class="small text-secondary-dc"><?= e($n['message']) ?></div>
                            </div>
                            <span class="text-muted-dc small flex-shrink-0"><?= e(time_ago($n['created_at'])) ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
