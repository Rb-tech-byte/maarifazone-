# MAARIFAZONE

## MAARIFAZONE DIGITAL LEARNING PLATFORM

### SOFTWARE REQUIREMENTS SPECIFICATION (SRS)

## ONLINE LEARNING MANAGEMENT & MODULAR PAY-PER-TOPIC SYSTEM (`Maarifazone`)

| Document Control | Details |
| :--- | :--- |
| **Project Title** | Maarifazone Digital Learning Management & Modular Pay-Per-Topic System (`Maarifazone`) |
| **Document ID** | `MZ-SRS-001` |
| **Organization / Maintainer** | **WOLINET TECHNOLOGY**, By **Renatus Bernardo** (`wolinet/maarifazone` — `https://maarifa23.com`) |
| **Reference Standards** | IEEE Std 830 / ISO/IEC/IEEE 29148 |
| **System Version** | `3.0.0` (`VersionUpdateSeeder`) |
| **Technology Stack** | PHP `8.3+` (`8.3 / 8.4 / 8.5`), Laravel `13.x`, MySQL `8.0+` / MariaDB `10.6+`, Vite `7` / Tailwind CSS `4` / Bootstrap `5`, Laravel Sanctum `4.3` REST API, Laravel Fortify `1.31`, Spatie Permission `6.22`, Spatie Activitylog, Zoom / Google Meet Live Classes, Wolinet AI (`Wolinet Max`) |

| Approval | Name | Job Title / Role | Signature | Date |
| :--- | :--- | :--- | :--- | :--- |
| **Prepared by:** | Renatus Bernardo | Lead Software Engineer, WOLINET TECHNOLOGY | | |
| **Reviewed by:** | | Platform Product Lead, Maarifazone | | |
| **Approved by:** | | Managing Director, Maarifazone | | |

---

## Table of Contents

- **1. Introduction**
  - 1.1 Purpose
  - 1.2 Intended Audience and Reading Suggestions
  - 1.3 Product Scope
  - 1.4 Definitions, Acronyms, and Abbreviations
  - 1.5 References
- **2. Overall Description of the System**
  - 2.1 Product Perspective
  - 2.2 Product Functions
  - 2.3 Key System Users & Three-Role RBAC Model
  - 2.4 Operating Environment
  - 2.5 Design and Implementation Constraints
  - 2.6 User Documentation
- **3. External Interface Requirements**
  - 3.1 User Interfaces
  - 3.2 Hardware Interfaces
  - 3.3 Software Interfaces
  - 3.4 Communications Interfaces
- **4. Functional Requirements**
  - `R1` Scholar / Student (`student`)
  - `R2` Instructor (`instructor`)
  - `R3` Administrator (`admin`) & Staff Permissions
  - `R4` Public Storefront, Catalog, Bundles & Dual Currency
  - `R5` Modular Pay-Per-Topic Pricing, Checkout & Payment Gateways
  - `R6` Multimedia Learning Player, Video Streaming & Drip Scheduling
  - `R7` Live Classes, Course Discussions, Community Q&A & AI Study Assistant
  - `R8` Support Desk, Notifications, Reviews & Communication Governance
  - `R9` CMS, Localization, Reporting, Backups & System Operations
  - `R10` Sanctum REST API (Scholar & Instructor Mobile Clients)
- **5. Non-Functional Requirements**
  - 5.1 Security Requirements
  - 5.2 Software Quality Attributes
- **6. System Architecture & Project Structure**
- **7. System Data Model Overview**
- **8. Deployment, Automation & Quality Verification**

---

## 1. Introduction

### 1.1 Purpose
The purpose of this Software Requirements Specification (SRS) is to define the complete functional, architectural, security, integration, and operational requirements for **Maarifazone** (`https://maarifa23.com`) — a **100% online digital learning management and modular pay-per-topic platform**. This document reflects the actual production architecture of `wolinet/maarifazone` (`v3.0.0`), serving as the authoritative blueprint for engineering, quality assurance, cybersecurity validation, and platform operations.

### 1.2 Intended Audience and Reading Suggestions
This specification is intended for:
- **Software Engineers & System Architects** maintaining the Laravel `13.x` web application, MySQL schema, service layer (`app/Services/`), modular pay-per-topic checkout engine, payment integrations, and Sanctum REST APIs.
- **Quality Assurance & Security Auditors** validating Role-Based Access Control (RBAC), authentication/session hardening (`EnforceSrsSecurity`), payment reconciliation, and automated PHPUnit feature tests.
- **Platform Administrators & Operational Stakeholders** overseeing course curation, instructor onboarding, offline payment approvals, payout requests, CMS content, and analytics.

Readers should review Sections 1–3 for scope, users, and external interfaces; Section 4 for itemized functional requirements (`R1`–`R10`); Section 5 for non-functional and security controls; Section 6 for the concrete repository structure; Section 7 for the relational data model; and Section 8 for deployment and verification standards.

### 1.3 Product Scope
Maarifazone provides a unified web and API platform enabling administrators to curate and monetize **100% online courses, modular pay-per-topic curricula, and course bundles**, instructors to deliver assigned courses and live sessions, and scholars to learn at their own pace across desktop and mobile devices.

Specifically, the system encompasses:
1. **Public Storefront & Course Marketplace**: Responsive catalog with real-time live search (`/live-search`), category/language filtering, dual currency display switching (`TZS` / `USD` via `/currency/{code}`), course bundles, instructor profiles, testimonials, FAQs, newsletter subscriptions, and CMS-managed custom pages.
2. **Admin-Curated Modular Pay-Per-Topic Curriculum**: Centralized course authoring (`/admin/courses/*`) with Wolinet AI course generation (`aiCourseBuilder`, `aiStudio`, `generateDescription`), YouTube playlist import (`YouTubePlaylistService`), co-instructor assignment, drip scheduling, and flexible pricing — supporting free courses, paid full courses, and **individual per-topic (module) pricing** (`course_topics.is_free`, `course_topics.price`).
3. **Active-Only Multi-Gateway & Offline Lipa Namba Checkout**: Dynamic checkout displaying strictly active/enabled payment methods configured in Admin — including **Pesapal v3** (Express Iframe for M-Pesa, Mixx by Yas / Tigo Pesa, Airtel Money, HaloPesa, and cards), **Stripe**, **Flutterwave**, **PayPal**, and **Offline Lipa Namba / TANQR** (seeded with Lipa Namba `61237100` / `KOMANYA LUCAS NGONZELA` / TIPS · Selcom Pay TANQR PDF & PNG receipt verification).
4. **Multimedia Online Learning Player**: Distraction-free scholar player (`/student/courses/{id}/access`) supporting local byte-range video streaming (`/api/video/stream`), external video embeds (YouTube/Vimeo), reading notes/HTML text, PDF/document/slide attachments, free previews, seamless Next/Previous navigation into paid modules (with in-player locked-topic purchase prompts), lesson completion, and progress tracking.
5. **Live Classes, Community, AI Study Assistant & Monitored Support**: Automated Zoom and Google Meet live class provisioning (`LiveClassService`), monitored per-course discussions, public Community Q&A with voting and accepted answers, Wolinet AI Study Assistant (`/student/ai-chat`), and centralized Admin Support Tickets (`/student/tickets`, `/admin/tickets`).
6. **Streamlined 3-Role Governance & Mobile REST API**: Strict 3-role architecture (`admin`, `instructor`, `student`) backed by Spatie Permission (`37` permissions across `8` groups), anti-disintermediation communication controls (direct private instructor–student messaging removed), security middleware (`EnforceSrsSecurity`), activity audit logging (`activity_log`), automated backups, cPanel deployment scripts, and Laravel Sanctum JSON APIs (`/api/*` and `/api/instructor/*`).

### 1.4 Definitions, Acronyms, and Abbreviations

| Term / Acronym | Meaning |
| :--- | :--- |
| **Maarifazone** | Maarifazone Digital Learning Management & Modular Pay-Per-Topic System (`maarifa23.com`) |
| **Scholar** | Platform terminology for an enrolled learner (`student` role) |
| **Instructor** | Approved subject-matter educator assigned by Admin to teach courses (`instructor` role) |
| **Modular / Pay-Per-Topic** | Enrollment and payment model allowing scholars to access free modules and unlock individual paid course topics (`course_topics`) or upgrade to the full course |
| **RBAC** | Role-Based Access Control implemented via `spatie/laravel-permission` |
| **Lipa Namba / TANQR** | Tanzanian instant merchant mobile/bank payment number (`61237100`) and interoperable TIPS / Selcom Pay QR code standard |
| **IPN** | Instant Payment Notification asynchronous webhook (used by Pesapal v3) |
| **CMS** | Content Management System for homepage, banners, menus, SEO, and custom pages |
| **OTP** | One-Time Password email verification code for two-step login |
| **API** | Application Programming Interface (Laravel Sanctum Bearer-token REST API) |

### 1.5 References
- IEEE Std 830-1998 / ISO/IEC/IEEE 29148: *Recommended Practice for Software Requirements Specifications*.
- Maarifazone Repository & Deployment Documentation (`README.md`, `deploy/README.md`, `composer.json`).
- Laravel `13.x`, Spatie Laravel Permission `6.x`, Laravel Sanctum `4.x`, and Pesapal API v3 technical specifications.

---

## 2. Overall Description of the System

### 2.1 Product Perspective
Maarifazone is a self-contained, monolithic Laravel `13.x` web and REST API platform purpose-built for digital education in Tanzania and East Africa while supporting international learners. Following its schema streamlining (`2026_11_20_000001_streamline_maarifazone_schema` and `2026_11_20_000002_drop_direct_messaging_tables`), the platform focuses exclusively on high-velocity **online multimedia learning**, eliminating physical campus logistics, legacy assessments, and unmonitored private chat in favor of:

1. **Centralized Quality Control**: Administration creates, curates, prices, and approves all courses and assigns primary/assistant instructors — ensuring consistent curriculum quality and unified pricing.
2. **Accessible Modular Learning**: Scholars can start learning immediately via free foundation modules and pay per topic (`TZS` or `USD`) rather than facing an all-or-nothing upfront paywall.
3. **Platform Integrity (Anti-Disintermediation)**: Direct 1-on-1 private messaging between instructors and scholars is intentionally disabled; learner questions flow through monitored per-course discussion boards, public Community Q&A, the AI Study Assistant, or official Admin Support Tickets.
4. **Local-First Payments**: Native support for Tanzanian Mobile Money (Pesapal v3 Express Iframe + Lipa Namba `61237100` TANQR offline verification) alongside global card/wallet gateways (Stripe, Flutterwave, PayPal), strictly gated by Admin activation toggles.
5. **Omnichannel Delivery**: Responsive web portals paired with token-authenticated Sanctum REST endpoints for native Scholar and Instructor mobile applications.

### 2.2 Product Functions
The system is organized into nine core functional domains:

1. **Storefront, Catalog & Bundling**: Public homepage, live course search, category/language filtering, course detail pages with curriculum previews and FAQs, multi-course bundles, reviews, dual display currency (`TZS`/`USD`), and newsletter capture.
2. **Admin Course Authoring & AI Studio**: Modernized Admin course catalog (4-per-page pagination, AJAX live search, status tabs, approve/reject, soft/full delete), visual topic-and-lesson Course Builder, Wolinet AI curriculum/description generator, YouTube playlist importer, co-instructor management, and drip scheduling.
3. **Modular Pay-Per-Topic Enrollment & Checkout**: Support for full-course enrollment, single-topic (module) unlock enrollment (`enrollments.course_topic_id`), bundle enrollment, coupon validation, tax computation, active-only gateway rendering, Pesapal v3 Express Iframe + IPN reconciliation, Stripe/PayPal/Flutterwave callbacks, and Lipa Namba `61237100` TANQR offline slip upload and Admin verification.
4. **Multimedia Learning Player & Progress**: Structured topic/lesson sidebar with locked/unlocked status badges, local byte-range video streaming, YouTube/Vimeo embeds, rich text reading notes, downloadable PDF/document/slide attachments, completion tracking (`lesson_progress`), in-player search, next/previous navigation across locked paywall prompts, and completion screen.
5. **Live Classes & Engagement**: Automated Zoom (Server-to-Server OAuth) and Google Meet provisioning or custom meeting links, live session start/end lifecycle, automatic scholar notifications, monitored per-course discussion boards (likes, replies, pinning, announcements), and public Community Q&A (questions, answers, voting, accepted solutions).
6. **AI Study Assistant & Helpdesk**: Wolinet AI-powered Scholar AI Study Assistant (`/student/ai-chat`) with persisted chat history (`ai_chat_messages`), plus multi-message Support Tickets with file attachments routed to Administration.
7. **Instructor Studio, Revenue Sharing & Payouts**: Assigned course dashboard, scholar progress visibility, analytics, review replies, instructor-scoped bundles and coupons, automated revenue-share balance accounting (`RevenueShareService`), Stripe Connect onboarding, and withdrawal request/approval management (`instructor_withdrawals`).
8. **CMS, Branding & Multi-Language Management**: Full frontend manager (homepage, about, contact, FAQ, SEO metadata, announcement marquee, promotional banners, drag-and-drop navigation menus, custom pages, theme uploader/selector) and dynamic locale/translation editor (`LanguageManagerService`).
9. **Security, Governance, Backups & Operations**: Three-role Spatie RBAC (`37` permissions across `8` groups) plus custom Admin staff roles, `EnforceSrsSecurity` session/lockout/password controls, user impersonation, account deletion review queue, `spatie/laravel-activitylog` audit trail, ZIP/SQL backup manager (`SystemBackupService`), Opcodes Log Viewer, system maintenance utilities, web cron runner, and automated cPanel deployment scripts.

### 2.3 Key System Users & Three-Role RBAC Model

Maarifazone enforces a clean **three-role architecture** (`admin`, `instructor`, `student`) seeded by `RoleSeeder`, with optional custom administrative staff roles manageable under `/admin/staff`:

| Index | Role Title | Role Key | Portal Prefix | Operational Scope & Key Restrictions |
| :--- | :--- | :--- | :--- | :--- |
| 1 | **Administrator** | `admin` | `/admin/*` | Full platform governance (`manage-all` + all 37 permissions): course creation/editing/pricing/assignment, instructor & scholar management, custom staff roles, payment gateway configuration, offline payment approval, payout approvals, bundles, coupons, CMS, languages, reports, audit logs, backups, impersonation, and system maintenance. |
| 2 | **Instructor** | `instructor` | `/instructor/*` | Portal-isolated teaching workspace (subject to Admin approval via `/instructor/pending`): manages **Admin-assigned courses**, views enrolled scholars & analytics, schedules/hosts Live Classes, moderates course discussions & replies to reviews, manages bundles/coupons, tracks earnings, and submits withdrawal requests. **Cannot create, edit pricing, or delete courses** (403 enforced). |
| 3 | **Scholar (Student)** | `student` | `/student/*` | Portal-isolated learning workspace: browses catalog, purchases full courses, individual paid topics, or bundles, learns in the multimedia player, joins live classes, participates in course discussions & Community Q&A, uses AI Study Assistant, tracks payment history, manages profile/notifications, and opens Admin support tickets. |

#### Permission Matrix (`RoleSeeder::permissionGroups()` — 8 Groups, 37 Permissions)

| Permission Group | Permissions |
| :--- | :--- |
| **Courses & Curriculum** | `view-course`, `create-course`, `edit-course`, `delete-course`, `manage-courses`, `manage-bundles` |
| **Scholars & Instructors** | `view-users`, `student:create`, `student:update`, `student:delete`, `instructor:create`, `instructor:update`, `instructor:delete`, `approve-instructor`, `reject-instructor`, `delete-users` |
| **Finance & Payouts** | `manage-payments`, `manage-withdrawals`, `manage-coupons`, `view-earnings`, `request-payout` |
| **Live Classes & Community** | `manage-live-classes`, `manage-discussions`, `manage-reviews` |
| **Reports & Analytics** | `view-reports`, `export-reports`, `view-analytics` |
| **CMS & Marketing** | `manage-frontend`, `manage-notifications` |
| **Support & Administration** | `manage-tickets`, `manage-roles`, `view-audit-logs`, `manage-settings`, `manage-backups`, `manage-all` |
| **Scholar Actions** | `enroll-course`, `unenroll-course` |

### 2.4 Operating Environment
- **Application Runtime**: PHP `8.3+` (`^8.3 || ^8.4 || ^8.5`; production cPanel EasyApache 4 `ea-php83` CLI/FPM) running Laravel Framework `^13.0` with extensions `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo`, `pdo_mysql`, `tokenizer`, `xml`, and `zip`.
- **Web Server & Hosting**: Linux cPanel/WHM (Apache `2.4` / LiteSpeed / Nginx with PHP-FPM) deployed in `/home/maarifa23/public_html` serving `https://maarifa23.com` over HTTPS/TLS (`SESSION_SECURE_COOKIE=true`).
- **Database Engine**: MySQL `8.0+` or MariaDB `10.6+` (`utf8mb4_unicode_ci` collation; production database `maarifazone_db`).
- **Timezone & Localization**: Default timezone `Africa/Dar_es_Salaam` (EAT / UTC+3); primary currency `TZS` with configurable `USD` display switching; default language `en` with admin-managed translations.
- **Frontend Asset Pipeline**: Vite `^7.0.7`, Tailwind CSS `^4.0.0`, Axios `^1.11.0`, Bootstrap `5`, Font Awesome icons, and prebuilt static assets under `public/assets/`, `public/themes/`, and `storage/app/public/`.
- **Background Scheduling**: System cron (`* * * * * cd /home/maarifazone/public_html && php artisan schedule:run`) and optional web cron endpoint (`/cron/run`).
- **Supported Client Browsers**: Modern Google Chrome, Microsoft Edge, Mozilla Firefox, Apple Safari (macOS/iOS), and mobile Chromium/WebKit browsers.

### 2.5 Design and Implementation Constraints
1. **Admin-Exclusive Course Creation**: Instructors shall not create, reprice, or delete courses; all course records and pricing models (`full` and `per-topic`) are created and assigned by Administrators.
2. **Active-Only Checkout Integrity**: Checkout screens shall dynamically query `payment_gateway_settings` and render **only enabled gateways** (`is_enabled = true`); disabled gateways in Admin must never appear to scholars.
3. **Anti-Disintermediation Communication Policy**: Direct 1-on-1 private chat between scholars and instructors is strictly prohibited (`conversations`, `chat_messages`, and `chat_attachments` dropped); all private assistance routes through Admin Support Tickets while academic Q&A occurs on monitored course discussion boards.
4. **Zero Hardcoded Local Paths or URLs**: All asset paths, storage links (`public/storage` → `storage/app/public`), QR assets (`public/assets/payment/61237100_QR-2.pdf` & `.png`), and callbacks shall resolve dynamically from `APP_URL` and relative Laravel helpers.
5. **Repository Credential Hygiene**: Production database credentials, API secrets, and `.env` files must never be committed to version control (`https://github.com/Rb-tech-byte/maarifazone-.git`).
6. **Offline Resilience in Learning Player**: Client scripts (`portal-app.js` and player views) shall suppress noisy disconnected polling errors (`ERR_INTERNET_DISCONNECTED`) when the learner's network temporarily drops.

### 2.6 User Documentation
The platform provides built-in role-scoped Online Help via `HelpController` (`/admin/help`, `/instructor/help`), a public FAQ & Contact center (`/faq`, `/contact`), and technical deployment manuals in `deploy/` (`deploy/first-time-server-setup.sh`, `deploy/deploy.sh`, `deploy/push-db-and-assets-to-server.sh`).

---

## 3. External Interface Requirements

### 3.1 User Interfaces
1. **Public Storefront (`/`, `/courses`, `/bundles`, `/instructors`, `/about`, `/contact`, `/faq`)**: Branded with Maarifazone's visual identity — **Midnight Slate (`#0f172a`)** primary, **Deep Slate (`#1e293b`)** secondary, and balanced **Warm Amber (`#f99f1e`)** accent — featuring live AJAX course search, currency switcher (`TZS`/`USD`), announcement marquee, promotional banners, and course/bundle detail views.
2. **Admin Control Center (`/admin/*`)**: Unified dashboard (`DashboardController`, `RoleDashboardService`), collapsible permission-aware sidebar (`partials/admin-sidebar.blade.php`), modernized `/admin/courses` management table (4-per-page pagination, live AJAX search, status tabs, lifecycle controls), visual Course Builder, payment/withdrawal approval queues, user security actions, CMS editors, and system maintenance/backup consoles.
3. **Instructor Studio (`/instructor/*`)**: Assigned course catalog, scholar roster & progress inspector, analytics charts, review response interface, live class scheduler, discussion moderation board, bundle/coupon managers, and earnings/withdrawal workspace.
4. **Scholar Portal & Learning Player (`/student/*`)**: Balanced Midnight Slate (`#0f172a`) dashboard with live summary widget, My Courses grid, interactive course player (`/student/courses/{id}/access`) with collapsible module/topic sidebar displaying free/paid/locked pricing badges, locked-topic upgrade/unlock view (`locked-content.blade.php`), live classes schedule, payment history, Community Q&A, AI Study Assistant chat, notifications center, and support tickets.

### 3.2 Hardware Interfaces
- Standard Linux/cPanel server hosting PHP 8.3+, MySQL/MariaDB, and filesystem storage for uploaded course media, PDF/slide attachments, payment receipts, and ZIP system backups.
- Responsive client interfaces supporting desktop monitors, laptops, tablets, and mobile smartphones (including camera scanning of the Lipa Namba `61237100` TANQR code during offline checkout).

### 3.3 Software Interfaces

| External System / Package | Protocol / Interface | Functional Purpose |
| :--- | :--- | :--- |
| **MySQL / MariaDB** | PDO (`pdo_mysql`) TCP / Unix Socket | Relational persistence for all users, RBAC, courses, modular topics, enrollments, payments, discussions, tickets, and CMS records |
| **Pesapal API v3 (`PesapalService`)** | HTTPS REST + OAuth Token + Express Iframe + IPN & Status Callback | Tanzanian Mobile Money (`M-Pesa`, `Mixx by Yas / Tigo Pesa`, `Airtel Money`, `HaloPesa`) and debit/credit cards |
| **Stripe (`stripe/stripe-php`)** | HTTPS REST + Checkout Callback + Stripe Connect | International card payments and instructor Stripe Connect payout onboarding |
| **Flutterwave & PayPal** | HTTPS REST + Redirect Callbacks | Regional African and international online checkout gateways (when enabled in Admin) |
| **Lipa Namba / TANQR (Offline)** | Seeded Merchant QR PDF/PNG (`61237100_QR-2.pdf` / `.png`) + Receipt Upload | Manual Tanzanian mobile/bank payment to Lipa Namba `61237100` (`KOMANYA LUCAS NGONZELA`) with Admin verification |
| **Wolinet AI (`WolinetService`)** | HTTPS OpenAI-compatible REST & SSE API (`https://lango.wolinet.com/v1`) | Scholar AI Study Assistant (`/student/ai-chat`) and Admin AI Course Builder / Studio / Description Generator |
| **Zoom & Google Meet (`LiveClassService`)** | Zoom Server-to-Server OAuth v2 REST API / Google Meet / Custom URLs | Automated live class room provisioning, scheduling, start/end control, and join link distribution |
| **YouTube Data / Playlist (`YouTubePlaylistService`)** | HTTPS API / Embed | Importing structured YouTube playlists into course topics/lessons and playing embedded lectures |
| **SMTP Mail (`SmtpConfigurator`)** | SMTP (TLS/SSL) + Laravel Mail & Notifications | Welcome emails, email verification, OTP login codes, password resets, payment receipts, live class reminders, and broadcasts |
| **Document, Image & QR Engines** | `DomPDF`, `FPDF`, `Maatwebsite Excel` / `PhpSpreadsheet`, `Intervention Image`, `QrCodeService` | Payment receipt PDFs, student/report exports (PDF/XLSX/CSV), auto-resized images/avatars, and QR generation |
| **Security & Observability** | `Laravel Fortify`, `Laravel Sanctum`, `Spatie Permission`, `Spatie Activitylog`, `RecaptchaService`, `Opcodes Log Viewer` | MFA/2FA, Bearer API tokens, RBAC, immutable audit trail (`activity_log`), bot protection, and log inspection |

### 3.4 Communications Interfaces
- All production web and REST API traffic shall use **HTTPS/TLS** (`https://maarifa23.com`) with `SESSION_SECURE_COOKIE=true`.
- Mobile clients authenticate via **Laravel Sanctum** Bearer tokens over JSON HTTPS endpoints subject to rate limiting (`throttle:api`).
- In-portal notification bells, dashboard summaries, and payment status indicators update via lightweight JSON endpoints (`/student/notifications/feed`, `/student/dashboard/live-summary`, `/student/payments/live-status`, `/instructor/notifications/feed`).

---

## 4. Functional Requirements

### `R1` Scholar / Student (`student`)

| Ref | Requirement Description |
| :--- | :--- |
| `R1.1` | The system shall allow Scholars to self-register (`/register`) and sign in (`/login`) with optional email verification, reCAPTCHA, and email OTP verification, redirecting automatically to `/student/dashboard`. |
| `R1.2` | The system shall allow Scholars to sign out cleanly (`GET` / `POST` `/logout`). |
| `R1.3` | The system shall allow Scholars to view and update profile details, profile photo, password, notification preferences (`/student/settings`), and submit account deletion requests. |
| `R1.4` | The system shall allow Scholars to browse published courses and bundles, filter by category/language/pricing, switch display currency (`TZS`/`USD`), and enroll in free courses, full paid courses, or individual paid topics (`course_topics`). |
| `R1.5` | The system shall provide Scholars with a My Courses dashboard (`/student/my-courses`) displaying active enrollments (both full-course and modular topic-level enrollments), completion percentages, and quick resume links. |
| `R1.6` | The system shall allow Scholars to view payment history and live approval statuses (`/student/payments`, `/student/payments/live-status`), including pending offline Lipa Namba receipt reviews. |
| `R1.7` | The system shall allow Scholars to access course lessons in the learning player (`/student/courses/{id}/access`), mark lessons complete, track progress, search course content, and unlock locked paid topics seamlessly via checkout. |
| `R1.8` | The system shall allow Scholars to submit and update course reviews, join scheduled Live Classes (`/student/live-classes`), participate in course discussions and Community Q&A (`/student/community`), chat with the AI Study Assistant (`/student/ai-chat`), manage notifications, and submit/track Admin Support Tickets (`/student/tickets`). |

### `R2` Instructor (`instructor`)

| Ref | Requirement Description |
| :--- | :--- |
| `R2.1` | The system shall allow prospective educators to apply via `/become-instructor`; pending instructors shall be routed to `/instructor/pending` until approved by Administration. |
| `R2.2` | The system shall allow approved Instructors to sign in to `/instructor/dashboard`, view performance KPIs and analytics (`/instructor/analytics`), and update profile, password, and notification settings (`/instructor/settings`). |
| `R2.3` | The system shall display all courses assigned to the Instructor (as primary or assistant/co-instructor) under `/instructor/courses` while **blocking** direct course creation, repricing, or deletion (`HTTP 403` / redirect notice), preserving Admin curation authority. |
| `R2.4` | The system shall allow Instructors to inspect enrolled Scholars and per-lesson progress on their assigned courses (`/instructor/students`, `/instructor/students/{id}`). |
| `R2.5` | The system shall allow Instructors to schedule, update, start, and end Live Classes (`/instructor/live-classes`) linked to assigned courses or lessons, automatically notifying enrolled scholars. |
| `R2.6` | The system shall allow Instructors to manage course discussions (create posts, reply, pin threads, mark announcements, delete inappropriate posts/replies) and respond to course reviews (`/instructor/reviews`). |
| `R2.7` | The system shall allow Instructors to manage course bundles (`/instructor/bundles`) and discount coupons (`/instructor/coupons`) where authorized. |
| `R2.8` | The system shall allow Instructors to monitor revenue-share earnings (`/instructor/earnings`), connect Stripe payout accounts, and submit withdrawal requests (`/instructor/withdrawals`). |

### `R3` Administrator (`admin`) & Staff Permissions

| Ref | Requirement Description |
| :--- | :--- |
| `R3.1` | The system shall provide Administrators a centralized control panel (`/admin/dashboard`) with revenue, enrollment, course, scholar, instructor, and pending-action analytics. |
| `R3.2` | The system shall allow Administrators to create, edit, organize (topics & lessons), price (full course and per-topic), publish, approve, reject, soft-delete, and permanently delete courses (`/admin/courses/*`) using the modernized paginated catalog (4 per page + real-time AJAX search + status tabs) and Course Builder. |
| `R3.3` | The system shall allow Administrators to manage Course Categories (`/admin/course-categories`), Course Languages (`/admin/course-languages`), Bundles (`/admin/bundles`), and Coupons (`/admin/coupons`). |
| `R3.4` | The system shall allow Administrators to create, edit, view, export, approve/reject, block/unblock, force password reset, delete, and impersonate Scholars and Instructors (`/admin/students`, `/admin/instructors`, `/admin/users`, `/admin/impersonate/*`). |
| `R3.5` | The system shall allow Administrators to manage custom Staff accounts and Spatie RBAC Roles & Permissions (`/admin/staff/*`), review Account Deletion Requests (`/admin/account-deletions`), and moderate Course Reviews (`/admin/reviews`). |
| `R3.6` | The system shall allow Administrators to manage Enrollments (`/admin/enrollments/*`), Payments (`/admin/payments/*`), the dedicated Offline Lipa Namba Pending Queue (`/admin/payments/offline-pending`), and Instructor Withdrawal Requests (`/admin/withdrawals/*`). |
| `R3.7` | The system shall allow Administrators to configure all platform modules under `/admin/settings/*` (Platform, AI, Email Notifications, SMTP, Account Deletion, Course Policies, Branding, Chat, Contact, Authentication/Security, reCAPTCHA, Revenue Split, Tax, Withdrawals, Support, Custom Scripts, Cron Setup, Live Class Providers, Payment Gateways, and Languages). |

### `R4` Public Storefront, Catalog, Bundles & Dual Currency

| Ref | Requirement Description |
| :--- | :--- |
| `R4.1` | The system shall present a public storefront (`/`) featuring configurable hero sections, announcement marquee, banners, featured courses, categories, instructor showcase, testimonials, FAQs, and newsletter signup. |
| `R4.2` | The system shall provide real-time AJAX search (`/live-search`) and multi-filter catalog browsing (`/courses`, `/courses-catalog`) returning published public courses with topic/lesson counts, pricing, ratings, and thumbnails. |
| `R4.3` | The system shall display full course detail pages (`/courses/{course}`) listing objectives, requirements, curriculum outline with free/paid topic indicators, previewable lessons, instructor profile, FAQs, and approved reviews. |
| `R4.4` | The system shall support multi-course Bundles (`/bundles`, `/bundles/{id}`) with discounted bundle pricing and unified enrollment across all included courses. |
| `R4.5` | The system shall allow visitors and authenticated users to toggle display currency (`TZS` / `USD`) via `/currency/{code}` while settling payment transactions accurately according to configured exchange rates and course currency (`price_currency`). |

### `R5` Modular Pay-Per-Topic Pricing, Checkout & Payment Gateways

| Ref | Requirement Description |
| :--- | :--- |
| `R5.1` | The system shall allow each course topic (`course_topics`) to be configured as `is_free = true` or individually priced (`price > 0`), enabling Scholars to enroll in free modules immediately and purchase individual paid topics (`payments.course_topic_id`, `enrollments.course_topic_id`) or upgrade to the full course at any time. |
| `R5.2` | The checkout interface (`/courses/{id}/checkout`, `/bundles/{id}/checkout`) shall render **exclusively active/enabled payment gateways** (`payment_gateway_settings.is_enabled = true`); any gateway disabled in Admin shall be completely hidden from checkout selection and rejected server-side if submitted. |
| `R5.3` | The system shall support **Pesapal v3** Express Iframe checkout (`/payment/pesapal/callback`, `/payment/pesapal/ipn`, `/payment/pesapal/status`) for Tanzanian mobile money (`M-Pesa`, `Mixx by Yas / Tigo Pesa`, `Airtel Money`, `HaloPesa`) and cards, verifying transaction status server-side before activating enrollment. |
| `R5.4` | The system shall support **Stripe**, **Flutterwave**, and **PayPal** online checkout callbacks (`/payment/{provider}/callback`) whenever enabled and configured with credentials in Admin. |
| `R5.5` | The system shall support **Offline Lipa Namba / TANQR** checkout seeded with Lipa Namba `61237100` (`KOMANYA LUCAS NGONZELA` / `TIPS · Selcom Pay TANQR`), automatically rendering the scannable QR image and downloadable PDF (`61237100_QR-2.pdf` / `.png`) at checkout, capturing the scholar's transaction reference and receipt upload, and queuing the payment for Admin approval. |
| `R5.6` | Upon payment completion (automatic online callback/IPN or Admin approval of offline receipt), the system shall atomically activate the corresponding full-course, topic-specific, or bundle enrollment, apply coupon usage tracking (`coupon_usages`), compute tax, and credit instructor revenue shares (`RevenueShareService`). |

### `R6` Multimedia Learning Player, Video Streaming & Drip Scheduling

| Ref | Requirement Description |
| :--- | :--- |
| `R6.1` | The system shall provide a responsive Scholar learning player (`/student/courses/{courseId}/access`) organizing curriculum hierarchically by `CourseTopic` and `Lesson` with live sidebar refresh (`/sidebar/refresh`), content search (`/search`), and lesson loading (`/lesson/load`). |
| `R6.2` | The system shall support diverse multimedia lesson types (`lesson_type`): uploaded local video (streamed with HTTP Byte-Range seeking via `/api/video/stream`), external YouTube/Vimeo video URLs, rich HTML reading notes (`content_text`), and downloadable/inline PDF, document, or slide attachments (`attachment_path`, `attachment_name`, `attachment_type`). |
| `R6.3` | The system shall enforce access gates on every lesson load: free topics (`topic.is_free`), free/preview lessons (`lesson.is_free` / `lesson.is_preview`), full-course enrollments, and matching topic-specific enrollments shall grant access; locked paid topics shall render an interactive `locked-content` view displaying topic price and direct checkout buttons for unlocking the topic or full course. |
| `R6.4` | Clicking **Next** or **Previous** (`/item/{itemId}/next`, `/item/{itemId}/previous`) across topic boundaries shall navigate smoothly even into locked paid modules (rendering the unlock/checkout prompt rather than failing with a 403/500 error). |
| `R6.5` | The system shall persist per-lesson watch/reading progress (`/lesson/progress`) and completion state (`/lesson/complete`) in `lesson_progress`, support optional drip release schedules (`drip_days`, `drip_date`), and display a course completion screen (`/completion`) once all lessons are finished. |

### `R7` Live Classes, Course Discussions, Community Q&A & AI Study Assistant

| Ref | Requirement Description |
| :--- | :--- |
| `R7.1` | The system shall allow Instructors to schedule Live Classes via `LiveClassService` with automated **Zoom** (Server-to-Server OAuth API) or **Google Meet** provisioning or custom meeting URLs, optionally linked directly to a course lesson (`is_live`, `live_class_id`). |
| `R7.2` | The system shall track live class lifecycle states (`scheduled`, `live`, `ended`), expose join links to enrolled scholars (`/student/live-classes`), and dispatch automated schedule/start notifications. |
| `R7.3` | The system shall provide per-course **Course Discussions** (`/student/courses/{courseId}/discussions/*`, `/instructor/discussions/*`) supporting threads, replies, likes, instructor pinning, and announcements. |
| `R7.4` | The system shall provide a platform-wide **Community Q&A** forum (`/student/community/*`, `/api/community/*`) supporting question posting, answers, up/down voting, and accepted-answer marking. |
| `R7.5` | The system shall integrate **Wolinet AI** (`WolinetService`, `Wolinet Max`) to power both the **Scholar AI Study Assistant** (`/student/ai-chat`, persisting conversations in `ai_chat_messages`) and **Admin AI Course Authoring** (`/admin/courses/ai-builder`, `/admin/courses/ai-studio`, `/admin/courses/generate-description`). |

### `R8` Support Desk, Notifications, Reviews & Communication Governance

| Ref | Requirement Description |
| :--- | :--- |
| `R8.1` | The system shall enforce the anti-disintermediation policy: no direct 1-on-1 private scholar–instructor messaging exists; all private operational or billing inquiries route through the centralized **Support Ticket System** (`/student/tickets/*` → `/admin/tickets/*`) with multi-reply threads, file attachments, and status tracking. |
| `R8.2` | The system shall maintain configurable transactional email templates (`notification_templates`), per-user notification preferences (`user_notification_settings`), in-app real-time notification bells (`/notifications/feed`), and Admin broadcast notifications (`admin_notification_histories`). |
| `R8.3` | The system shall allow enrolled Scholars to submit and edit star ratings and written reviews (`/courses/{courseId}/reviews`), subject to Admin moderation (`/admin/reviews/*`) and Instructor replies. |

### `R9` CMS, Localization, Reporting, Backups & System Operations

| Ref | Requirement Description |
| :--- | :--- |
| `R9.1` | The system shall provide a full **Frontend CMS** (`/admin/frontend/*`, `/admin/banners`, `/admin/custom-pages`) managing homepage blocks, About/Contact/FAQ pages, SEO meta tags, announcement marquee, banners, drag-and-drop header/footer menus, custom slug pages, and uploadable themes. |
| `R9.2` | The system shall provide a **Language Manager** (`/admin/settings/languages/*`) enabling Admins to add/remove locales and edit translation keys live via `LanguageManagerService`. |
| `R9.3` | The system shall provide platform **Reports & Exports** (`/admin/reports`, `/admin/students/export`) supporting PDF, Excel (`.xlsx`), and CSV downloads, plus newsletter campaign management (`/admin/settings/newsletter`). |
| `R9.4` | The system shall provide operational maintenance tools: on-demand **System Backups** (`/admin/backups/*`), **System Maintenance** status/cache-clear/storage-link utilities (`/admin/settings/system/*`), **Audit Logs** (`/admin/audit-logs`), **Log Viewer**, **Cron Runner** (`/cron/run`), and **System Updater** (`/admin/updater`). |

### `R10` Sanctum REST API (Scholar & Instructor Mobile Clients)

| Ref | Requirement Description |
| :--- | :--- |
| `R10.1` | The system shall expose public JSON endpoints (`/api/settings`, `/api/home`, `/api/courses`, `/api/categories`, `/api/bundles`, `/api/instructors`, `/api/community/questions`, `/api/video/stream`) and auth endpoints (`/api/auth/register`, `/api/auth/login`, OTP verify/resend). |
| `R10.2` | The system shall expose `auth:sanctum` + `throttle:api` **Scholar API** endpoints covering profile/photo/password/deletion, notifications, dashboard, course & bundle enrollment, payment verification (Stripe, Pesapal, PayPal), payment history & PDF receipts, course player & lesson completion, discussions, live classes, Community Q&A, AI chat, coupon validation, and support tickets. |
| `R10.3` | The system shall expose `auth:sanctum` + `throttle:api` **Instructor API** endpoints (`/api/instructor/*`) covering auth/OTP/password reset, dashboard, analytics, settings, assigned courses & bundles, scholar progress, review replies, earnings & withdrawals, coupons, course discussions, and live class CRUD/start/end controls. |

---

## 5. Non-Functional Requirements

### 5.1 Security Requirements

#### 5.1.1 Confidentiality & Credential Protection
1. Passwords shall be hashed using bcrypt (`>= 12` rounds); sensitive gateway, SMTP, and AI credentials stored in `platform_settings` / `payment_gateway_settings` shall use Laravel encrypted storage casts.
2. Production environments shall enforce HTTPS/TLS with `SESSION_SECURE_COOKIE=true`, `APP_DEBUG=false`, `chmod 600 .env`, and web server rules denying direct HTTP access to `.env`, `.git`, and hidden dotfiles.

#### 5.1.2 Authentication, Lockout & Account Hardening (`LoginController`, `EnforceSrsSecurity`)
3. Accounts flagged with `force_password_reset = true` or exceeding configurable password expiry (`srs_password_expiry_days`) shall be intercepted and redirected to `/password/force-change` before accessing any portal route.
4. Failed login protection (`srs_lockout_enabled`, enabled by default) shall lock an account after configurable failed attempts (default `srs_max_attempts = 3`) for a progressive cooldown (`5 * lockout_count` minutes) and automatically suspend the account (`is_blocked = true`) upon reaching `3` lockouts until unblocked by an Administrator.
5. Suspended (`is_blocked = true`) sessions shall be terminated immediately on the next request with session invalidation and CSRF token regeneration.
6. The platform shall support configurable Email OTP login (`OtpService`), Laravel Fortify Two-Factor Authentication, email verification, and Google reCAPTCHA (`RecaptchaService`).

#### 5.1.3 Session Management & Access Control
7. `EnforceSrsSecurity` middleware shall enforce configurable inactivity idle timeout (default **5 minutes**, `srs_idle_timeout_minutes`) and optional single-active-session enforcement (`srs_single_session_enabled`, tracking `active_session_id`), automatically displacing stale device sessions.
8. Every web portal route shall enforce authentication and role guards (`CheckRole`, `CheckApprovedInstructor`, Spatie permissions); every mobile API route shall enforce `auth:sanctum` and `throttle:api`.
9. Admin user impersonation shall cleanly isolate session state and allow one-click exit (`/admin/stop-impersonating`).

#### 5.1.4 Auditability & Data Integrity
10. Security and operational events (logins, failed attempts, lockouts, auto-blocks, idle timeouts, concurrent session displacements, user blocks/unblocks, payment approvals, role updates) shall be logged immutably via `spatie/laravel-activitylog` (`activity_log`) with actor ID, event type, IP address, and timestamp.
11. Financial transactions, payment gateway verifications, enrollment creations, coupon usage increments, and instructor balance credits shall execute atomically with referential foreign-key constraints.

### 5.2 Software Quality Attributes

#### 5.2.1 Maintainability & Modularity
12. Business logic shall remain cleanly separated into dedicated service classes under `app/Services/` (`PaymentGatewayService`, `PesapalService`, `RevenueShareService`, `LiveClassService`, `WolinetService`, `FileUploadService`, `SettingsRepository`, `RoleDashboardService`, `SystemBackupService`, etc.) rather than bloated controllers.

#### 5.2.2 Usability & Visual Consistency
13. All portals shall maintain a balanced, accessible responsive layout using Maarifazone's brand palette — **Midnight Slate (`#0f172a`)**, **Deep Slate (`#1e293b`)**, and restrained **Warm Amber (`#f99f1e`)** highlights — across desktop, tablet, and mobile viewports.
14. Administrative tables and catalogs (such as `/admin/courses`) shall provide instant AJAX search, status filter tabs, clean pagination, and clear confirmation dialogs before destructive actions.
15. Client-side polling in learner and instructor portals shall gracefully handle offline/disconnected browser states without spamming console errors.

#### 5.2.3 Performance & Availability
16. Production deployments shall cache Laravel configuration, routes, and Blade views (`config:cache`, `route:cache`, `view:cache`), optimize Composer autoloaders (`--no-dev --optimize-autoloader`), and serve precompiled static assets directly from `public/`.
17. Standard catalog queries, learning player loads, and admin reports shall respond promptly using eager-loaded Eloquent relations and paginated result sets.

---

## 6. System Architecture & Project Structure

The repository follows standard Laravel `13.x` modular organization:

```text
maarifazone/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/          # 34 controllers (Courses, Payments, Students, Instructors, Staff, Settings, CMS, Backups, Tickets, AuditLogs, etc.)
│   │   │   ├── Api/            # 19 Scholar/Public API controllers + Api/Instructor/ (13 Instructor API controllers)
│   │   │   ├── Auth/           # Login, OTP, Forgot/Reset Password, Email Verification, ForcePassword
│   │   │   ├── Front/          # Home, Courses, CourseEnrollment (Checkout & Callbacks), Bundles, Currency, Instructors, Reviews, Pages
│   │   │   ├── Instructor/     # 15 controllers (Dashboard, CourseBuilder [shared with Admin], Courses, Students, LiveClass, Discussions, Earnings)
│   │   │   ├── Student/        # 12 controllers (Dashboard, MyCourses, StudentCourse player, Payments, LiveClass, Discussions, Community, AiChat, Tickets)
│   │   │   ├── CronController.php
│   │   │   └── HelpController.php
│   │   └── Middleware/         # CheckRole, CheckApprovedInstructor, EnforceSrsSecurity, SetLocale
│   ├── Models/                 # 46 Eloquent domain models (User, Course, CourseTopic, Lesson, Enrollment, Payment, Bundle, LiveClass, etc.)
│   └── Services/               # 22 domain services (PesapalService, PaymentGatewayService, RevenueShareService, LiveClassService, WolinetService, etc.)
├── database/
│   ├── migrations/             # Complete schema evolution including streamlining (2026_11_20) & modular pay-per-topic (2026_11_21)
│   └── seeders/                # 15 idempotent seeders (RoleSeeder, AdminSeeder, PaymentGatewaySettingSeeder, PayPerTopicDemoSeeder, etc.)
├── deploy/                     # Automated cPanel/Linux setup & zero-hardcoded-path deployment scripts
│   ├── first-time-server-setup.sh
│   ├── deploy.sh
│   └── push-db-and-assets-to-server.sh
├── public/
│   ├── assets/                 # Precompiled frontend/portal assets + payment/61237100_QR-2.pdf & .png
│   └── themes/                 # Theme assets
├── resources/views/            # Blade templates (admin/, instructor/, student/, courses/, bundles/, home/, auth/, checkout.blade.php)
├── routes/                     # web.php, auth.php, admin.php, instructor.php, student.php, api.php
└── tests/Feature/              # Automated PHPUnit verification suites
```

---

## 7. System Data Model Overview

The relational MySQL schema (`maarifazone_db`) organizes all active entities into six normalized domain groups:

| Domain Group | Core Active Tables | Key Relationships & Responsibilities |
| :--- | :--- | :--- |
| **Identity, RBAC & Security** | `users`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`, `personal_access_tokens`, `activity_log`, `account_deletion_requests`, `countries` | 3 canonical roles (`admin`, `instructor`, `student`) + custom staff roles, 37 permissions, lockout/idle/expiry/session security columns, Sanctum API tokens, immutable security audit log |
| **Courses & Modular Curriculum** | `courses`, `course_categories`, `course_languages`, `course_co_instructors`, `course_faqs`, `course_topics`, `lessons`, `lesson_progress`, `live_classes` | Online courses (`price_currency`, `pricing_model`), modular topics (`is_free`, `price`), multimedia lessons (`lesson_type`, `video_type/path/url`, `attachment_*`, `content_text`, `is_preview`, `is_free`, `drip_*`), scholar progress, Zoom/Google Meet live classes |
| **Commerce, Enrollments & Payouts** | `enrollments`, `payments`, `payment_gateway_settings`, `bundles`, `bundle_courses`, `bundle_enrollments`, `coupons`, `coupon_usages`, `instructor_withdrawals` | Full-course & per-topic (`course_topic_id`) enrollments and payments, active-only gateways (Pesapal, Stripe, Flutterwave, PayPal, Offline Lipa Namba `61237100`), bundles, coupons, tax, revenue shares, instructor withdrawals |
| **Discussions, Community & AI** | `course_discussions`, `course_discussion_replies`, `course_discussion_likes`, `course_discussion_reply_likes`, `community_questions`, `community_answers`, `community_votes`, `ai_chat_messages`, `reviews`, `review_replies` | Monitored course discussion threads/announcements, public Community Q&A voting & accepted answers, Wolinet AI Study Assistant history, moderated course reviews |
| **Support & Notifications** | `support_tickets`, `support_ticket_messages`, `support_ticket_attachments`, `notifications`, `notification_templates`, `user_notification_settings`, `admin_notification_histories`, `newsletter_subscribers` | Centralized Admin Support Desk (replacing private 1-on-1 chat), real-time database notifications, configurable email templates, broadcast histories, newsletter campaigns |
| **CMS, Branding & Operations** | `platform_settings`, `frontend_settings`, `banners`, `menus`, `menu_items`, `custom_pages`, `cache`, `jobs` | Global settings (branding `#0f172a`/`#1e293b`/`#f99f1e`, SMTP, AI, auth security, revenue/tax), CMS homepage/about/contact/FAQ/SEO/marquee/themes, custom slug pages, queues |

---

## 8. Deployment, Automation & Quality Verification

### 8.1 Automated Production Deployment (`deploy/`)
- **First-Time Provisioning (`deploy/first-time-server-setup.sh`)**: Auto-detects cPanel CLI PHP (`ea-php83` with `pdo_mysql` and `tokenizer`), configures `.env` safely via PHP STDIN (handling special characters in passwords), installs Composer dependencies via `curl`/`composer.phar` with `-d allow_url_fopen=1 -d memory_limit=-1`, verifies MySQL connectivity (supporting socket/TCP fallback), runs migrations and idempotent seeders (`DatabaseSeeder` including `PayPerTopicDemoSeeder` and `PaymentGatewaySettingSeeder`), links `public/storage`, sets cPanel account file ownership (`maarifazone:maarifazone`), installs the scheduler cron job, and executes a post-deploy HTTP health check.
- **Routine Zero-Hardcoded-Path Updates (`deploy/deploy.sh`)**: Pulls `origin/main` from GitHub, enables maintenance mode, refreshes dependencies, runs migrations (and optional `--seed` or `--with-sql`), clears and warms Laravel caches, restores permissions, brings the app online, and verifies HTTP `200`/`302` health.

### 8.2 Automated Verification Suite (`tests/Feature/`)
Every release is validated against automated PHPUnit feature tests verifying core platform guarantees:
- `MaarifazoneThreeRoleWorkflowTest` — enforces 3-role RBAC boundaries (Admin-only course creation, Instructor assignment isolation, Scholar portal access).
- `AdminCourseCatalogModernizationTest` — validates 4-per-page pagination, AJAX search, status filters, and course lifecycle operations.
- `CourseBuilderModularPricingTest` — validates topic-level `is_free` / `price` configuration and multimedia lesson persistence.
- `ScholarPayPerTopicLearningTest` — validates free vs. paid topic access gates, locked-content rendering, Next/Previous paywall navigation, and topic unlock checkout.
- `StudentCourseAccessTest` — validates learning player access, lesson loading, progress updates, and completion tracking.
- `PesapalIntegrationTest` — validates active-only payment gateway filtering, Pesapal v3 checkout/IPN callbacks, and offline Lipa Namba `61237100` QR checkout.
- `CurrencyExchangeSwitchTest` — validates `TZS`/`USD` currency switching and checkout amount consistency.
