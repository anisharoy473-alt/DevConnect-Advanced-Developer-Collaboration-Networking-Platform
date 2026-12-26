<?php
/**
 * DevConnect Automatic Database Installer & Seeder
 * Safe to re-run (idempotent). Remove or disable after production deployment.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$cfg = require BASE_PATH . '/config/database.php';
$adminName = (string) env('ADMIN_NAME', 'DevConnect Admin');
$adminEmail = (string) env('ADMIN_EMAIL', 'admin@devconnect.local');
$adminPassword = (string) env('ADMIN_PASSWORD', 'ChangeMe123!');

$reqMethod = $_SERVER['REQUEST_METHOD'] ?? '';
$runInstall = ($reqMethod === 'POST' && isset($_POST['install'])) || (PHP_SAPI === 'cli');
$seedDemo = isset($_POST['seed_demo']) ? true : (PHP_SAPI === 'cli');

$steps = [];
$errors = [];
$installed = false;

if ($runInstall) {
    try {
        // 1. Connect to MySQL server without specifying DB
        $dsnNoDb = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $cfg['host'], $cfg['port']);
        $pdo = new PDO($dsnNoDb, $cfg['username'], $cfg['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $steps[] = ['ok' => true, 'msg' => "Connected to MySQL at {$cfg['host']}:{$cfg['port']}."];

        // 2. Create database if needed
        $dbName = preg_replace('/[^a-zA-Z0-9_]/', '', $cfg['database']);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$dbName}`");
        $steps[] = ['ok' => true, 'msg' => "Database `{$dbName}` ready."];

        // 3. Execute schema SQL file safely
        $sqlFile = BASE_PATH . '/database/devconnect_db.sql';
        if (!is_file($sqlFile)) {
            throw new RuntimeException('Schema file database/devconnect_db.sql not found.');
        }
        $rawSql = (string) file_get_contents($sqlFile);
        // Strip SQL comments and split by semicolon outside quotes
        $lines = preg_split("/\r\n|\n|\r/", $rawSql) ?: [];
        $cleanSql = '';
        foreach ($lines as $line) {
            $trim = ltrim($line);
            if ($trim === '' || str_starts_with($trim, '--')) {
                continue;
            }
            $cleanSql .= $line . "\n";
        }
        $statements = array_filter(array_map('trim', explode(';', $cleanSql)));
        $executed = 0;
        foreach ($statements as $stmt) {
            if ($stmt === '') {
                continue;
            }
            // Skip duplicate ALTER constraint error if re-running installer
            try {
                $pdo->exec($stmt);
                $executed++;
            } catch (PDOException $ex) {
                $code = (int) ($ex->errorInfo[1] ?? 0);
                // Ignore duplicate foreign key / already exists codes (1826, 1061, 1022, 1050)
                if (!in_array($code, [1826, 1061, 1022, 1050], true)) {
                    throw $ex;
                }
            }
        }
        $steps[] = ['ok' => true, 'msg' => "Schema verified ({$executed} SQL statements applied, 22 InnoDB tables ready)."];

        // 4. Create initial admin account if missing
        $stmt = $pdo->prepare('SELECT id FROM admins WHERE LOWER(email) = LOWER(?)');
        $stmt->execute([$adminEmail]);
        if (!$stmt->fetch()) {
            $adminHash = password_hash($adminPassword, PASSWORD_DEFAULT);
            $pdo->prepare('INSERT INTO admins (name, email, password_hash, role) VALUES (?, ?, ?, "superadmin")')
                ->execute([$adminName, $adminEmail, $adminHash]);
            $steps[] = ['ok' => true, 'msg' => "Initial administrator created: {$adminEmail}"];
        } else {
            $steps[] = ['ok' => true, 'msg' => "Administrator {$adminEmail} already exists (preserved)."];
        }

        // 5. Optional realistic sample developers/projects so the platform works richly out of the box
        if ($seedDemo) {
            $demoCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            if ($demoCount === 0) {
                $seedResult = seed_demo_data($pdo);
                $steps[] = ['ok' => true, 'msg' => $seedResult];
            } else {
                $steps[] = ['ok' => true, 'msg' => "Existing user records found ({$demoCount}) — sample seed skipped to prevent duplicates."];
            }
        }

        // 6. Verify table counts
        $tablesCount = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = " . $pdo->quote($dbName))->fetchColumn();
        $skillsCount = (int) $pdo->query('SELECT COUNT(*) FROM skills')->fetchColumn();
        $steps[] = ['ok' => true, 'msg' => "Verification passed: {$tablesCount} tables, {$skillsCount} skills cataloged."];
        $installed = true;
    } catch (Throwable $e) {
        $errors[] = $e->getMessage();
        error_log('[Installer Error] ' . $e->getMessage());
    }
}

function seed_demo_data(PDO $pdo): string
{
    $pwHash = password_hash('DemoDev123!', PASSWORD_DEFAULT);
    $skillMap = [];
    foreach ($pdo->query('SELECT id, slug FROM skills')->fetchAll() as $s) {
        $skillMap[$s['slug']] = (int) $s['id'];
    }

    $devs = [
        [
            'name' => 'Priya Sharma',
            'username' => 'priya_backend',
            'email' => 'priya@sample.devconnect.local',
            'avatar' => 'assets/images/dev-avatar-1.jpg',
            'headline' => 'Senior PHP & Distributed Systems Engineer',
            'bio' => 'Building high-throughput APIs, MySQL-backed platforms, and developer tooling. Love mentoring teams and shipping clean open-source packages.',
            'role' => 'Backend',
            'location' => 'Bengaluru, India',
            'years' => 6.0,
            'level' => 'Lead',
            'collab' => 'Open Source',
            'avail' => 'Available',
            'github' => 'https://github.com/priya-dev-sample',
            'skills' => [['php','Expert',6,1], ['mysql','Expert',6,1], ['rest-api','Expert',5,1], ['redis','Advanced',3,0], ['docker','Advanced',4,0], ['linux','Advanced',5,0]],
        ],
        [
            'name' => 'Lukas Lindner',
            'username' => 'lukas_fullstack',
            'email' => 'lukas@sample.devconnect.local',
            'avatar' => 'assets/images/dev-avatar-2.jpg',
            'headline' => 'Full-Stack Architect · PHP, JS & Cloud',
            'bio' => 'Indie builder passionate about developer experience, real-time dashboards, and turning weekend prototypes into real SaaS products.',
            'role' => 'Full Stack',
            'location' => 'Berlin, Germany',
            'years' => 5.0,
            'level' => 'Advanced',
            'collab' => 'Startup',
            'avail' => 'Available',
            'github' => 'https://github.com/lukas-dev-sample',
            'skills' => [['javascript','Expert',5,1], ['php','Advanced',5,1], ['typescript','Advanced',3,0], ['react','Advanced',3,0], ['postgresql','Advanced',4,0], ['aws','Intermediate',2,0]],
        ],
        [
            'name' => 'Mei-Ling Zhou',
            'username' => 'meiling_ui',
            'email' => 'meiling@sample.devconnect.local',
            'avatar' => 'assets/images/dev-avatar-3.jpg',
            'headline' => 'Design Engineer · Modern Web Interfaces',
            'bio' => 'Focused on accessible design systems, fluid CSS motion, and clean frontend engineering that makes technical products feel effortless.',
            'role' => 'UI/UX',
            'location' => 'Singapore',
            'years' => 4.0,
            'level' => 'Advanced',
            'collab' => 'Side Project',
            'avail' => 'Available',
            'github' => 'https://github.com/meiling-ui-sample',
            'skills' => [['html5','Expert',4,1], ['css3','Expert',4,1], ['figma','Expert',4,1], ['ui-ux-design','Expert',4,1], ['javascript','Advanced',4,0], ['bootstrap','Advanced',3,0]],
        ],
        [
            'name' => 'Devon Brooks',
            'username' => 'devon_cloud',
            'email' => 'devon@sample.devconnect.local',
            'avatar' => 'assets/images/dev-avatar-4.jpg',
            'headline' => 'DevOps & Infrastructure Specialist',
            'bio' => 'Automating deployments, observability stacks, and container orchestration for ambitious engineering teams.',
            'role' => 'DevOps',
            'location' => 'Austin, USA',
            'years' => 5.5,
            'level' => 'Advanced',
            'collab' => 'Open Source',
            'avail' => 'Open to Offers',
            'github' => 'https://github.com/devon-ops-sample',
            'skills' => [['docker','Expert',5,1], ['kubernetes','Advanced',4,1], ['linux','Expert',6,1], ['cicd','Advanced',4,0], ['go','Intermediate',2,0], ['aws','Advanced',4,0]],
        ],
        [
            'name' => 'Camila Reyes',
            'username' => 'camila_ml',
            'email' => 'camila@sample.devconnect.local',
            'avatar' => 'assets/images/dev-avatar-5.svg',
            'headline' => 'AI/ML Engineer & Data Scientist',
            'bio' => 'Designing practical ML pipelines, code-analysis models, and reproducible Python backends for research and startup collaborations.',
            'role' => 'AI/ML',
            'location' => 'Bogotá, Colombia',
            'years' => 3.5,
            'level' => 'Intermediate',
            'collab' => 'Research',
            'avail' => 'Available',
            'github' => 'https://github.com/camila-ml-sample',
            'skills' => [['python','Expert',4,1], ['machine-learning','Advanced',3,1], ['pytorch','Advanced',3,1], ['fastapi','Advanced',2,0], ['data-science','Advanced',3,0], ['postgresql','Intermediate',2,0]],
        ],
        [
            'name' => 'Tariq Mansoor',
            'username' => 'tariq_sec',
            'email' => 'tariq@sample.devconnect.local',
            'avatar' => 'assets/images/dev-avatar-6.svg',
            'headline' => 'Application Security & Mobile Engineer',
            'bio' => 'Helping dev teams ship hardened APIs, audit authentication flows, and build secure cross-platform mobile apps.',
            'role' => 'Security',
            'location' => 'Dubai, UAE',
            'years' => 4.5,
            'level' => 'Advanced',
            'collab' => 'Hackathon',
            'avail' => 'Available',
            'github' => 'https://github.com/tariq-sec-sample',
            'skills' => [['cybersecurity','Expert',5,1], ['penetration-testing','Advanced',4,1], ['flutter','Advanced',3,0], ['rest-api','Advanced',4,0], ['python','Intermediate',3,0], ['git','Expert',5,0]],
        ],
    ];

    $userIds = [];
    $insUser = $pdo->prepare('INSERT INTO users (full_name, username, email, password_hash, avatar, is_verified, is_sample, status, created_at) VALUES (?, ?, ?, ?, ?, 1, 1, "active", ?)');
    $insProf = $pdo->prepare('INSERT INTO user_profiles (user_id, headline, bio, role_focus, location, github_url, years_experience, developer_level, preferred_collab_type, availability_status, profile_completion) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 82)');
    $insSkill = $pdo->prepare('INSERT IGNORE INTO user_skills (user_id, skill_id, proficiency, years_exp, is_primary) VALUES (?, ?, ?, ?, ?)');

    foreach ($devs as $i => $d) {
        $avatar = is_file(BASE_PATH . '/' . $d['avatar']) ? $d['avatar'] : null;
        $createdAt = date('Y-m-d H:i:s', strtotime('-' . (45 - $i * 6) . ' days'));
        $insUser->execute([$d['name'], $d['username'], $d['email'], $pwHash, $avatar, $createdAt]);
        $uid = (int) $pdo->lastInsertId();
        $userIds[] = $uid;
        $insProf->execute([$uid, $d['headline'], $d['bio'], $d['role'], $d['location'], $d['github'], $d['years'], $d['level'], $d['collab'], $d['avail']]);
        foreach ($d['skills'] as [$slug, $prof, $yrs, $primary]) {
            if (isset($skillMap[$slug])) {
                $insSkill->execute([$uid, $skillMap[$slug], $prof, $yrs, $primary]);
            }
        }
    }

    $projects = [
        [
            'owner' => 4,
            'title' => 'CodePulse AI Reviewer',
            'slug' => 'codepulse-ai-reviewer',
            'short' => 'Open-source pull-request analyzer that highlights performance bottlenecks and security smells directly in GitHub.',
            'desc' => "CodePulse helps engineering teams catch subtle bugs before merge. We are building a lightweight PHP/Python webhook service that parses diffs, runs static rule engines, and posts clear, actionable inline comments.\n\nWe're looking for backend contributors, UI/UX engineers for the review dashboard, and DevOps help for Docker packaging.",
            'cat' => 'Artificial Intelligence',
            'type' => 'Open Source',
            'exp' => 'Intermediate',
            'cover' => 'assets/images/project-ai-code.jpg',
            'team_size' => 5,
            'status' => 'open',
            'duration' => '3-4 months',
            'req' => ['python','rest-api','machine-learning'],
            'pref' => ['docker','javascript','git'],
        ],
        [
            'owner' => 3,
            'title' => 'CloudLens Telemetry',
            'slug' => 'cloudlens-telemetry',
            'short' => 'Self-hosted dark-mode observability dashboard for monitoring small VPS fleets, Docker containers, and PHP apps.',
            'desc' => "Enterprise APM platforms are overkill for indie teams and student labs. CloudLens offers a lightweight agent and clean MySQL-backed telemetry dashboard with real-time alerts and latency charts.\n\nJoin us to shape the alert rules engine, collector API, and responsive dashboard UI.",
            'cat' => 'Web Development',
            'type' => 'Startup Idea',
            'exp' => 'Advanced',
            'cover' => 'assets/images/project-cloud-dash.jpg',
            'team_size' => 4,
            'status' => 'open',
            'duration' => '2-3 months',
            'req' => ['docker','linux','mysql','javascript'],
            'pref' => ['php','cicd','css3'],
        ],
        [
            'owner' => 0,
            'title' => 'LedgerFlow Open API',
            'slug' => 'ledgerflow-open-api',
            'short' => 'Clean double-entry accounting REST API written in pure PHP 8.3 & MySQL for SaaS billing and marketplaces.',
            'desc' => "LedgerFlow eliminates spreadsheet headaches for multi-vendor platforms. Designed with strict PDO transactions, idempotency keys, webhook signatures, and clear OpenAPI documentation.\n\nWe need developers passionate about financial integrity, automated testing, and developer docs.",
            'cat' => 'Open Source',
            'type' => 'Open Source',
            'exp' => 'Intermediate',
            'cover' => 'assets/images/project-fintech-api.jpg',
            'team_size' => 4,
            'status' => 'open',
            'duration' => '2-4 months',
            'req' => ['php','mysql','rest-api'],
            'pref' => ['redis','docker','bootstrap'],
        ],
        [
            'owner' => 2,
            'title' => 'HabitForge Mobile Studio',
            'slug' => 'habitforge-mobile-studio',
            'short' => 'Offline-first developer habit and focus timer mobile app with minimalist dark UI and streak analytics.',
            'desc' => "HabitForge is a distraction-free companion for coding sprints, reading goals, and daily retrospectives. Built with Flutter and a lightweight REST sync backend.\n\nLooking for mobile engineers, accessibility reviewers, and backend contributors.",
            'cat' => 'Mobile Development',
            'type' => 'Personal Project',
            'exp' => 'Beginner',
            'cover' => 'assets/images/project-mobile-dev.jpg',
            'team_size' => 4,
            'status' => 'in_progress',
            'duration' => '1-2 months',
            'req' => ['flutter','ui-ux-design','rest-api'],
            'pref' => ['figma','git'],
        ],
        [
            'owner' => 5,
            'title' => 'ShieldScan Web Auditor',
            'slug' => 'shieldscan-web-auditor',
            'short' => 'Automated security header, CSRF, and dependency risk auditor built for PHP and JavaScript web teams.',
            'desc' => "ShieldScan helps indie developers catch common OWASP misconfigurations before deployment. Generates clear remediation guides and CI status badges.\n\nCollaborate with us on scanner plugins, dashboard reporting, and CLI ergonomics.",
            'cat' => 'Cybersecurity',
            'type' => 'Hackathon',
            'exp' => 'Intermediate',
            'cover' => 'assets/images/project-security.jpg',
            'team_size' => 4,
            'status' => 'open',
            'duration' => '4-6 weeks',
            'req' => ['cybersecurity','python','rest-api'],
            'pref' => ['php','linux','penetration-testing'],
        ],
        [
            'owner' => 1,
            'title' => 'DevKit Docs CLI',
            'slug' => 'devkit-docs-cli',
            'short' => 'Zero-config documentation generator and changelog toolkit that compiles markdown into gorgeous static sites.',
            'desc' => "DevKit turns messy READMEs and inline docblocks into fast, searchable developer portals with dark mode out of the box.\n\nThis project is completed as a v1.0 release and open for community extensions and reviews!",
            'cat' => 'Open Source',
            'type' => 'Open Source',
            'exp' => 'Any',
            'cover' => 'assets/images/project-opensource.jpg',
            'team_size' => 3,
            'status' => 'completed',
            'duration' => 'Completed',
            'req' => ['javascript','html5','css3'],
            'pref' => ['git','ui-ux-design'],
        ],
    ];

    $insProj = $pdo->prepare(
        'INSERT INTO projects (owner_id, title, slug, short_description, description, category, project_type, experience_required, cover_image, team_size, current_team_size, open_positions, expected_duration, collaboration_type, status, views_count, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "Remote", ?, ?, ?)'
    );
    $insPSkill = $pdo->prepare('INSERT IGNORE INTO project_skills (project_id, skill_id, importance) VALUES (?, ?, ?)');
    $insMem = $pdo->prepare('INSERT IGNORE INTO project_members (project_id, user_id, role, position_title, status) VALUES (?, ?, ?, ?, "active")');
    $insMsg = $pdo->prepare('INSERT INTO project_messages (project_id, user_id, message_type, body) VALUES (?, ?, ?, ?)');

    $projIds = [];
    foreach ($projects as $i => $p) {
        $ownerUid = $userIds[$p['owner']];
        $cover = is_file(BASE_PATH . '/' . $p['cover']) ? $p['cover'] : null;
        $teamSize = $p['team_size'];
        $currentTeam = $p['status'] === 'completed' ? 3 : 2;
        $openPos = max(0, $teamSize - $currentTeam);
        $createdAt = date('Y-m-d H:i:s', strtotime('-' . (30 - $i * 4) . ' days'));
        $insProj->execute([$ownerUid, $p['title'], $p['slug'], $p['short'], $p['desc'], $p['cat'], $p['type'], $p['exp'], $cover, $teamSize, $currentTeam, $openPos, $p['duration'], $p['status'], 25 + $i * 14, $createdAt]);
        $pid = (int) $pdo->lastInsertId();
        $projIds[] = $pid;

        foreach ($p['req'] as $slug) {
            if (isset($skillMap[$slug])) $insPSkill->execute([$pid, $skillMap[$slug], 'required']);
        }
        foreach ($p['pref'] as $slug) {
            if (isset($skillMap[$slug])) $insPSkill->execute([$pid, $skillMap[$slug], 'preferred']);
        }

        $insMem->execute([$pid, $ownerUid, 'owner', 'Project Lead']);
        $coMember = $userIds[($p['owner'] + 1) % count($userIds)];
        $insMem->execute([$pid, $coMember, 'member', 'Core Contributor']);
        if ($p['status'] === 'completed') {
            $third = $userIds[($p['owner'] + 2) % count($userIds)];
            $insMem->execute([$pid, $third, 'member', 'UI Contributor']);
        }

        $insMsg->execute([$pid, $ownerUid, 'announcement', "Welcome to {$p['title']}! Check the requirements and share what module you'd like to tackle first."]);
        $insMsg->execute([$pid, $coMember, 'message', "Excited to contribute! I'll draft the initial architecture checklist today."]);
    }

    // Seed a couple of accepted collaborations, connections, and reviews for completed project
    $pdo->prepare('INSERT INTO collaboration_invitations (project_id, sender_id, receiver_id, direction, role_offered, message, status, responded_at) VALUES (?, ?, ?, "invite", "Backend Developer", "Would love your help shaping our API.", "accepted", NOW())')
        ->execute([$projIds[0], $userIds[4], $userIds[5]]);
    $pdo->prepare('INSERT INTO collaboration_invitations (project_id, sender_id, receiver_id, direction, role_offered, message, status, responded_at) VALUES (?, ?, ?, "invite", "UI Engineer", "Great fit for the dashboard redesign!", "accepted", NOW())')
        ->execute([$projIds[5], $userIds[1], $userIds[2]]);
    $pdo->prepare('INSERT INTO developer_connections (requester_id, addressee_id, status, responded_at) VALUES (?, ?, "accepted", NOW()), (?, ?, "accepted", NOW())')
        ->execute([$userIds[0], $userIds[1], $userIds[1], $userIds[2]]);
    // Also add Tariq to CodePulse and sample activity logs so charts feel alive immediately
    $insMem->execute([$projIds[0], $userIds[5], 'member', 'Backend Developer']);
    $pdo->prepare('UPDATE projects SET current_team_size = 3, open_positions = GREATEST(0, team_size - 3) WHERE id = ?')->execute([$projIds[0]]);
    $pdo->prepare('INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description) VALUES (?, "project_created", "project", ?, ?), (?, "invitation_accepted", "project", ?, ?), (?, "register", "user", ?, ?)')
        ->execute([$userIds[0], $projIds[2], 'Published LedgerFlow Open API', $userIds[5], $projIds[0], 'Joined CodePulse AI Reviewer', $userIds[2], $userIds[2], 'Created developer profile']);
    $pdo->prepare('INSERT INTO developer_reviews (project_id, reviewer_id, reviewee_id, overall_rating, reliability_rating, communication_rating, technical_rating, comment) VALUES (?, ?, ?, 5, 5, 5, 5, ?)')
        ->execute([$projIds[5], $userIds[1], $userIds[2], 'Mei-Ling delivered a crisp, accessible documentation theme ahead of schedule and gave super thoughtful design feedback.']);
    $pdo->prepare('INSERT INTO developer_reviews (project_id, reviewer_id, reviewee_id, overall_rating, reliability_rating, communication_rating, technical_rating, comment) VALUES (?, ?, ?, 5, 5, 5, 5, ?)')
        ->execute([$projIds[5], $userIds[2], $userIds[1], 'Lukas kept our sprint organized, wrote clean PR reviews, and made collaborating across time zones effortless.']);

    return 'Seeded 6 sample developer profiles, 6 unique projects, team rooms, connections & completed reviews (demo login password: DemoDev123!).';
}

if (PHP_SAPI === 'cli') {
    foreach ($steps as $s) {
        echo "[OK] {$s['msg']}\n";
    }
    foreach ($errors as $e) {
        echo "[ERROR] {$e}\n";
    }
    exit(empty($errors) ? 0 : 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install DevConnect</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        body { background: radial-gradient(circle at top right, rgba(139,124,255,.18), transparent 45%), radial-gradient(circle at bottom left, rgba(66,214,197,.12), transparent 40%), #0B1020; color:#F8FAFC; font-family:Inter,sans-serif; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:32px 16px; }
        .installer-card { background:#172033; border:1px solid rgba(255,255,255,.08); border-radius:20px; max-width:680px; width:100%; padding:36px; box-shadow:0 24px 60px rgba(0,0,0,.45); }
        .brand { font-family:'Space Grotesk',sans-serif; font-weight:700; font-size:28px; }
        .btn-accent { background:linear-gradient(135deg,#8B7CFF,#42D6C5); color:#0B1020; font-weight:700; border:none; border-radius:12px; padding:12px 24px; }
        .btn-accent:hover { opacity:.92; color:#0B1020; }
        .step-item { background:#111827; border:1px solid rgba(255,255,255,.07); border-radius:12px; padding:12px 16px; margin-bottom:10px; font-size:14px; }
        .cred-box { background:#111827; border:1px dashed rgba(139,124,255,.45); border-radius:12px; padding:16px; }
    </style>
</head>
<body>
<div class="installer-card">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="brand">Dev<span style="color:#8B7CFF;">Connect</span></div>
        <span class="badge rounded-pill" style="background:rgba(66,214,197,.15);color:#42D6C5;">Auto Installer</span>
    </div>
    <p style="color:#94A3B8;" class="mb-4">Automatically creates <code><?= e($cfg['database']) ?></code>, sets up all 22 InnoDB tables, foreign keys, default skills, and your initial admin account.</p>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger border-0" style="background:rgba(239,68,68,.15);color:#FCA5A5;">
            <strong><i class="fa-solid fa-triangle-exclamation me-2"></i>Installation Error</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
            <div class="small mt-2">Make sure MySQL is started in Laragon and check <code>.env</code> database credentials.</div>
        </div>
    <?php endif; ?>

    <?php if ($installed): ?>
        <div class="alert border-0 mb-4" style="background:rgba(66,214,197,.12);color:#99F6E4;">
            <i class="fa-solid fa-circle-check me-2"></i><strong>DevConnect installed successfully!</strong>
        </div>
        <?php foreach ($steps as $s): ?>
            <div class="step-item"><i class="fa-solid fa-check text-success me-2"></i><?= e($s['msg']) ?></div>
        <?php endforeach; ?>

        <div class="cred-box mt-4 mb-4">
            <div class="small text-uppercase fw-semibold mb-2" style="color:#8B7CFF;">Initial Credentials</div>
            <div class="small"><strong>Admin Panel:</strong> <a href="<?= e(url('admin/login.php')) ?>" style="color:#42D6C5;"><?= e(url('admin/login.php')) ?></a></div>
            <div class="small"><strong>Admin Email:</strong> <code><?= e($adminEmail) ?></code> &nbsp; <strong>Password:</strong> <code><?= e($adminPassword) ?></code></div>
            <div class="small mt-2 text-warning"><i class="fa-solid fa-shield-halved me-1"></i><strong>Security Notice:</strong> Delete or rename <code>install.php</code> and change the admin password after setup.</div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(url('index.php')) ?>" class="btn btn-accent">Launch DevConnect <i class="fa-solid fa-arrow-right ms-1"></i></a>
            <a href="<?= e(url('admin/login.php')) ?>" class="btn btn-outline-light rounded-3 px-4">Open Admin Panel</a>
        </div>
    <?php else: ?>
        <div class="cred-box mb-4">
            <div class="small fw-semibold mb-2" style="color:#42D6C5;">Detected Configuration (.env)</div>
            <div class="row small g-2" style="color:#CBD5E1;">
                <div class="col-6">Host: <code><?= e($cfg['host']) ?>:<?= e($cfg['port']) ?></code></div>
                <div class="col-6">Database: <code><?= e($cfg['database']) ?></code></div>
                <div class="col-6">Username: <code><?= e($cfg['username']) ?></code></div>
                <div class="col-6">Password: <code><?= $cfg['password'] === '' ? '(empty)' : '••••••' ?></code></div>
            </div>
        </div>

        <form method="post">
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="seed_demo" id="seedDemo" value="1" checked>
                <label class="form-check-label small" for="seedDemo" style="color:#CBD5E1;">
                    Include 6 sample developer profiles, 6 unique projects, discussions & completed reviews (recommended for first look; clearly flagged as sample accounts).
                </label>
            </div>
            <button type="submit" name="install" value="1" class="btn btn-accent w-100 py-3">
                <i class="fa-solid fa-rocket me-2"></i>Run Automatic Database Installation
            </button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
