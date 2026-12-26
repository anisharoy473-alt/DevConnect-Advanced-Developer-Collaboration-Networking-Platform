<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$currentUser = require_auth();
$uid = (int) $currentUser['id'];

$projectId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$projSvc = new Project();
$project = $projectId > 0 ? $projSvc->findById($projectId) : null;

if (!$project) {
    set_flash('error', 'Project not found.');
    redirect('projects.php');
}
if (!$projSvc->isMember($projectId, $uid)) {
    set_flash('warning', 'Only project team members can access the discussion room.');
    redirect('project-details.php?id=' . $projectId);
}

$isOwner = (int) $project['owner_id'] === $uid;
$pageTitle = 'Room · ' . $project['title'];
$extraJs = ['room.js'];
$hideFooter = true;
require BASE_PATH . '/includes/header.php';
?>
<div class="container py-4">
    <div class="room-container" id="roomApp" data-project-id="<?= $projectId ?>" data-is-owner="<?= $isOwner ? '1' : '0' ?>">
        <!-- Chat Panel -->
        <div class="room-chat-card">
            <div class="room-header">
                <div class="d-flex align-items-center gap-3 min-w-0">
                    <a href="<?= e(url('project-details.php?id=' . $projectId)) ?>" class="notif-btn" title="Back to project"><i class="fa-solid fa-arrow-left"></i></a>
                    <div class="min-w-0">
                        <h1 class="h6 fw-bold mb-0 text-truncate"><?= e($project['title']) ?></h1>
                        <div class="small text-teal"><i class="fa-solid fa-circle me-1" style="font-size:7px;"></i>Team Discussion Room · AJAX Live Sync (3s)</div>
                    </div>
                </div>
                <span class="badge rounded-pill" style="background:rgba(139,124,255,.16);color:#DDD6FE;"><?= count($project['members']) ?> members</span>
            </div>

            <div class="room-messages" id="roomMessagesList">
                <div class="text-center py-4 small text-secondary-dc">Loading discussion history…</div>
            </div>

            <div class="room-composer">
                <div id="replyBanner" class="d-none align-items-center justify-content-between small px-3 py-1 mb-2 rounded-2" style="background:rgba(139,124,255,.15);color:#DDD6FE;">
                    <span id="replyBannerText">Replying…</span>
                    <button type="button" class="btn btn-link btn-sm p-0 text-light" id="cancelReplyBtn"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <form id="roomMessageForm" class="d-flex flex-column gap-2">
                    <input type="hidden" id="replyToId" value="">
                    <div class="d-flex gap-2">
                        <textarea class="form-control dc-textarea" id="roomMessageInput" rows="2" maxlength="2500" placeholder="Write a message to your team… (Enter to send, Shift+Enter for newline)" required></textarea>
                        <button type="submit" class="btn btn-dc-primary px-4 align-self-end"><i class="fa-solid fa-paper-plane"></i></button>
                    </div>
                    <?php if ($isOwner): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="asAnnouncementChk">
                            <label class="form-check-label small text-secondary-dc" for="asAnnouncementChk">Post as highlighted project announcement</label>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Room Members Sidebar -->
        <aside class="dc-card p-3 align-self-start">
            <h6 class="fw-bold small text-uppercase text-muted-dc mb-3">Active Team (<?= count($project['members']) ?>)</h6>
            <div class="d-grid gap-2 mb-3">
                <?php foreach ($project['members'] as $m): ?>
                    <a href="<?= e(url('developer-profile.php?id=' . (int) $m['user_id'])) ?>" class="d-flex align-items-center gap-2 p-2 rounded-3" style="background:#111827;">
                        <img src="<?= e(avatar_url($m['avatar'] ?? null, (string) $m['full_name'])) ?>" alt="" class="mini-avatar" style="width:34px;height:34px;">
                        <div class="min-w-0">
                            <div class="small fw-semibold text-light text-truncate"><?= e($m['full_name']) ?></div>
                            <div class="text-muted-dc" style="font-size:11px;"><?= e(ucfirst($m['role'])) ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if (!empty($project['github_repo_url'])): ?>
                <a href="<?= e(safe_url($project['github_repo_url'])) ?>" target="_blank" rel="noopener" class="btn btn-dc-secondary btn-sm w-100">
                    <i class="fa-brands fa-github me-1"></i>Open Repository
                </a>
            <?php endif; ?>
        </aside>
    </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
