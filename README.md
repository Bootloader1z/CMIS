# CMIS — Case Management Information System

A Laravel 10 web application for managing traffic adjudication cases (TAS files, admitted cases, archives), officers, violations, analytics, and audit trails.

> **AI-DLC**: This project uses [AI-DLC](https://github.com/awslabs/aidlc-workflows) v0.1.8. Rules are in `.aidlc/`. Start any development task with: `"Using AI-DLC, ..."`

---

## Features

- **Case Management** — Contested (TAS), Admitted, and Archived cases with full history tracking
- **Officer & Violation Management** — Departments, apprehending officers, traffic violations
- **Analytics Dashboard** — Charts (ECharts, ApexCharts) for monthly trends, vehicle types, case status
- **Audit Trail** — Full activity log with user attribution
- **Chat** — Internal messaging (G5ChatMessage)
- **User Management** — Role-based access (admin / user), profile management
- **Redis Cache** — Dashboard and analytics data cached in Redis/ElastiCache
- **S3 File Storage** — Attachments stored in AWS S3 (or local for dev)
- **Queue Worker** — Background jobs via Redis queue
- **Docker Ready** — nginx + PHP-FPM + MySQL + Redis, all hardened

---

## Quick Start (Docker)

```bash
cp .env.example .env
# Edit .env — set APP_KEY, DB_PASSWORD, etc.
php artisan key:generate --show   # paste into APP_KEY

docker compose up -d
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan storage:link
```

Access at **http://localhost:8080**

---

## Cloud Deployment (AWS)

| Service | AWS Equivalent | .env variable |
|---------|---------------|---------------|
| MySQL   | RDS Aurora MySQL | `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` |
| Redis   | ElastiCache (Redis) | `REDIS_HOST`, `REDIS_PASSWORD`, `REDIS_PORT` |
| Files   | S3 | `AWS_BUCKET`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY` |
| Queue   | SQS (optional) | `QUEUE_CONNECTION=sqs` |

For production, set:
```env
APP_ENV=production
APP_DEBUG=false
CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
FILESYSTEM_DISK=s3
```

---

## Installation (Manual)

```bash
git clone https://github.com/Bootloader1z/CMIS.git
cd CMIS
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
```

---

## Requirements

- PHP 8.1+ with extensions: `pdo_mysql`, `redis`, `gd`, `zip`, `mbstring`, `opcache`
- MySQL 8.0+ / AWS RDS
- Redis 7+ / AWS ElastiCache
- Composer 2

---

## Security

- Passwords hashed with `bcrypt` (Hash::make) — no reversible encryption
- Login rate limiting (5 attempts/min per IP+username)
- Session regeneration on login/logout
- Security headers middleware (X-Frame-Options, CSP, Permissions-Policy, etc.)
- nginx security headers (COOP, CORP, CSP)
- PHP hardening: `disable_functions`, `open_basedir`, `expose_php=Off`
- Docker: non-root, read-only rootfs, all capabilities dropped, resource limits

---

## Architecture

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php       # Login (bcrypt + rate limit), register, logout
│   │   ├── DashboardController.php  # Main CRUD + analytics
│   │   └── UserController.php       # Audit trail, notifications
│   └── Middleware/
│       ├── SecurityHeaders.php      # HTTP security headers
│       ├── AdminAuthentication.php  # role==1
│       └── UserAuthentication.php   # role==0
├── Models/
│   ├── TasFile.php                  # Contested cases
│   ├── admitted.php                 # Admitted cases
│   ├── archives.php                 # Archived cases
│   └── ...
├── Services/
│   ├── StorageService.php           # S3/local file abstraction
│   └── CacheService.php             # Redis cache helpers
└── Traits/
    └── HasCaseHistory.php           # Shared: logHistory, checkCompleteness, addViolation
```

---

## Changelog

### v2.0.0 (2026-05-13) — Cloud-Ready Refactor (AI-DLC guided)

**Security**
- Fixed critical vulnerability: replaced `Crypt::decryptString` (reversible) with `Hash::check` (bcrypt) for login
- Added login rate limiting (5 attempts/min per IP+username via `RateLimiter`)
- Added `session()->regenerate()` on login and `invalidate()` on logout
- Added `SecurityHeaders` middleware: X-Frame-Options, X-Content-Type-Options, CSP, Permissions-Policy, COOP
- Fixed `setFullnameAttribute` bug that was overwriting `username` field
- Added password confirmation and min:8 validation on registration
- Added `unique:users,username` and `unique:users,email` validation on registration

**Performance**
- Added DB indexes on `tas_files`, `admitteds`, `archives`, `users` for frequently queried columns
- Added `$casts` for `date_received` (date) and `fine_fee` (decimal:2) on all case models

**Code Quality**
- Extracted `HasCaseHistory` trait — eliminates ~150 lines of duplicated code across TasFile, admitted, archives
- Trait covers: `logHistory()`, `checkCompleteness()`, `addViolation()`, all shared mutators/accessors

**Redis Integration**
- `CacheService` — Redis-backed caching for dashboard counts, analytics, reference data
- Session driver defaulted to `redis`; cache driver defaulted to `redis`
- Session encryption enabled by default (`SESSION_ENCRYPT=true`)

**S3 / File Storage**
- `StorageService` — cloud-agnostic abstraction (local ↔ S3 via `FILESYSTEM_DISK`)
- S3 disk configured with `visibility=private` + temporary signed URLs
- Added `cloud` disk alias always pointing to S3
- Added `league/flysystem-aws-s3-v3` and `aws/aws-sdk-php` to composer.json

**Docker**
- Full stack: nginx + PHP-FPM + MySQL 8 + Redis 7 + queue worker
- PHP-FPM with Redis extension (`pecl install redis`)
- All containers: non-root, read-only rootfs, capabilities dropped, resource limits
- nginx security headers (CSP, COOP, CORP, Permissions-Policy)
- Queue worker container (`php artisan queue:work redis`)
- Health checks on all services

**AI-DLC**
- Added `.aidlc/` rules directory (v0.1.8)
- Added `.kiro/steering/ai-dlc.md`

---

## License

MIT
