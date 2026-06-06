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

Slice: **0 — not started.** Next action: scaffold the Laravel project in `backend/` with Sanctum + Filament and a health-check route. _(Update this line at the end of every session.)_
