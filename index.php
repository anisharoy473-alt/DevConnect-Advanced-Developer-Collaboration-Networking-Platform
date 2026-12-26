<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Build Together. Create Something Bigger.';
$dbReady = Database::isReady();

$stats = [
    'developers' => 0,
    'active_projects' => 0,
    'collaborations' => 0,
    'opportunities' => 0,
];
$featuredDevs = [];
$featuredProjects = [];
$popularTechs = [];

if ($dbReady) {
    $db = Database::getInstance();
    $stats = [
        'developers' => (int) $db->fetchValue("SELECT COUNT(*) FROM users WHERE status = 'active'"),
        'active_projects' => (int) $db->fetchValue("SELECT COUNT(*) FROM projects WHERE status IN ('open','in_progress')"),
        'collaborations' => (int) $db->fetchValue("SELECT COUNT(*) FROM collaboration_invitations WHERE status = 'accepted'"),
        'opportunities' => (int) $db->fetchValue("SELECT COALESCE(SUM(open_positions), 0) FROM projects WHERE status IN ('open','in_progress')"),
    ];
    $featuredDevs = (new Developer())->getFeatured(6);
    $featuredProjects = (new Project())->getFeatured(6);
    $popularTechs = $db->fetchAll(
        'SELECT s.name, s.slug, s.icon_class,
                (SELECT COUNT(*) FROM user_skills us WHERE us.skill_id = s.id) +
                (SELECT COUNT(*) FROM project_skills ps WHERE ps.skill_id = s.id) AS usage_count
         FROM skills s
         ORDER BY usage_count DESC, s.name ASC
         LIMIT 12'
    );
}

require BASE_PATH . '/includes/header.php';
?>

<?php if (!$dbReady): ?>
<div class="container mt-4">
    <div class="alert border-0 rounded-4 p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3" style="background:rgba(139,124,255,.15);border:1px solid rgba(139,124,255,.35)!important;">
        <div>
            <h5 class="mb-1 text-light font-heading"><i class="fa-solid fa-database text-teal me-2"></i>First-Time Setup Required</h5>
            <p class="mb-0 small">The <code>devconnect_db</code> database isn't initialized yet. Run the one-click automatic installer to create all tables and sample data.</p>
        </div>
        <a href="<?= e(url('install.php')) ?>" class="btn btn-dc-primary flex-shrink-0">Run Installer Now →</a>
    </div>
</div>
<?php endif; ?>

<!-- ==================== HERO SECTION ==================== -->
<section class="dc-hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="section-eyebrow">
                    <i class="fa-solid fa-sparkles"></i> Developer Collaboration Platform
                </div>
                <h1 class="hero-title">
                    Your Next Great Project Starts With <span class="text-gradient">The Right People.</span>
                </h1>
                <p class="hero-subtitle">
                    Discover talented developers, build meaningful connections, find your next teammate and turn ambitious ideas into real projects.
                </p>
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="<?= e(url('developers.php')) ?>" class="btn btn-dc-primary btn-lg px-4">
                        <i class="fa-solid fa-users me-2"></i>Find Your Teammates
                    </a>
                    <a href="<?= e(url('projects.php')) ?>" class="btn btn-dc-secondary btn-lg px-4">
                        <i class="fa-solid fa-compass me-2"></i>Explore Projects
                    </a>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-4 small text-secondary-dc pt-1">
                    <span><i class="fa-brands fa-github text-teal me-1"></i>Real GitHub Sync</span>
                    <span><i class="fa-solid fa-wand-magic-sparkles text-accent me-1"></i>Weighted Skill Matching</span>
                    <span><i class="fa-solid fa-comments text-teal me-1"></i>Project Rooms</span>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-visual-wrap">
                    <img src="<?= e(asset('images/hero-collab.jpg')) ?>" alt="Developers collaborating in a modern studio">
                    <div class="hero-float-top">
                        <i class="fa-solid fa-circle text-success me-2" style="font-size:8px;"></i>
                        <?= $stats['opportunities'] ?> Open Positions Live
                    </div>
                    <div class="hero-float-card">
                        <div class="kpi-icon kpi-icon-teal"><i class="fa-solid fa-handshake"></i></div>
                        <div>
                            <div class="fw-bold small text-light">Smart Skill Matching</div>
                            <div class="text-secondary-dc" style="font-size:12px;">Transparent PHP weighted engine</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==================== LIVE PLATFORM STATS ==================== -->
<section class="pb-5">
    <div class="container">
        <div class="row g-3 g-md-4">
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-value" data-counter="<?= $stats['developers'] ?>">0</div>
                    <div class="stat-label">Registered Developers</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-value" data-counter="<?= $stats['active_projects'] ?>">0</div>
                    <div class="stat-label">Active Projects</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-value" data-counter="<?= $stats['collaborations'] ?>">0</div>
                    <div class="stat-label">Successful Collaborations</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-value" data-counter="<?= $stats['opportunities'] ?>">0</div>
                    <div class="stat-label">Available Opportunities</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==================== FEATURED DEVELOPERS ==================== -->
<section class="dc-section dc-section-alt" id="featured-developers">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-5">
            <div>
                <div class="section-eyebrow"><i class="fa-solid fa-code"></i> Talent Network</div>
                <h2 class="fw-bold mb-1">Featured Developers</h2>
                <p class="mb-0">Connect directly with real registered profiles loaded live from MySQL.</p>
            </div>
            <a href="<?= e(url('developers.php')) ?>" class="btn btn-dc-secondary">View All Developers <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>

        <?php if (empty($featuredDevs)): ?>
            <div class="dc-empty-state">
                <div class="dc-empty-icon"><i class="fa-solid fa-user-plus"></i></div>
                <h5>No developers registered yet</h5>
                <p class="mb-3">Be the first builder to join DevConnect or run the database installer.</p>
                <a href="<?= e(url('register.php')) ?>" class="btn btn-dc-primary">Create Profile</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($featuredDevs as $dev): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="dc-card dc-card-hover dev-card">
                            <div class="d-flex align-items-start gap-3 mb-3">
                                <img src="<?= e(avatar_url($dev['avatar'] ?? null, (string) $dev['full_name'])) ?>" alt="<?= e($dev['full_name']) ?>" class="dev-card-avatar">
                                <div class="min-w-0 flex-grow-1">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <h5 class="mb-0 fs-6 fw-bold text-truncate"><?= e($dev['full_name']) ?></h5>
                                        <?php if (!empty($dev['is_verified'])): ?>
                                            <i class="fa-solid fa-circle-check text-teal small" title="Verified Developer"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small text-muted-dc mb-2">@<?= e($dev['github_username'] ?: $dev['username']) ?></div>
                                    <span class="status-pill <?= e(availability_badge_class((string) ($dev['availability_status'] ?? 'Available'))) ?>">
                                        <?= e($dev['availability_status'] ?? 'Available') ?>
                                    </span>
                                </div>
                            </div>
                            <p class="small text-secondary-dc line-clamp-2 mb-3"><?= e($dev['bio'] ?: ($dev['headline'] ?: 'Developer ready to collaborate on exciting projects.')) ?></p>
                            <div class="d-flex flex-wrap gap-1 mb-3">
                                <?php foreach (array_slice($dev['skills'] ?? [], 0, 4) as $sk): ?>
                                    <span class="skill-chip"><?= e($sk['name']) ?></span>
                                <?php endforeach; ?>
                            </div>
                            <div class="mt-auto pt-3 border-top border-subtle d-flex align-items-center justify-content-between">
                                <span class="small text-muted-dc"><i class="fa-solid fa-layer-group me-1"></i><?= e($dev['developer_level'] ?? 'Intermediate') ?></span>
                                <a href="<?= e(url('developer-profile.php?id=' . (int) $dev['id'])) ?>" class="btn btn-dc-teal btn-sm">View Profile</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ==================== FEATURED PROJECTS ==================== -->
<section class="dc-section" id="featured-projects">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-5">
            <div>
                <div class="section-eyebrow"><i class="fa-solid fa-rocket"></i> Build Together</div>
                <h2 class="fw-bold mb-1">Featured Projects</h2>
                <p class="mb-0">Join ambitious open-source tools, startups, hackathons, and research builds.</p>
            </div>
            <a href="<?= e(url('projects.php')) ?>" class="btn btn-dc-secondary">Explore All Projects <i class="fa-solid fa-arrow-right ms-1"></i></a>
        </div>

        <?php if (empty($featuredProjects)): ?>
            <div class="dc-empty-state">
                <div class="dc-empty-icon"><i class="fa-solid fa-diagram-project"></i></div>
                <h5>No projects published yet</h5>
                <p class="mb-3">Launch your project idea and start recruiting teammates.</p>
                <a href="<?= e(url('create-project.php')) ?>" class="btn btn-dc-primary">Create Project</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($featuredProjects as $idx => $proj): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="dc-card dc-card-hover project-card">
                            <div class="project-cover-wrap">
                                <img src="<?= e(project_cover_url($proj['cover_image'] ?? null, $idx)) ?>" alt="<?= e($proj['title']) ?>">
                                <div class="project-cover-overlay">
                                    <span class="status-pill <?= e(project_status_class((string) $proj['status'])) ?>"><?= e(project_status_label((string) $proj['status'])) ?></span>
                                    <span class="badge rounded-pill" style="background:rgba(11,16,32,.82);color:#E2E8F0;border:1px solid rgba(255,255,255,.12);"><?= e($proj['category']) ?></span>
                                </div>
                            </div>
                            <div class="project-card-body">
                                <h5 class="fw-bold fs-6 mb-2"><?= e($proj['title']) ?></h5>
                                <p class="small text-secondary-dc line-clamp-2 mb-3"><?= e($proj['short_description']) ?></p>
                                <div class="d-flex flex-wrap gap-1 mb-3">
                                    <?php foreach (array_slice($proj['skills'] ?? [], 0, 4) as $sk): ?>
                                        <span class="skill-chip"><?= e($sk['name']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <div class="d-flex align-items-center justify-content-between small text-muted-dc mb-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?= e(avatar_url($proj['owner_avatar'] ?? null, (string) $proj['owner_name'])) ?>" alt="<?= e($proj['owner_name']) ?>" class="mini-avatar">
                                        <span><?= e($proj['owner_name']) ?></span>
                                    </div>
                                    <span><i class="fa-solid fa-users me-1"></i><?= (int) $proj['current_team_size'] ?>/<?= (int) $proj['team_size'] ?></span>
                                </div>
                                <div class="mt-auto pt-3 border-top border-subtle d-flex align-items-center justify-content-between">
                                    <span class="small fw-semibold text-teal"><?= (int) $proj['open_positions'] ?> open <?= (int) $proj['open_positions'] === 1 ? 'role' : 'roles' ?></span>
                                    <a href="<?= e(url('project-details.php?id=' . (int) $proj['id'])) ?>" class="btn btn-dc-primary btn-sm px-3">Join Project</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ==================== HOW IT WORKS ==================== -->
<section class="dc-section dc-section-alt" id="how-it-works">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-eyebrow"><i class="fa-solid fa-route"></i> Simple Workflow</div>
            <h2 class="fw-bold mb-2">How DevConnect Works</h2>
            <p class="mx-auto" style="max-width:560px;">Go from a solo idea to a coordinated, shipping engineering team in four clear steps.</p>
        </div>
        <div class="row g-4">
            <?php
            $steps = [
                ['01', 'Create Your Developer Profile', 'Highlight your primary tech stack, proficiency levels, availability, and portfolio links so teams find you quickly.'],
                ['02', 'Connect Your GitHub Account', 'Securely link GitHub via OAuth 2.0 to showcase public repositories, stars, forks, and real language charts.'],
                ['03', 'Discover Projects and Developers', 'Use AJAX-powered filters and our transparent weighted skill-matching engine to spot your best collaborators.'],
                ['04', 'Collaborate and Build Together', 'Send invitations, manage team membership, and chat inside private project discussion rooms.'],
            ];
            foreach ($steps as [$num, $title, $desc]):
            ?>
                <div class="col-md-6 col-lg-3">
                    <div class="dc-card p-4 h-100">
                        <div class="step-number"><?= e($num) ?></div>
                        <h5 class="fw-bold fs-6 mb-2"><?= e($title) ?></h5>
                        <p class="small mb-0"><?= e($desc) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ==================== POPULAR TECHNOLOGIES ==================== -->
<section class="dc-section">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-eyebrow"><i class="fa-solid fa-microchip"></i> Tech Ecosystem</div>
            <h2 class="fw-bold mb-2">Popular Technologies on DevConnect</h2>
            <p class="mb-0">Click any stack to explore developers building with it right now.</p>
        </div>
        <div class="d-flex flex-wrap justify-content-center gap-3">
            <?php
            $fallbackTechs = [
                ['name' => 'PHP', 'slug' => 'php', 'icon_class' => 'fa-brands fa-php'],
                ['name' => 'JavaScript', 'slug' => 'javascript', 'icon_class' => 'fa-brands fa-js'],
                ['name' => 'Python', 'slug' => 'python', 'icon_class' => 'fa-brands fa-python'],
                ['name' => 'MySQL', 'slug' => 'mysql', 'icon_class' => 'fa-solid fa-database'],
                ['name' => 'Docker', 'slug' => 'docker', 'icon_class' => 'fa-brands fa-docker'],
                ['name' => 'React', 'slug' => 'react', 'icon_class' => 'fa-brands fa-react'],
            ];
            foreach (!empty($popularTechs) ? $popularTechs : $fallbackTechs as $t):
            ?>
                <a href="<?= e(url('developers.php?skill=' . urlencode((string) $t['slug']))) ?>" class="tech-tile">
                    <i class="<?= e($t['icon_class'] ?: 'fa-solid fa-code') ?> text-accent"></i>
                    <span><?= e($t['name']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ==================== WHY DEVCONNECT + COMMUNITY ==================== -->
<section class="dc-section dc-section-alt" id="community">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="hero-visual-wrap" style="padding:8px;">
                    <img src="<?= e(asset('images/community-banner.jpg')) ?>" alt="Developer community brainstorming together" style="aspect-ratio:16/10;">
                </div>
            </div>
            <div class="col-lg-6">
                <div class="section-eyebrow"><i class="fa-solid fa-bolt"></i> Built for Builders</div>
                <h2 class="fw-bold mb-3">Why Developers Choose DevConnect</h2>
                <p class="mb-4">Everything is designed around real engineering workflows — no corporate fluff, no fake AI hype, just clear signals and fast collaboration.</p>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="dc-card p-3 h-100">
                            <div class="feature-icon-box mb-2" style="width:38px;height:38px;font-size:.95rem;"><i class="fa-solid fa-scale-balanced"></i></div>
                            <h6 class="fw-bold mb-1">Transparent Matching</h6>
                            <p class="small mb-0">Weighted compatibility scores showing matching and missing skills.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="dc-card p-3 h-100">
                            <div class="feature-icon-box mb-2" style="width:38px;height:38px;font-size:.95rem;color:#42D6C5;background:rgba(66,214,197,.14);border-color:rgba(66,214,197,.3);"><i class="fa-brands fa-github"></i></div>
                            <h6 class="fw-bold mb-1">Verified GitHub Context</h6>
                            <p class="small mb-0">Attach real repositories to projects and inspect language breakdowns.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="dc-card p-3 h-100">
                            <div class="feature-icon-box mb-2" style="width:38px;height:38px;font-size:.95rem;"><i class="fa-solid fa-shield-halved"></i></div>
                            <h6 class="fw-bold mb-1">Security-First Core</h6>
                            <p class="small mb-0">PDO prepared statements, CSRF tokens, bcrypt hashing & RBAC.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="dc-card p-3 h-100">
                            <div class="feature-icon-box mb-2" style="width:38px;height:38px;font-size:.95rem;color:#42D6C5;background:rgba(66,214,197,.14);border-color:rgba(66,214,197,.3);"><i class="fa-solid fa-star"></i></div>
                            <h6 class="fw-bold mb-1">Collaboration Reviews</h6>
                            <p class="small mb-0">Completed-project ratings for reliability, communication & code quality.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==================== TESTIMONIALS (CLEARLY MARKED SAMPLE) ==================== -->
<section class="dc-section">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-eyebrow"><i class="fa-solid fa-quote-left"></i> Community Voices · Sample Content</div>
            <h2 class="fw-bold mb-2">What Builders Are Saying</h2>
            <p class="small text-muted-dc mb-0">Illustrative sample testimonials showcasing how DevConnect teams collaborate.</p>
        </div>
        <div class="row g-4">
            <?php
            $testimonials = [
                ['Sample Quote', 'Finding a reliable backend engineer who also cares about clean REST APIs used to take weeks. The weighted skill matcher paired us in minutes.', 'Sample Developer — Backend Lead'],
                ['Sample Quote', 'Linking my GitHub repositories directly inside my DevConnect profile replaced awkward resume PDFs with real code and star counts.', 'Sample Developer — Full-Stack Builder'],
                ['Sample Quote', 'Having a dedicated discussion room with announcements and replies kept our hackathon team completely aligned from kickoff to demo.', 'Sample Developer — UI/UX Engineer'],
            ];
            foreach ($testimonials as [$tag, $quote, $author]):
            ?>
                <div class="col-md-4">
                    <div class="dc-card p-4 h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="stars-gold small"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></span>
                            <span class="badge rounded-pill" style="background:rgba(255,255,255,.06);color:#94A3B8;font-size:10px;"><?= e($tag) ?></span>
                        </div>
                        <p class="small flex-grow-1 mb-3">"<?= e($quote) ?>"</p>
                        <div class="small fw-semibold text-teal"><?= e($author) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ==================== CTA BANNER ==================== -->
<section class="pb-5 mb-4">
    <div class="container">
        <div class="cta-banner text-center">
            <h2 class="fw-bold mb-3">Ready To Build Something Bigger?</h2>
            <p class="mx-auto mb-4" style="max-width:560px;">Create your free developer profile, connect GitHub, and start shipping ambitious projects with teammates who complement your skills.</p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="<?= e(url('register.php')) ?>" class="btn btn-dc-primary btn-lg px-5">Get Started Free</a>
                <a href="<?= e(url('projects.php')) ?>" class="btn btn-dc-secondary btn-lg px-4">Browse Open Projects</a>
            </div>
        </div>
    </div>
</section>

<?php require BASE_PATH . '/includes/footer.php'; ?>
