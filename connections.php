<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$currentUser = require_auth();
$uid = (int) $currentUser['id'];

$devSvc = new Developer();
$conns = $devSvc->getConnectionsForUser($uid);

$isDashboardLayout = true;
$pageTitle = 'Developer Connections';
$extraCss = ['dashboard.css'];
$hideFooter = true;
require BASE_PATH . '/includes/header.php';
?>
<div class="dash-layout">
    <?php require BASE_PATH . '/includes/sidebar.php'; ?>
    <main class="dash-main">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">My Developer Network</h1>
                <p class="small mb-0">Build lasting connections with fellow engineers across projects.</p>
            </div>
            <a href="<?= e(url('developers.php')) ?>" class="btn btn-dc-primary btn-sm"><i class="fa-solid fa-user-plus me-1"></i>Discover Developers</a>
        </div>

        <?php if (!empty($conns['incoming'])): ?>
            <div class="mb-4">
                <h5 class="fw-bold fs-6 mb-3">Pending Requests (<?= count($conns['incoming']) ?>)</h5>
                <div class="row g-3">
                    <?php foreach ($conns['incoming'] as $c): ?>
                        <div class="col-md-6 col-xl-4" data-conn-card="<?= (int) $c['connection_id'] ?>">
                            <div class="dc-card p-3 d-flex flex-column gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= e(avatar_url($c['avatar'] ?? null, (string) $c['full_name'])) ?>" alt="" class="dev-card-avatar" style="width:48px;height:48px;">
                                    <div class="min-w-0">
                                        <a href="<?= e(url('developer-profile.php?id=' . (int) $c['id'])) ?>" class="fw-bold small text-light d-block text-truncate"><?= e($c['full_name']) ?></a>
                                        <div class="text-muted-dc small text-truncate"><?= e($c['headline'] ?: '@' . $c['username']) ?></div>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-dc-primary btn-sm flex-grow-1" data-conn-respond="<?= (int) $c['connection_id'] ?>" data-conn-action="accept">Accept</button>
                                    <button type="button" class="btn btn-dc-secondary btn-sm flex-grow-1" data-conn-respond="<?= (int) $c['connection_id'] ?>" data-conn-action="reject">Decline</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <h5 class="fw-bold fs-6 mb-3">Connections (<?= count($conns['accepted']) ?>)</h5>
        <?php if (empty($conns['accepted'])): ?>
            <div class="dc-empty-state mb-4"><div class="dc-empty-icon"><i class="fa-solid fa-user-group"></i></div><h5>No connections yet</h5><p class="mb-3">Start connecting with developers whose work inspires you.</p><a href="<?= e(url('developers.php')) ?>" class="btn btn-dc-primary">Explore Developers</a></div>
        <?php else: ?>
            <div class="row g-3 mb-4">
                <?php foreach ($conns['accepted'] as $c): ?>
                    <?php $mutual = $devSvc->getMutualConnectionCount($uid, (int) $c['id']); ?>
                    <div class="col-md-6 col-xl-4" data-conn-card="<?= (int) $c['connection_id'] ?>">
                        <div class="dc-card p-3">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <img src="<?= e(avatar_url($c['avatar'] ?? null, (string) $c['full_name'])) ?>" alt="" class="dev-card-avatar" style="width:48px;height:48px;">
                                <div class="min-w-0">
                                    <a href="<?= e(url('developer-profile.php?id=' . (int) $c['id'])) ?>" class="fw-bold small text-light d-block text-truncate"><?= e($c['full_name']) ?></a>
                                    <div class="text-muted-dc small text-truncate">@<?= e($c['username']) ?><?= $mutual > 0 ? " · {$mutual} mutual" : '' ?></div>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-dc-teal btn-sm flex-grow-1" data-open-invite data-dev-id="<?= (int) $c['id'] ?>" data-dev-name="<?= e($c['full_name']) ?>">Invite</button>
                                <button type="button" class="btn btn-dc-ghost btn-sm text-danger" data-conn-respond="<?= (int) $c['connection_id'] ?>" data-conn-action="remove" title="Remove connection"><i class="fa-solid fa-user-minus"></i></button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($conns['outgoing'])): ?>
            <h6 class="fw-bold text-muted-dc small text-uppercase mb-3">Sent Requests (<?= count($conns['outgoing']) ?>)</h6>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($conns['outgoing'] as $c): ?>
                    <span class="badge rounded-pill px-3 py-2" style="background:#172033;border:1px solid rgba(255,255,255,.1);color:#CBD5E1;">
                        <?= e($c['full_name']) ?> <span class="text-muted-dc ms-1">· Pending</span>
                    </span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
