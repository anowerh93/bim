# BIM Course App — Backend Architecture

> Production backend architecture for the BIM Course Management system. Authoritative reference for *how* the backend is structured and *why*. Pair with `01-REQUIREMENTS-AND-DATA-MODEL.md` (data model), `03-BACKEND-AND-API-GUIDE.md` (phase order), `prompt.md` (build prompts), and `CLAUDE.md` (rules).
> This is a self-hosted, government-institute application. Treat security, data ownership, and recoverability as first-class, not afterthoughts.

---

## 1. Stack

| Layer | Choice | Notes |
|---|---|---|
| Language/runtime | PHP 8.3+ | required by Laravel 13 |
| Framework | Laravel 13.x | current stable; ~2 yr security window |
| Admin/teacher UI | Filament v5.x | multi-panel (admin + teacher), Livewire-based |
| API auth | Laravel Sanctum | bearer tokens for the mobile app |
| Database | MySQL 8.x | InnoDB, utf8mb4 |
| Queue | database driver (start) → Redis (scale) | for push fan-out & async work |
| Cache/session | file/database (start) → Redis | |
| Push | Firebase Cloud Messaging (HTTP v1) | only third-party dependency |
| File storage | local disk (private) on the VPS | served via signed/streamed routes |
| Web server | Nginx + PHP-FPM | TLS via Let's Encrypt |
| Process mgmt | Supervisor (queue worker) + cron (scheduler) | |
| Tests | Pest | feature tests are mandatory for security rules |
| Style | Laravel Pint | CI-enforced |

> Pin exact versions in `composer.json` and verify install commands against current docs — framework minor releases ship weekly. Use the latest stable patch of each major.

---

## 2. Architectural principles

1. **Single domain core, three faces.** All business rules live in a framework-agnostic **service layer**. The Filament panels (Phase 1), the API (Phase 2), and the app (Phase 3) are all thin clients of the same services. A rule (e.g. MCQ grading, notice recipient resolution) is written **once** and reused — never duplicated in a controller and a Filament action.
2. **Thin controllers / actions.** Controllers validate (Form Request), call a service, return a Resource. No business logic in controllers, models, or Filament pages.
3. **Explicit boundaries.** Validation at the edge (Form Requests + Filament schema), authorization via Policies, output shaping via API Resources. Never trust client input; never leak internal fields.
4. **Fail safe.** Security defaults are restrictive: deny by default in policies, hide answer keys by default, enforce time windows server-side.
5. **Everything testable.** Services are plain classes with dependencies injected, so they're unit-testable without HTTP.

### Request flow

```mermaid
flowchart LR
  subgraph Clients
    A["Flutter app"]
    W["Filament panels (admin / teacher)"]
  end
  A -->|"HTTPS + Bearer token"| API["API controllers /api/v1"]
  W -->|"web session"| FIL["Filament resources/pages"]
  API --> RQ["Form Requests (validate)"]
  FIL --> SCH["Filament schema (validate)"]
  RQ --> POL["Policies (authorize)"]
  SCH --> POL
  POL --> SVC["Service layer (domain logic)"]
  SVC --> MOD["Eloquent models"]
  MOD --> DB[("MySQL")]
  SVC --> JOB["Queued jobs"]
  JOB --> FCM["FCM HTTP v1"]
  SVC --> FS["File storage (private disk)"]
  API --> RES["API Resources (shape output)"]
```

---

## 3. Directory structure

```
backend/app/
├─ Models/                 # Eloquent models only (relationships, casts, scopes)
├─ Enums/                  # PHP 8 enums: Role, Shift, NoticeScope, CourseType, …
├─ Services/               # DOMAIN LOGIC — reused by Filament, API, jobs
│  ├─ Enrollment/EnrollmentService.php
│  ├─ Notice/NoticeService.php
│  ├─ Notice/RecipientResolver.php
│  ├─ Schedule/ScheduleService.php
│  ├─ Material/MaterialService.php
│  └─ Mcq/McqService.php  +  Mcq/GradingService.php
├─ Http/
│  ├─ Controllers/Api/V1/ # thin API controllers
│  ├─ Requests/Api/V1/    # Form Requests (validation)
│  └─ Resources/V1/       # API Resources (output shape)
├─ Policies/              # authorization
├─ Jobs/                  # SendNoticePush, etc. (queued)
├─ Notifications/         # FCM message construction
├─ Filament/
│  ├─ Admin/Resources/    # authority panel
│  └─ Teacher/Resources/  # teacher panel (scoped)
└─ Support/               # small helpers, DTOs
```

Keep `routes/api.php` versioned under a `v1` prefix and `auth:sanctum` middleware. Filament registers its own routes via panel providers.

---

## 4. Domain / service layer

The heart of the system. Each service owns one area and exposes intention-revealing methods.

- **EnrollmentService** — register a student into a batch (creating the user with `student_id`, email, phone if new), prevent duplicate enrollment, set roll numbers. Called by the admin Filament panel.
- **RecipientResolver** — given a notice's `scope` + `scope_id`, return the set of recipient students (and their device tokens). The single source of truth for "who gets this." Reused by the notice creation flow and the push job.
- **NoticeService** — create/publish a notice, then dispatch the push job. Authorization (who may target what scope) is enforced before calling.
- **ScheduleService** — create/update `class_sessions` for a `batch_subject`; guards that the actor owns that offering.
- **MaterialService** — attach syllabus items and files to a subject/offering; delegates file handling to storage with validation.
- **McqService** — create a test with questions/options (validating exactly one correct option per question), publish it, and read results.
- **GradingService** — the security-critical core: given a test and a student's submitted answers, compute the score **on the server**, enforce the availability window and single-attempt rule inside a DB transaction, and persist `mcq_attempts` + `mcq_answers`. The student-facing test payload is produced by a method here that **strips `is_correct`**.

Rule: a controller or Filament action may only *call* these; it must not re-implement any of this logic.

---

## 5. Data layer

- **Engine/charset:** InnoDB, `utf8mb4` (Bangla + emoji safe).
- **Keys & integrity:** every foreign key has a real DB constraint. Cascade deletes only where a child is meaningless without its parent (mcq_options → mcq_questions → mcq_tests; mcq_answers → mcq_attempts). Use `restrict`/`set null` elsewhere (never silently cascade-delete enrollments or attempts).
- **Uniqueness:** `users.student_id` unique (nullable); `users.email`/`phone` unique-where-present; `enrollments(batch_id,user_id)` unique; `batch_subjects(batch_id,subject_id)` unique; `mcq_attempts(mcq_test_id,user_id)` unique (enforces single attempt at the DB level).
- **Indexes:** all FKs, plus `notices(scope, scope_id)`, `class_sessions(batch_subject_id, scheduled_date)`, `mcq_tests(batch_subject_id, available_from, available_to)`.
- **Enums:** model with PHP 8 native enums (`Role`, `Shift`, `NoticeScope`, `CourseType`, statuses) and Eloquent enum casts — not free-text strings.
- **Timestamps & soft deletes:** all tables carry timestamps. Use **soft deletes** on records the institute may want to retain/audit (users, enrollments, notices, mcq_attempts) so nothing student-related is hard-lost.
- **Money/marks:** integers or `decimal` — never floats.
- **No business logic in models** beyond relationships, casts, and query scopes.

(Full column-level schema lives in `01-REQUIREMENTS-AND-DATA-MODEL.md`.)

---

## 6. Authentication & authorization

### Identities
- **Students** authenticate with **`student_id`** + password (app only).
- **Teachers** authenticate with **email or phone** + password (app + teacher web panel).
- **Admins** authenticate with email (admin web panel).
- **No public registration anywhere.** Accounts are created only by the authority in the admin panel. There is no signup route in the API or app.

### Web (Filament)
Two panels with separate access:
- **Admin panel** (`/admin`) — authority only.
- **Teacher panel** (`/teacher`) — teachers only, **scoped** so a teacher sees only their own `batch_subjects` and related data.

Gate panel access by role in each panel provider (`canAccessPanel`), and scope every Teacher resource query to the authenticated teacher. Students have **no** web access.

### API (Sanctum)
- `POST /login` resolves the identifier (student_id → student; else email/phone → teacher) and issues a Sanctum token. Throttle login attempts.
- Tokens carry **abilities** per role and a sensible **expiration**; `logout` revokes the current token.
- All API routes except `/login` and `/ping` require `auth:sanctum`.

### Authorization
- **Policies** for every model. Deny by default.
- Teacher ↔ only their own `batch_subjects` (and their tests/sessions/materials/notices).
- Student ↔ only their enrolled batch's data; read-only except submitting test answers.
- Enforce in **both** the API (policy + `authorize()`) and Filament (resource query scoping + policies) — same policy classes, two entry points.

---

## 7. Filament panels (Phase 1)

- **Admin resources:** Campus, Course, Subject, Batch, Enrollment (student registration — `student_id`, email, phone **required**), BatchSubject (teacher assignment), plus read views of notices/tests for oversight.
- **Teacher resources:** the teacher's own BatchSubjects, and under each: Notices (create → publishes + queues push), ClassSessions (schedule), Materials/Syllabus (upload), McqTests (build questions/options, publish, view results).
- Teacher resource queries are constrained to `teacher_id = auth()->id()`. Never rely on hiding UI alone — back it with policies.
- File uploads in Filament go through the same `MaterialService`/storage validation as the API.

---

## 8. API layer (Phase 2)

- **Versioned** under `/api/v1`; new breaking shapes go to `/v2`.
- **Controllers** are thin: Form Request → service → Resource.
- **Resources** define every response shape explicitly. The student test Resource **must not** include `is_correct`.
- **Errors** use a consistent envelope: `422 {message, errors:{field:[…]}}`, `401`, `403`, `404`, `429`. Centralize in the exception handler so the app always gets predictable JSON.
- **Pagination** on all list endpoints (`data`, `meta`, `links`).
- **Rate limiting:** strict on `/login` (per-IP + per-identifier), reasonable global throttle elsewhere.
- **CORS** limited to known origins; the mobile app uses bearer tokens, not cookies.
- The full endpoint contract is in `03-BACKEND-AND-API-GUIDE.md` §"MVP API contract".

---

## 9. MCQ subsystem (security-critical)

The most abuse-prone area; design defensively.

- **Answer keys never leave the server early.** The endpoint that returns a test to a student is built by `GradingService` and contains questions + options **without** `is_correct`. Verify with an automated test.
- **Server-side grading only.** The client submits selected option ids; the server computes the score. Never trust a client-sent score.
- **Window enforcement.** Submissions outside `[available_from, available_to]` are rejected server-side regardless of what the client shows.
- **Single attempt.** Enforced by the unique constraint on `mcq_attempts` and by the service inside a transaction.
- **Atomicity.** Creating the attempt, persisting answers, and computing the score happen in one DB transaction.
- **Result visibility.** Correct answers are released only after the window closes, and only via an explicit teacher action — not implicitly in the result payload.

---

## 10. Notifications / push

- **Channel:** FCM **HTTP v1** API (the legacy API is retired). Authenticate with a service-account key kept out of git and out of `config` (load from a path/env at runtime).
- **Device tokens:** stored per user (`users.fcm_token`), registered by the app on login; refreshed on token rotation; cleared/cleaned when FCM reports them invalid.
- **Fan-out is async.** Publishing a notice dispatches a **queued job** that calls `RecipientResolver`, then sends FCM in **batches** (FCM multicast caps apply). Never send inside the web request.
- **Idempotency & retries:** the job is safe to retry; failed sends go to the failed-jobs table for inspection.
- **Phase note:** push only becomes real in Phase 2 (devices must exist first). In Phase 1, publishing a notice just creates the record.

---

## 11. File storage

- **Private by default.** Uploads live on a **non-public** disk; files are served through an authenticated/streamed route or short-lived **signed URL**, never a guessable public path. Student materials are institute data.
- **Validation:** restrict mime types (pdf, common images, office docs as needed) and max size at the Form Request / Filament layer. Validate by content where feasible, not just extension.
- **Model:** polymorphic `attachments` table; `MaterialService` owns create/delete and ensures the actor may attach to that subject/offering.
- **Hygiene:** store original filename separately from the stored path; randomize stored names; never execute uploads.

---

## 12. Background jobs & scheduling

- **Queue worker** runs under **Supervisor** (`php artisan queue:work --tries=3 --backoff=…`), auto-restarted. Without a running worker, pushes never send.
- **Scheduler** via a single cron entry calling `schedule:run`; use it for token cleanup, backups, and any digest jobs.
- **Failed jobs** persisted; monitor and alert.

---

## 13. Configuration & secrets

- `.env` is environment-specific and **never committed**; ship a `.env.example` with blank values.
- Secrets: DB credentials, `APP_KEY`, FCM service-account path/JSON — injected via the server's environment, not the repo.
- In production: `APP_ENV=production`, `APP_DEBUG=false`, and cache config/routes/views on deploy.

---

## 14. Security checklist (production)

- [ ] **HTTPS only** (HSTS); Android blocks cleartext by default — good.
- [ ] **Validation** on every write (Form Requests / Filament schema); reject unknown fields.
- [ ] **Mass-assignment** controlled (explicit `$fillable` / guarded); never `Model::create($request->all())` blindly.
- [ ] **Password hashing** with bcrypt/argon (Laravel default); strong policy for admin/teacher passwords.
- [ ] **Login throttling** + generic error messages (don't reveal which field was wrong).
- [ ] **Sanctum tokens** scoped by ability + expiring; revoke on logout; one token per device.
- [ ] **Policies** deny-by-default; tested for cross-tenant access (teacher↔teacher, student↔batch).
- [ ] **MCQ answer keys** never exposed pre-submission; grading server-side; window + single-attempt enforced.
- [ ] **File uploads** type/size validated, stored privately, served via signed/auth routes, names randomized.
- [ ] **SQL injection** — use Eloquent/bindings only; no raw concatenated queries.
- [ ] **XSS** — API returns JSON; Filament escapes by default; sanitize any rich text.
- [ ] **CSRF** protected on web panels (Filament/session); API uses tokens, not cookies.
- [ ] **CORS** restricted to known origins.
- [ ] **Security headers** (CSP where practical, X-Content-Type-Options, etc.).
- [ ] **Secrets** never in git; FCM key and `.env` excluded.
- [ ] **Dependencies** kept patched (`composer audit` in CI).
- [ ] **Logging without PII**; never log passwords, tokens, or full student records.
- [ ] **Student-data governance** — document what's stored, who can access it, retention; get the institute's authorization in writing.

---

## 15. Logging, monitoring, errors

- Structured logs (daily channel, retained, rotated). Separate channel for push failures.
- Add an error tracker (e.g. Sentry) for the API in production.
- Health endpoint `/up` (Laravel default) for uptime checks; monitor the queue worker and disk usage.

---

## 16. Testing strategy

- **Pest** for everything. Feature tests over the HTTP layer for endpoints; unit tests for services (`GradingService`, `RecipientResolver`).
- **Must-cover security tests** (treat as release gates):
  - student cannot fetch a test's correct answers;
  - student cannot submit after `available_to` or twice;
  - server-computed score ignores client-sent scores;
  - a teacher cannot read/modify another teacher's class;
  - a student cannot read another batch's notices/schedule.
- Factories for every model; a seeder that builds a full realistic batch for local/staging.
- Run tests + Pint in CI on every push.

---

## 17. Migrations & seeding

- Migrations are **forward-only** in production; never edit a shipped migration — add a new one.
- Reference/lookup data (campuses, course catalogue) via idempotent seeders runnable in production; demo data (fake students) only in local/staging seeders.
- `migrate --force` on deploy after a backup.

---

## 18. Deployment (self-hosted VPS)

- **Topology:** one Ubuntu VPS — Nginx (TLS) → PHP-FPM (Laravel) → MySQL, plus Supervisor (queue) and cron (scheduler). 2 GB RAM is ample for a pilot.
- **Deploy steps:** pull → `composer install --no-dev --optimize-autoloader` → `.env` set → **backup DB** → `migrate --force` → `storage:link` → cache config/routes/views → restart PHP-FPM → restart queue worker. Enable **OPcache**.
- **TLS:** Let's Encrypt via Certbot, auto-renew.
- **Separation:** keep a **staging** environment matching production for testing migrations and releases.

---

## 19. Backups & disaster recovery

- **Daily** `mysqldump` + storage-folder snapshot, pushed **off-server** (another host/object storage). Retain ~30 days.
- **Test a restore** at least once — an untested backup is not a backup.
- Document the runbook: where backups live, how to restore, who owns the VPS/domain/DNS. For a sanctioned BIM tool, ownership should ultimately sit with the institute, not a personal account.

---

## 20. Performance & scaling

- Eager-load relationships to kill N+1 (`with(...)`); watch with Laravel Debugbar/Telescope in dev.
- Indexes per §5; paginate all lists.
- Cache config/routes/views in production; OPcache on.
- When load grows: move queue/cache/session to **Redis**, then consider **Octane**, then read replicas. Not needed for the pilot, but the layered design above makes these drop-in later.
