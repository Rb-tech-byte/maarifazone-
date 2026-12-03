# MAARIFAZONE

## Online Learning Management & Modular Pay-Per-Topic Platform

| Attribute | Details |
| :--- | :--- |
| **Platform** | **Maarifazone** (`https://maarifazone.com`) |
| **Developed & Maintained By** | **WOLINET TECHNOLOGY**, By **Renatus Bernardo** (`wolinet/maarifazone`) |
| **Version** | `3.0.0` (`VersionUpdateSeeder`) |
| **Stack** | PHP `8.3+` (`8.3 / 8.4 / 8.5`), Laravel `13.x`, MySQL `8.0+` / MariaDB `10.6+`, Vite `7`, Tailwind CSS `4`, Bootstrap `5` |
| **Localization & Currency** | Timezone `Africa/Dar_es_Salaam`, Primary Currency `TZS` (with `USD` display switching), Dynamic Language Manager (`en` + custom locales) |
| **Brand Palette** | Midnight Slate (`#0f172a`), Deep Slate (`#1e293b`), Warm Amber Accent (`#f99f1e`) |
| **Master SRS** | [SRS-MAARIFAZONE-UNIFIED.md](SRS-MAARIFAZONE-UNIFIED.md) |

---

## Table of Contents

- [MAARIFAZONE](#maarifazone)
  - [Online Learning Management \& Modular Pay-Per-Topic Platform](#online-learning-management--modular-pay-per-topic-platform)
  - [Table of Contents](#table-of-contents)
  - [1. Overview](#1-overview)
  - [2. Core Features \& Modules](#2-core-features--modules)
  - [3. Three-Role RBAC \& Seeded Accounts](#3-three-role-rbac--seeded-accounts)
    - [Seeded Baseline Accounts (`AdminSeeder`)](#seeded-baseline-accounts-adminseeder)
  - [4. Project Structure](#4-project-structure)
  - [5. Security \& Governance Controls](#5-security--governance-controls)
  - [6. Database Schema Overview](#6-database-schema-overview)
  - [7. Sanctum REST API Reference](#7-sanctum-rest-api-reference)
  - [8. Local Development Setup](#8-local-development-setup)
  - [9. Production cPanel Deployment](#9-production-cpanel-deployment)
    - [First-Time Server Provisioning (`/home/maarifazone/public_html`)](#first-time-server-provisioning-homemaarifazonepublic_html)
    - [Subsequent Updates](#subsequent-updates)
  - [10. Automated Verification Tests](#10-automated-verification-tests)

---

## 1. Overview

**Maarifazone** is a **100% online digital learning management and modular pay-per-topic platform** built on Laravel `13.x`. It enables centralized Admin course curation, flexible topic-by-topic monetization, local-first Tanzanian and international payments, interactive multimedia learning, live classrooms, AI study assistance, and Sanctum-authenticated mobile APIs.

---

## 2. Core Features & Modules

| Module | Capabilities |
| :--- | :--- |
| **Public Storefront & Marketplace** | Responsive storefront (`/`), real-time live AJAX search (`/live-search`), category/language filtering, dual currency switcher (`TZS` / `USD` via `/currency/{code}`), course bundles (`/bundles`), instructor profiles, FAQs, testimonials, newsletter subscriptions, and custom CMS pages. |
| **Admin Course Catalog & Builder** | Modernized `/admin/courses` catalog (4-per-page pagination, live AJAX search, status tabs, approve/reject, soft/full delete), visual Course Builder (`CourseBuilderController`) with searchable primary/assistant/co-instructor pickers, **Google Gemini AI** course/description studio (`GeminiService`), zero-storage-awareness chunked uploads for videos/PDFs/slides/materials, and course FAQs. |
| **Modular Pay-Per-Topic Learning** | Supports free courses, full-course purchases, and **per-topic (module) pricing** (`course_topics.is_free`, `course_topics.price`, `enrollments.course_topic_id`, `payments.course_topic_id`). Scholars can learn free foundation modules and unlock paid modules seamlessly from the learning player's paywall screen (`locked-content.blade.php`) or Next/Previous navigation. |
| **Sovereign Media Vault (RustFS + HLS + R2)** | 100% self-hosted Apache-2.0 media architecture (`docker/media-platform/`): **RustFS (`1.0.7`)** private S3 vault (`maarifazone-raw`, `maarifazone-hls`, `maarifazone-docs`) + **FFmpeg AES-128 Adaptive HLS Worker (`360p`/`480p`/`720p`)** + optional **Cloudflare R2** zero-egress edge mirroring + automatic private local fallback. Instructors simply upload files with live chunked progress bars while Super Admins manage health and replication in `/admin/settings/media`. |
| **Active-Only Payments & Lipa Namba** | Checkout dynamically renders **only active/enabled gateways** from Admin (`/admin/settings/gateways`): **Pesapal v3** Express Iframe + IPN (`M-Pesa`, `Mixx by Yas / Tigo Pesa`, `Airtel Money`, `HaloPesa`, Cards), **Stripe**, **Flutterwave**, **PayPal**, and seeded **Offline Lipa Namba `61237100`** (`KOMANYA LUCAS NGONZELA` / `TIPS · Selcom Pay TANQR`) displaying `61237100_QR-2.pdf`/`.png` automatically with receipt upload and Admin approval queue (`/admin/payments/offline-pending`). |
| **Multimedia Learning Player** | Distraction-free scholar player (`/student/courses/{id}/access`) with self-hosted **AES-128 encrypted adaptive HLS streaming** (`video.js` + VHS with quality selector `Auto`/`720p`/`480p`/`360p`, `-10s/+10s`, speed, PiP, Theater Mode), enrollment-gated `/media/{uuid}/key` & `/media/{uuid}/stream` fallback, HTML reading notes (`content_text`), protected inline PDF viewer (`/media/{uuid}/document`), in-player search, and completion tracking (`lesson_progress`). |
| **Live Classes & AI Study Assistant** | Automated **Zoom** (Server-to-Server OAuth) & **Google Meet** room provisioning or custom URLs (`LiveClassService`), session start/end notifications, and **Google Gemini AI Study Assistant** (`/student/ai-chat`). |
| **Discussions, Community & Support** | Anti-disintermediation communication architecture: direct 1-on-1 private chat is removed; learner support routes through centralized **Admin Support Tickets** (`/student/tickets` → `/admin/tickets`), while academic Q&A happens on monitored **Course Discussions** and public **Community Q&A** (`/student/community`). |
| **Instructor Studio & Payouts** | Assigned-course teaching workspace (`/instructor/*`), scholar progress tracking, analytics, review replies, bundles/coupons, automated platform/instructor revenue splits (`RevenueShareService`), Stripe Connect onboarding, and withdrawal requests (`/instructor/withdrawals`). |
| **CMS, Localization & Operations** | Full Frontend Manager (`/admin/frontend/*`: Homepage, About, Contact, FAQ, SEO, Marquee, Banners, Menus, Themes), live **Language Manager** (`/admin/settings/languages`), reports & exports (`PDF`/`XLSX`/`CSV`), user impersonation, account deletion reviews, **System Backups** (`/admin/backups`), **Audit Logs** (`/admin/audit-logs`), Opcodes Log Viewer, Cron Runner (`/cron/run`), and System Updater (`/admin/updater`). |

---

## 3. Three-Role RBAC & Seeded Accounts

Maarifazone uses a streamlined **3-role architecture** backed by **Spatie Laravel Permission** (`37` permissions across `8` groups in `Database\Seeders\RoleSeeder`), plus optional custom Admin staff roles managed under `/admin/staff`.

| Role | Spatie Key | Portal Prefix | Scope & Governance Rules |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin` | `/admin/*` | Full platform governance (`manage-all` + all 37 permissions): exclusive course creation/editing/pricing/assignment, user & staff role management, payment gateway configuration, offline payment approvals, payout approvals, CMS, backups, and audit logs. |
| **Instructor** | `instructor` | `/instructor/*` | Manages **Admin-assigned courses**, views enrolled scholars & analytics, schedules/hosts Live Classes, moderates course discussions, replies to reviews, manages coupons/bundles, tracks earnings, and requests payouts. **Cannot create, reprice, or delete courses** (`HTTP 403`). |
| **Scholar (Student)** | `student` | `/student/*` | Browses catalog, enrolls in free/full/per-topic courses & bundles, learns in the multimedia player, joins live classes, participates in discussions & Community Q&A, uses AI Study Assistant, tracks payments, and opens Admin support tickets. |

### Seeded Baseline Accounts (`AdminSeeder`)
All seeded demo accounts use password `password`:

| Role | Email | Notes |
| :--- | :--- | :--- |
| **Admin** | `admin@maarifazone.com` | Full Admin Control Center (`/admin/dashboard`) |
| **Instructor** | `instructor@maarifazone.com` | Approved Instructor Studio (`/instructor/dashboard`) |
| **Scholar (Demo Paywall)** | `scholar@maarifazone.com` | Pre-enrolled in Course 45 Module 1 (`PayPerTopicDemoSeeder`) to demonstrate free vs. locked paid topics |
| **Scholar** | `student@maarifazone.com` | Standard Scholar account (`/student/dashboard`) |

---

## 4. Project Structure

```text
maarifazone/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/          # 34 admin controllers (Courses, Payments, Staff, Settings, CMS, Backups, Tickets, etc.)
│   │   │   ├── Api/            # 19 public & scholar API controllers + Api/Instructor/ (13 instructor API controllers)
│   │   │   ├── Auth/           # Login, OTP, Forgot/Reset Password, Email Verification, ForcePassword
│   │   │   ├── Front/          # Storefront, Catalog, Live Search, Checkout & Payment Callbacks, Bundles, Currency
│   │   │   ├── Instructor/     # 15 instructor controllers (including CourseBuilder shared with Admin)
│   │   │   ├── Student/        # 12 scholar controllers (Dashboard, Learning Player, Payments, Live Classes, AI Chat, Community, Tickets)
│   │   │   ├── CronController.php
│   │   │   └── HelpController.php
│   │   └── Middleware/         # CheckRole, CheckApprovedInstructor, EnforceSrsSecurity, SetLocale
│   ├── Models/                 # 46 Eloquent models
│   └── Services/               # 22 domain services (PesapalService, PaymentGatewayService, LiveClassService, GeminiService, etc.)
├── database/
│   ├── migrations/             # Schema migrations including streamlining (2026_11_20) & modular pricing (2026_11_21)
│   └── seeders/                # 15 idempotent seeders orchestrated by DatabaseSeeder
├── deploy/                     # Zero-hardcoded-path production deployment scripts for cPanel/Linux
│   ├── first-time-server-setup.sh
│   ├── deploy.sh
│   └── push-db-and-assets-to-server.sh
├── public/
│   ├── assets/                 # Prebuilt frontend/portal assets & payment/61237100_QR-2.pdf (.png)
│   └── themes/                 # Theme files
├── resources/views/            # Blade templates for storefront, admin, instructor, and scholar portals
├── routes/                     # web.php, auth.php, admin.php, instructor.php, student.php, api.php
└── tests/Feature/              # Automated PHPUnit verification suites
```

---

## 5. Security & Governance Controls

- **Portal & Permission Enforcement**: `CheckRole` and `CheckApprovedInstructor` strictly isolate `/admin/*`, `/instructor/*`, and `/student/*` portals alongside Spatie permissions and `auth:sanctum` + `throttle:api` on REST APIs.
- **Session & Password Hardening (`EnforceSrsSecurity` & `LoginController`)**:
  - Immediate termination for suspended (`is_blocked = true`) accounts.
  - Configurable brute-force lockout (`srs_lockout_enabled`, default `3` failed attempts → progressive `5 × lockout_count` min cooldown → auto-block at `3` lockouts).
  - Configurable idle timeout (`srs_idle_timeout_minutes`, default `5` minutes) and optional single-active-session enforcement (`active_session_id`).
  - Forced first-login password change (`force_password_reset`) and configurable password expiration (`srs_password_expiry_days`) via `/password/force-change`.
  - Optional Email OTP login (`OtpService`), Laravel Fortify 2FA, email verification, and Google reCAPTCHA (`RecaptchaService`).
- **Audit Trail**: `spatie/laravel-activitylog` records authentication events, security lockouts/displacements, user blocks/unblocks, and key administrative changes in `activity_log` (`/admin/audit-logs`).

---

## 6. Database Schema Overview

All obsolete campus, quiz, assignment, certificate, gamification, and direct private messaging tables were removed in `2026_11_20_000001_streamline_maarifazone_schema` and `2026_11_20_000002_drop_direct_messaging_tables`. Active tables are organized across six domains:

| Domain | Tables |
| :--- | :--- |
| **Identity, RBAC & Security** | `users`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`, `personal_access_tokens`, `activity_log`, `account_deletion_requests`, `countries` |
| **Courses & Modular Curriculum** | `courses`, `course_categories`, `course_languages`, `course_co_instructors`, `course_faqs`, `course_topics` (`is_free`, `price`), `lessons` (`lesson_type`, `video_*`, `attachment_*`, `content_text`, `is_preview`, `is_free`, `drip_*`), `lesson_progress`, `live_classes` |
| **Commerce & Payouts** | `enrollments` (`course_topic_id`), `payments` (`course_topic_id`, gateway refs, tax & commission splits), `payment_gateway_settings`, `bundles`, `bundle_courses`, `bundle_enrollments`, `coupons`, `coupon_usages`, `instructor_withdrawals` |
| **Discussions, Community & AI** | `course_discussions`, `course_discussion_replies`, `course_discussion_likes`, `course_discussion_reply_likes`, `community_questions`, `community_answers`, `community_votes`, `ai_chat_messages`, `reviews`, `review_replies` |
| **Support & Notifications** | `support_tickets`, `support_ticket_messages`, `support_ticket_attachments`, `notifications`, `notification_templates`, `user_notification_settings`, `admin_notification_histories`, `newsletter_subscribers` |
| **CMS & Platform Operations** | `platform_settings`, `frontend_settings`, `banners`, `menus`, `menu_items`, `custom_pages`, `cache`, `jobs` |

---

## 7. Sanctum REST API Reference

Defined in `routes/api.php` (Bearer token via `auth:sanctum`, rate-limited with `throttle:api`):

- **Public Endpoints**: `GET /api/settings`, `/api/settings/pages/{slug}`, `/api/home`, `/api/courses`, `/api/courses/recent`, `/api/courses/{id}`, `/api/categories`, `/api/bundles`, `/api/bundles/{id}`, `/api/instructors`, `/api/instructors/{id}`, `/api/community/questions`, `GET /api/video/stream`, plus `/api/auth/*` (`register`, `login`, `login/otp/verify`, `login/otp/resend`).
- **Scholar Authenticated Endpoints (`/api/*`)**: Profile, avatar, password, account deletion, notification settings/feed, dashboard, course & bundle enrollment, Stripe/Pesapal/PayPal verification, payment history & PDF receipts, learning player & lesson completion (`/api/user/courses/{course}/learn`), course discussions, live classes, Community Q&A, AI Study Assistant (`/api/ai-chat/*`), coupon validation, and support tickets.
- **Instructor Authenticated Endpoints (`/api/instructor/*`)**: Auth/OTP/forgot-password, dashboard, analytics, settings, assigned courses & bundles, scholars, review replies, earnings & withdrawals, coupons, course discussions (pin/announcement/reply), and live class CRUD + start/end controls.

---

## 8. Local Development Setup

```bash
# 1. Install PHP & frontend dependencies
composer install
npm install

# 2. Configure environment
cp .env.example .env
php artisan key:generate

# 3. Run migrations, seeders, and storage symlink
php artisan migrate --seed
php artisan storage:link

# 4. Run development servers (or build production assets)
npm run build
php artisan serve
```

---

## 9. Production cPanel Deployment

Zero-hardcoded-path deployment scripts live under `deploy/`:

### First-Time Server Provisioning (`/home/maarifazone/public_html`)
```bash
cd /home/maarifazone/public_html
git config --global --add safe.directory /home/maarifazone/public_html
git init -b main
git remote add origin https://github.com/Rb-tech-byte/maarifazone-.git
git fetch origin main --prune
git checkout -f -B main origin/main
DB_PASSWORD='<YOUR_DB_PASSWORD>' bash deploy/first-time-server-setup.sh --non-interactive
```

### Subsequent Updates
```bash
cd /home/maarifazone/public_html
bash deploy/deploy.sh --seed
```

The scripts automatically select cPanel's `ea-php83` CLI binary (verifying `pdo_mysql` and `tokenizer`), fetch/invoke Composer with `-d allow_url_fopen=1 -d memory_limit=-1`, run migrations and idempotent seeders, link `public/storage`, warm Laravel caches, restore cPanel user ownership, and run a post-deploy HTTP health check.

---

## 10. Automated Verification Tests

Run the full PHPUnit feature test suite:

```bash
php artisan test
```

Active feature tests under `tests/Feature/`:
- `MaarifazoneThreeRoleWorkflowTest.php` — 3-role RBAC enforcement & Admin-only course creation
- `AdminCourseCatalogModernizationTest.php` — paginated Admin catalog, AJAX search, status tabs, lifecycle actions
- `CourseBuilderModularPricingTest.php` — per-topic pricing & multimedia lesson persistence
- `ScholarPayPerTopicLearningTest.php` — free vs. locked paid topic access, Next/Previous paywall navigation & checkout
- `StudentCourseAccessTest.php` — learning player access, progress tracking & completion
- `PesapalIntegrationTest.php` — active-only gateway rendering, Pesapal v3 callbacks/IPN & offline Lipa Namba QR checkout
- `CurrencyExchangeSwitchTest.php` — `TZS`/`USD` currency switching accuracy
