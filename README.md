# DevConnect — Developer Collaboration & Networking Platform

**Tagline:** *"Build Together. Create Something Bigger."*

DevConnect is a full-stack Core PHP 8.3+ and MySQL developer networking and project collaboration platform built for Laragon (Apache + MySQL + phpMyAdmin).

---

## Features

- **Modern Dark-Indigo SaaS Landing Page (`index.php`)**: Live database statistics, featured developers, featured projects, How It Works, popular tech stack filters, community highlights, sample testimonials (clearly labeled), sticky glass navbar, and responsive mobile menu.
- **Full Authentication System**: Email/username registration with AJAX uniqueness checks, password strength meter, `password_hash()` / `password_verify()`, CSRF protection, rate limiting, forgot/reset password, email verification, and **real OAuth 2.0** flows for Google and GitHub.
- **Developer Profiles & Skills Management**: Public profiles, dynamic profile completion percentage, relational skill catalog with proficiency levels (`Beginner`–`Expert`), years of experience, primary flags, avatar uploads with MIME validation.
- **Real GitHub REST API Integration**: Connect via GitHub OAuth (read-only scope) or public profile URL to sync repositories, stars, forks, languages, Chart.js language breakdown, and link repos directly to projects. Handles rate limits, invalid tokens, and private repos honestly without fabricating stats.
- **Explore Developers (`developers.php`)**: Live debounced AJAX search, role/skill/experience/availability/location filters, quick filter chips, pagination, connect & invite modals.
- **Project Listings & Weighted Skill Matching (`projects.php`, `create-project.php`, `project-details.php`)**: Full CRUD with ownership enforcement, cover image uploads, required & preferred tech stacks, and a transparent weighted matching algorithm:
  - Required skill overlap: **55%**
  - Preferred skill overlap: **15%**
  - Proficiency bonus: **12%**
  - Experience compatibility: **10%**
  - Availability bonus: **8%**
- **Transactional Collaboration Invitations & Join Requests (`invitations.php`)**: Atomic MySQL transactions prevent duplicates, block full projects, update team sizes/open positions, add members, post system messages, trigger notifications, and send branded PHPMailer emails.
- **Project Discussion Rooms (`project-room.php?id=X`)**: Member-only chat rooms with replies, edit/delete own messages, owner moderation, highlighted project announcements, and 3-second AJAX polling (honest PHP-compatible live sync).
- **Connections & Reviews (`connections.php`, `developer-profile.php`)**: Developer connection requests, accept/reject/remove, mutual connection counts, and completed-project peer reviews (overall, reliability, communication, technical).
- **Notifications & PHPMailer Emails**: Live unread badge, dropdown history, mark read/all read, branded HTML templates for welcome, verification, password reset, invitations, acceptances, and project updates (`classes/EmailService.php`, `email_logs` table).
- **Personalized Dashboard (`dashboard.php`) & Separate Admin Portal (`admin/`)**: Dynamic Chart.js analytics on both dashboards, user suspension/activation/deletion, project moderation, reports queue, and activity logs.

---

## Technology Stack

- **Frontend:** HTML5, CSS3 (custom design system), Bootstrap 5.3, Vanilla ES6+ JavaScript, Fetch API / AJAX, Chart.js 4.4, Font Awesome 6, Google Fonts (Inter, Space Grotesk, Plus Jakarta Sans)
- **Backend:** Core PHP 8.3+ (OOP, PDO, prepared statements, transactions, REST JSON API), MySQL 8+ (InnoDB, 22 normalized tables)
- **Integrations:** GitHub REST API v3, Google OAuth 2.0, GitHub OAuth 2.0, PHPMailer (SMTP)
- **Local Environment:** Laragon, Apache, MySQL, phpMyAdmin, Composer

---

## Quick Installation (Laragon)

1. **Start Laragon Services**: Open Laragon and click **Start All** (Apache + MySQL).
2. **Install Composer Dependency (PHPMailer)**:
   ```bash
   cd c:\laragon\www\devconnect
   composer install
   ```
3. **Run the Automatic Database Installer**:
   Open in your browser:
   - `http://localhost/devconnect/install.php` (or `http://devconnect.test/install.php`)
   
   Click **Run Automatic Database Installation**. It will:
   - Create `devconnect_db` (if not present)
   - Create all 22 InnoDB tables, foreign keys, unique constraints, and indexes
   - Seed 45 default developer skills
   - Create the initial admin account from `.env`
   - Optionally seed 6 realistic sample developer profiles, 6 unique projects, discussion rooms, connections, and completed reviews
4. **Alternative (phpMyAdmin)**: You can also import `database/devconnect_db.sql` directly into phpMyAdmin.
5. **Security Cleanup**: After installation, delete or rename `install.php` and change the default admin password.

---

## Default Credentials

- **Admin Portal:** `http://localhost/devconnect/admin/login.php`
  - Email: `admin@devconnect.local`
  - Password: `ChangeMe123!` *(configurable via `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env`)*
- **Sample Developer Accounts (if demo seed enabled):**
  - Email: `priya@sample.devconnect.local` (or `lukas@`, `meiling@`, `devon@`, `camila@`, `tariq@`)
  - Password: `DemoDev123!`

---

## Configuring External APIs & SMTP (`.env`)

Edit `c:\laragon\www\devconnect\.env` (copied from `.env.example`):

### Google OAuth 2.0
1. Go to [Google Cloud Console → APIs & Services → Credentials](https://console.cloud.google.com/apis/credentials).
2. Create an **OAuth 2.0 Client ID** (Web application).
3. Add Authorized Redirect URI:
   `http://localhost/devconnect/auth/google-callback.php`
4. Paste `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` into `.env`.

### GitHub OAuth 2.0
1. Go to [GitHub Developer Settings → OAuth Apps](https://github.com/settings/developers).
2. Create a **New OAuth App**.
3. Set Authorization callback URL:
   `http://localhost/devconnect/auth/github-callback.php`
4. Paste `GITHUB_CLIENT_ID` and `GITHUB_CLIENT_SECRET` into `.env`.
   *(Requests minimum read-only scopes: `read:user user:email`.)*

### PHPMailer SMTP
Set `MAIL_ENABLED=true` and configure your SMTP provider (Mailtrap, Gmail App Password, Brevo, etc.):
```env
MAIL_ENABLED=true
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=587
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@devconnect.local
MAIL_FROM_NAME="DevConnect"
```
When `MAIL_ENABLED=false`, emails are safely logged to `storage/logs/app.log` and the `email_logs` database table without breaking workflows.

---

## Folder Structure

```
devconnect/
├── admin/             # Protected admin portal (login, dashboard, users, projects, reports, analytics)
├── api/               # REST JSON API endpoints (auth, developers, projects, invitations, notifications, messages, connections, github, dashboard, reports, admin)
├── assets/
│   ├── css/           # style.css, auth.css, dashboard.css, projects.css, responsive.css
│   ├── js/            # main.js, auth.js, developers.js, projects.js, profile.js, room.js, notifications.js, invitations.js, dashboard.js, admin.js
│   └── images/        # Locally stored unique hero, community, project cover, and avatar assets
├── auth/              # Real Google & GitHub OAuth 2.0 login/callback handlers
├── classes/           # 17 OOP PHP classes (Database, Auth, User, Developer, Project, MatchingService, GitHubService, OAuthService, InvitationService, NotificationService, EmailService, UploadService, MessageService, AdminService, Validation, ApiResponse, ActivityLogger)
├── config/            # env.php, app.php, database.php, mail.php, oauth.php
├── database/          # devconnect_db.sql (22 InnoDB tables + skills catalog)
├── includes/          # bootstrap.php, functions.php, auth-check.php, header.php, navbar.php, sidebar.php, footer.php
├── storage/logs/      # Application & mail error logs (protected by .htaccess)
├── uploads/           # User avatars & project covers (PHP execution disabled by .htaccess)
├── install.php        # One-click automatic database installer & seeder
└── .env.example       # Environment configuration template
```

---

## Troubleshooting

- **"Unable to connect to the database"**: Start MySQL in Laragon and run `http://localhost/devconnect/install.php`.
- **OAuth button shows warning**: Add the required Client ID & Secret to `.env` and ensure your callback URL matches exactly.
- **GitHub sync hits rate limit**: Unauthenticated GitHub API requests are limited to 60/hour per IP. Connect GitHub via OAuth for higher authenticated limits.
- **PHPMailer not installed**: Run `composer install` inside `c:\laragon\www\devconnect`.
