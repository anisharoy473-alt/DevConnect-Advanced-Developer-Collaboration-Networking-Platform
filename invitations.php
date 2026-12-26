<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$currentUser = require_auth();
$uid = (int) $currentUser['id'];

$invSvc = new InvitationService();
$received = $invSvc->getReceived($uid);
$sent = $invSvc->getSent($uid);

$isDashboardLayout = true;
$pageTitle = 'Collaboration Invitations';
$extraCss = ['dashboard.css'];
$hideFooter = true;
require BASE_PATH . '/includes/header.php';
?>
<div class="dash-layout">
    <?php require BASE_PATH . '/includes/sidebar.php'; ?>
    <main class="dash-main">
        <div class="mb-4">
            <h1 class="h3 fw-bold mb-1">Collaboration Invitations</h1>
            <p class="small mb-0">Manage project invites and join requests with atomic team membership updates.</p>
        </div>

        <ul class="nav nav-pills gap-2 mb-4" role="tablist">
            <li class="nav-item"><button class="filter-chip active" data-bs-toggle="pill" data-bs-target="#tabReceived" type="button">Received (<?= count($received) ?>)</button></li>
            <li class="nav-item"><button class="filter-chip" data-bs-toggle="pill" data-bs-target="#tabSent" type="button">Sent (<?= count($sent) ?>)</button></li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="tabReceived">
                <?php if (empty($received)): ?>
                    <div class="dc-empty-state"><div class="dc-empty-icon"><i class="fa-regular fa-envelope-open"></i></div><h5>No received invitations</h5><p class="mb-0">Keep your skills updated so project leads can discover and invite you.</p></div>
                <?php else: ?>
                    <div class="d-grid gap-3">
                        <?php foreach ($received as $inv): ?>
                            <div class="dc-card p-4 d-flex flex-column flex-md-row justify-content-between gap-3" data-inv-card="<?= (int) $inv['id'] ?>">
                                <div class="d-flex gap-3">
                                    <img src="<?= e(avatar_url($inv['sender_avatar'] ?? null, (string) $inv['sender_name'])) ?>" alt="" class="nav-avatar" style="width:48px;height:48px;">
                                    <div>
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                            <strong class="text-light"><?= e($inv['sender_name']) ?></strong>
                                            <span class="small text-muted-dc"><?= $inv['direction'] === 'invite' ? 'invited you to' : 'requested to join' ?></span>
                                            <a href="<?= e(url('project-details.php?id=' . (int) $inv['project_id'])) ?>" class="fw-semibold text-teal"><?= e($inv['project_title']) ?></a>
                                            <span class="badge rounded-pill" style="background:rgba(139,124,255,.16);color:#DDD6FE;font-size:11px;"><?= e($inv['role_offered']) ?></span>
                                        </div>
                                        <?php if (!empty($inv['message'])): ?><p class="small text-secondary-dc mb-2"><?= e($inv['message']) ?></p><?php endif; ?>
                                        <div class="text-muted-dc" style="font-size:12px;">Sent <?= e(time_ago($inv['sent_at'])) ?> · Status: <span class="fw-semibold text-light" data-inv-status><?= e(ucfirst($inv['status'])) ?></span></div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-shrink-0" data-inv-actions>
                                    <?php if ($inv['status'] === 'pending'): ?>
                                        <button type="button" class="btn btn-dc-primary btn-sm px-3" data-inv-respond="<?= (int) $inv['id'] ?>" data-inv-action="accept">Accept</button>
                                        <button type="button" class="btn btn-dc-secondary btn-sm px-3" data-inv-respond="<?= (int) $inv['id'] ?>" data-inv-action="reject">Reject</button>
                                    <?php elseif ($inv['status'] === 'accepted'): ?>
                                        <a href="<?= e(url('project-room.php?id=' . (int) $inv['project_id'])) ?>" class="btn btn-dc-teal btn-sm">Open Room</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tab-pane fade" id="tabSent">
                <?php if (empty($sent)): ?>
                    <div class="dc-empty-state"><div class="dc-empty-icon"><i class="fa-solid fa-paper-plane"></i></div><h5>No sent invitations yet</h5><a href="<?= e(url('developers.php')) ?>" class="btn btn-dc-primary mt-2">Find Teammates</a></div>
                <?php else: ?>
                    <div class="d-grid gap-3">
                        <?php foreach ($sent as $inv): ?>
                            <div class="dc-card p-4 d-flex flex-column flex-md-row justify-content-between gap-3" data-inv-card="<?= (int) $inv['id'] ?>">
                                <div class="d-flex gap-3">
                                    <img src="<?= e(avatar_url($inv['receiver_avatar'] ?? null, (string) $inv['receiver_name'])) ?>" alt="" class="nav-avatar" style="width:48px;height:48px;">
                                    <div>
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                            <span class="small text-muted-dc"><?= $inv['direction'] === 'invite' ? 'Invited' : 'Requested to join' ?></span>
                                            <strong class="text-light"><?= e($inv['receiver_name']) ?></strong>
                                            <span class="small text-muted-dc">for</span>
                                            <a href="<?= e(url('project-details.php?id=' . (int) $inv['project_id'])) ?>" class="fw-semibold text-teal"><?= e($inv['project_title']) ?></a>
                                        </div>
                                        <?php if (!empty($inv['message'])): ?><p class="small text-secondary-dc mb-2"><?= e($inv['message']) ?></p><?php endif; ?>
                                        <div class="text-muted-dc" style="font-size:12px;">Sent <?= e(time_ago($inv['sent_at'])) ?> · Status: <span class="fw-semibold text-light" data-inv-status><?= e(ucfirst($inv['status'])) ?></span></div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-shrink-0" data-inv-actions>
                                    <?php if ($inv['status'] === 'pending'): ?>
                                        <button type="button" class="btn btn-outline-danger btn-sm" data-inv-respond="<?= (int) $inv['id'] ?>" data-inv-action="cancel">Cancel</button>
                                    <?php elseif ($inv['status'] === 'accepted'): ?>
                                        <a href="<?= e(url('project-room.php?id=' . (int) $inv['project_id'])) ?>" class="btn btn-dc-teal btn-sm">Open Room</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
