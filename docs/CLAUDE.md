# BIM Course Management App — Context for Claude Code

> Read this file at the start of every session. It is the standing context for the project.
> The full spec and data model live in `docs/01-REQUIREMENTS-AND-DATA-MODEL.md`.
> The build playbook lives in `docs/02-BUILD-GUIDE.md`. Those two files are the source of truth — this file is the quick context + the rules you must follow.

## What this is

Self-hosted course management for the Bangladesh Institute of Management (BIM). A pilot for one batch first, then institute-wide if adopted.

- **`backend/`** — Laravel API + Filament admin panel (this is the Authority dashboard).
- **`mobile/`** — Flutter app for **teachers** and **students** only.
- **Push** — Firebase Cloud Messaging (FCM). The only third-party service; all data and logic stay on our own server.

## Stack & conventions

- **Backend:** Laravel (latest LTS), MySQL 8, **Sanctum** for API token auth, **Filament** for the admin panel.
- **API:** REST under `/api/v1`, JSON only. Resourceful controllers, **Form Request** validation on every write, **API Resources** for every response shape.
- **App:** Flutter. `dio` for HTTP, `flutter_secure_storage` for the token, Provider or Riverpod for state. Keep it simple.
- **Formatting:** Laravel Pint for PHP, default `dart format` for Flutter.
- **Changes:** small and reviewable. One feature slice at a time (see Build order).

## Roles

| Role | Surface | Notes |
|---|---|---|
| **Admin / Authority** | Web (Filament) only | Manages everything. **Never** uses the mobile app. |
| **Teacher (Counsellor)** | Mobile app | Sees only the `batch_subjects` assigned to them. |
| **Student (Participant)** | Mobile app | Sees only the batch(es) they're enrolled in. |

## Authentication & accounts — IMPORTANT, these decisions are final

- **No public signup. No self-registration. No automated account creation.** There is **no** registration endpoint in the API or the app.
- **The Authority creates every account manually** through the Filament admin panel — students one by one, each with their **BIM internal student ID**, **email**, and **phone**, and an initial password.
- **Students log in with their BIM internal `student_id`** + password.
- **Teachers log in with email (or phone)** + password.
- **Admins log in via Filament's own email login** on the web.
- The app has **one login endpoint**: `POST /api/v1/login` accepting `{ identifier, password }`. The backend resolves `identifier` against `users.student_id` (students) **or** `users.email` / `users.phone` (teachers). It returns a Sanctum token + the user's role. The app routes to the teacher or student experience based on role.
- On successful login the app sends the device's FCM token; store it on `users.fcm_token`.

### Resulting `users` table additions (vs docs/01)
- Add **`student_id`** — string, **unique**, nullable (set for students, null for teachers/admins).
- `email` and `phone` remain unique-where-present; required when the admin registers a student.
- No `register`/`signup` route anywhere.

## Data model

Defined in full in `docs/01-REQUIREMENTS-AND-DATA-MODEL.md`. Hierarchy:
**Campus → Course → Batch (shift) → Subject → Class**, plus Users/Roles, Enrollments, Notices, Syllabus, MCQ.

Naming note: the "Class" (one scheduled meeting) is the **`class_sessions`** table / **`ClassSession`** model, because `Class` is a reserved word in PHP. The teacher↔subject↔batch link is **`batch_subjects`**.

## Rules for you (Claude Code)

- Build **ONE vertical slice at a time** (backend + API + one app screen), then **stop** and let me run and test before moving on.
- For each model: create the **migration + model + factory together**, and **seed realistic BIM sample data** (e.g. PGDHRM, Dhaka, Evening, Jan 2026).
- Always tell me **exactly how to run and verify** what you just built.
- Enforce authorization with **Policies**: a teacher only touches their own `batch_subjects`; a student only their enrolled batch. Test this explicitly.
- **Security must-dos:** never return `mcq_options.is_correct` to a student before submission; grade MCQ on the server at submit time; reject test submissions outside the availability window; run notification fan-out in a **queued job**, never inline.
- Never create a signup/registration route — account creation is admin-only via Filament.
- Secrets (`.env`, `google-services.json`, the FCM service-account key) are **never** committed.

## Build order (slices)

0. Scaffold: Laravel + Sanctum + Filament, `/api/v1/ping`, `.gitignore`, first commit.
1. **Auth:** `users` (with `student_id`, `role`, `fcm_token`), `POST /api/v1/login` + `logout`, Flutter login screen routing by role. Seed one admin, one teacher, one student.
2. **Structure (Filament):** campuses, courses, subjects, batches, enrollments, batch_subjects (teacher assignment) + seed data.
3. **Notices + FCM push** (queued job, scope-based recipients).
4. **Schedule** (`class_sessions`).
5. **Syllabus + materials** (polymorphic `attachments`).
6. **MCQ** (tests, questions, options, attempts, answers, auto-scoring).

After Slice 6 = MVP. Stop and pilot with one real batch before Phase 2.

## Current status

Phase 2 — **Teacher authoring API — DONE; Phase 2 backend complete.** All teacher endpoints under `/api/v1/teacher` (EnsureTeacher middleware = teachers/admins; per-offering ownership via `OwnsOffering` trait + the existing service guards), reusing the domain services so rules are written once:
- `GET /teacher/offerings` — the teacher's classes.
- Notices: `GET/POST /teacher/notices` (post a class notice → publishes + queues push to that class).
- Schedule: `GET/POST /teacher/offerings/{bs}/sessions`, `PUT/DELETE /teacher/sessions/{id}` (ScheduleService).
- Materials: `POST /teacher/offerings/{bs}/materials`, `DELETE /teacher/materials/{id}` (MaterialService, private disk).
- MCQ: `GET/POST /teacher/mcq-tests`, `PUT /teacher/mcq-tests/{id}`, `POST .../publish`, `POST .../release-answers`, `GET .../results` (McqService; "exactly one correct option" enforced; results roster).
New resources `McqTestTeacherResource`, `McqResultResource`. **113 Pest tests green.** Every teacher action is ownership-guarded (cross-teacher 403 tested across notices/schedule/materials/mcq). **Backend MVP + Phase 2 (student read API, device tokens, real FCM, teacher authoring) all complete — only the Flutter app remains (separate session/codebase).**

Phase 2 — **Real FCM HTTP v1 sender — done.** `GoogleAccessToken` (service-account JWT-bearer → OAuth2 access token, openssl-signed, cached; no extra Composer dep) and `FcmHttpSender` (one v1 message per token, clears UNREGISTERED/NOT_FOUND/INVALID_ARGUMENT tokens, logs other failures to the `push` channel). Bound in AppServiceProvider: real sender when `services.fcm` (FCM_PROJECT_ID + readable FCM_CREDENTIALS path) is set, else `LogFcmSender`. `.env.example` + config/services entries added; key path stays out of git. Tests use a throwaway RSA key + `Http::fake` (token mint, per-token send, dead-token cleanup, empty-noop). The whole notice→queue→FCM loop is now real once credentials are provided.

Phase 2 — **Device-token registration — done.** `POST /api/v1/device-token` (register/refresh) and `DELETE /api/v1/device-token` (clear) via `DeviceTokenController` + `StoreDeviceTokenRequest`, storing on `users.fcm_token`. Tests for auth/store/clear/validation.

Phase 2 — **Student read API, step 4 (MCQ list + /me) — DONE; student read track complete.** `GradingService::listForStudent` (published tests in the student's classes, eager-loading their own attempt; reuses ClassAccessService) + `McqTest::availabilityStatus()` (upcoming/open/closed). `McqTestSummaryResource` (status, attempted, score, answers_released — no questions/key). `GET /api/v1/mcq-tests` (students only). `GET /api/v1/me` (UserResource via AuthController). 88 Pest tests green. **Student read API surface now covers: notices, schedule, offerings+syllabus+materials, mcq list/show/submit/result/review, /me.** Next Phase 2 tracks: device-token registration + real FCM HTTP v1 sender; teacher authoring API; then Flutter app.

Phase 2 — **Student read API, step 3 (Syllabus + materials) — done.** `ClassAccessService` (offerings in a student's active batches + `isStudentEnrolledIn`). `BatchSubjectPolicy` (student enrolled / teacher own). Resources: `OfferingResource`, `SyllabusResource`, `AttachmentResource` (download_url → existing private streaming route). Endpoints: `GET /api/v1/offerings` (students only — their classes), `GET /api/v1/offerings/{batchSubject}/syllabus` (overview+items, null when none), `GET /api/v1/offerings/{batchSubject}/materials` (policy-gated). 84 Pest tests green incl. cross-class isolation. Next student-read steps: MCQ test list, `GET /me`.

Phase 2 — **Student read API, step 2 (Schedule feed) — done.** `ScheduleService::feedFor` (class sessions for a student's active-enrollment batches, ordered by date/time) + `isVisibleTo`. `ClassSessionResource`, `ClassSessionPolicy` (student=in-batch, teacher=own offering). `GET /api/v1/schedule` (students only, upcoming by default, `?all=1` for past) and `GET /api/v1/schedule/{classSession}` (policy-gated). 77 Pest tests green incl. cross-batch isolation. Next student-read steps: syllabus, materials list, MCQ test list, `GET /me`.

Phase 2 — **Student read API, step 1 (Notices feed) — done.** `NoticeService::feedQueryFor` (inverse of RecipientResolver — published notices targeting a student's active enrollments: institute + their batch/batch_subject/course/campus, newest first) and `isVisibleTo`. `NoticeResource`, `NoticePolicy` (student=visible-to, teacher=own; admin via Gate::before). Student endpoints (auth:sanctum): `GET /api/v1/notices` (paginated, students only) and `GET /api/v1/notices/{notice}` (policy-gated). 73 Pest tests green incl. cross-batch isolation gate (a student never sees another batch's notices, nor drafts). Next student-read steps: schedule, syllabus, materials list, MCQ test list, `GET /me`.

Slice: **6 — done. MVP COMPLETE.** MCQ subsystem (security-critical). Tables: `mcq_tests` (window, is_published, answers_released_at, `(batch_subject_id, available_from, available_to)` index), `mcq_questions`, `mcq_options`, `mcq_attempts` (unique `(mcq_test_id,user_id)`, soft deletes), `mcq_answers`; cascade chain options→questions→tests and answers→attempts. `McqService` (build/update with "exactly one correct option per question" validation, computes total_marks, publish, releaseAnswers). `GradingService` (security core): `studentPayload` strips `is_correct`; `submit` grades on the SERVER inside a transaction, enforces enrollment/published/window and single-attempt (unique constraint + race catch); `reviewPayload` gated to released+closed. Student API (auth:sanctum): GET `/mcq-tests/{t}` (no key, window-gated), POST `/submit` (ignores client score), GET `/result`, GET `/review`. Admin Filament "MCQ Tests" builder (nested question/option repeaters via McqService) + Publish/Release-answers actions + read-only Results relation manager. Seeds a published HRM quiz. **67 Pest tests green**, covering all backend.md §16 release gates (no pre-submission key, server-side scoring ignores client score, window + single-attempt, non-enrolled blocked, answers released only by teacher after close). **All 6 MVP slices done — ready to pilot.** Phase 2 next: teacher mobile API surface (notice/schedule/material/mcq authoring), real FCM HTTP v1 sender, Flutter app. _(Update this line at the end of every session.)_

Slice: **5 — done.** Syllabus + materials (private files). `syllabi` (one per `batch_subject` — the per-offering option from docs/01), `syllabus_items`, polymorphic `attachments` (path/original_name/mime/size/uploaded_by). `HasOwningOffering` contract on BatchSubject/SyllabusItem/ClassSession so one ownership check covers all attachables. `MaterialService`: validates (mime allowlist + 20MB), stores to the **private** `local` disk (storage/app/private) under randomized names, enforces offering ownership on attach/delete, and `canView` (admin / owning teacher / active-enrolled student). Private download route `GET /api/v1/attachments/{attachment}/download` (auth:sanctum, per-attachment authorized) streaming via `AttachmentController`. Admin: Syllabus resource (overview + items repeater) and a Materials relation manager on Teacher Assignments that uploads through MaterialService (`storeFiles(false)`). Seeds 1 HRM syllabus + 3 items. 47 Pest tests green (storage/randomized-name, ownership both ways, mime/size rejection, canView matrix, download auth 401/403/200). Next action: **Slice 6 — MCQ (tests/questions/options/attempts/answers, server-side grading, window + single-attempt)** — the security-critical finale of the MVP. _(Update this line at the end of every session.)_

Slice: **4 — done.** Class schedule. `class_sessions` table (`batch_subject_id` cascade, topic, scheduled_date, start/end time, room, `status`, `(batch_subject_id, scheduled_date)` index). `ClassSessionStatus` enum; `ClassSession` model + factory; `BatchSubject::classSessions()`. `ScheduleService` (create/update with an offering-ownership guard: admin always, teacher only their own `batch_subject` — reused by the API later). Admin Filament "Schedule" resource ("Academics" group) with a human-readable offering select; create/edit routed through the service. Seeds 2 HRM class meetings. 38 Pest tests green (ownership guard both directions, admin override, cascade delete). Next action: **Slice 5 — Syllabus + materials (polymorphic `attachments`)**. _(Update this line at the end of every session.)_

Slice: **3 — done.** Notices + push fan-out. `notices` table (author, title, body, `scope`, `scope_id`, `published_at`, soft deletes, `(scope,scope_id)` index). `NoticeScope` enum. `RecipientResolver` (security-critical: maps scope→exact active-student set; excludes teachers/admins/inactive/dropped) and `NoticeService::publish` (sets `published_at`, dispatches push — never inline). `SendNoticePush` queued job (ShouldQueue, tries=3, 500-token batches) calls a swappable `FcmSender` interface; Phase-1 `LogFcmSender` logs to a dedicated `push` channel (real FCM HTTP v1 client + service-account key arrive in Phase 2). Admin Filament Notice resource ("Communication" group) with reactive scope→target select, author auto-set, and a Publish action. Seeds 1 published institute notice + 1 class-scoped draft. 32 Pest tests green (resolver isolation, queued-not-inline, job→sender). Next action: **Slice 4 — Schedule (`class_sessions`)**. _(Update this line at the end of every session.)_

Slice: **2 — done.** Catalogue/structure built: tables `campuses`, `courses`, `subjects`, `batches`, `enrollments`, `batch_subjects` + `users.campus_id` FK. Enums `Status`/`CourseType`/`Shift`/`BatchStatus`/`EnrollmentStatus` (implement Filament `HasLabel`). Models + factories for all. `EnrollmentService` (duplicate guard + soft-delete restore) — wired into the Filament Enrollment create page. Six Filament **admin** resources under a "Structure" nav group (student-scoped Enrollment select, teacher-scoped assignment select). Authorization: `Gate::before` grants admins everything (deny-by-default for others; per-model teacher/student policies come with later slices). Seeder builds a full PGDHRM Dhaka Evening Jan-2026 batch (idempotent). 23 Pest tests green. Next action: **Slice 3 — Notices + FCM push** (queued job, scope-based recipients via `RecipientResolver`). _(Update this line at the end of every session.)_

Slice: **1 (backend) — done.** `users` extended (`student_id`, `phone`, `role`, `status`, `designation`, `registration_no`, `fcm_token`, soft deletes; email now nullable/unique-where-present). `Role` + `UserStatus` PHP enums. `POST /api/v1/login` (resolves student_id/email/phone, generic errors, per-IP+identifier throttle, optional fcm_token capture, role-scoped Sanctum token) and `POST /api/v1/logout` (revokes current token). Auth logic in `App\Services\Auth\AuthService`; `LoginRequest` + `UserResource`. Filament `/admin` gated to active admins via `canAccessPanel`. Seeds admin/teacher/student (all password `password`; student logs in as `BIM-100001`). 13 Pest tests green. **Still TODO for full Slice 1:** the Flutter login screen (separate `mobile/` app, not in this repo). Next action: **Slice 2 — Structure (Filament)** (campuses, courses, subjects, batches, enrollments, batch_subjects + `campus_id` FK on users). _(Update this line at the end of every session.)_
