# BIM Course Management App — Requirements & Data Model

> **Project:** Android app + self-hosted Laravel backend for managing courses at the Bangladesh Institute of Management (BIM).
> **Owner / Product expert:** You (Trainer / Management Counsellor at BIM).
> **Stack decided:** Laravel + MySQL (backend & web admin), Flutter (Android app, iOS later), Firebase Cloud Messaging (push only).
> **How it's built:** With Claude Code, one feature slice at a time, live on screen-share in class.
> **Status:** Planning. This document is the single source of truth — update it as decisions change.

---

## 1. Problem Statement

Running a BIM batch today relies on scattered channels — verbal announcements, paper handouts, phone calls, and informal chat groups. Participants miss notices, don't always have the latest syllabus, and there is no simple way to run quick MCQ assessments or push a class-specific notification to exactly the right students. This app centralizes course operations for a batch into one place, with the right information visible to the right role.

## 2. Goals

1. A participant can see their schedule, syllabus, notices, and materials for their batch in one app, on their phone.
2. A teacher (counsellor) can post notices, upload syllabus/materials, and run MCQ tests for the subjects they teach — without involving an admin.
3. An authority/admin can manage the whole structure (campuses, courses, batches, subjects, enrollment, teacher assignment) from a web panel, not a phone.
4. The right people get a push notification the moment something relevant is posted.
5. BIM fully owns the data and the server (self-hosted), so nothing critical depends on a third party except push delivery.

## 3. Non-Goals (explicitly out of scope for v1)

- **Online fee/payment processing.** BIM uses installment-based fees; tracking can come in a later phase, and actual payment gateways are a separate, heavier project.
- **Full LMS features** (video hosting, live classes, discussion forums). Keep it to notices, syllabus, materials, and MCQ.
- **iOS launch.** Flutter keeps the door open; build and ship Android first.
- **Multi-institute / white-label.** Build for BIM only; don't over-generalize.
- **Replacing the official BIM admission/registration site.** This is an *in-course management* tool, not an admissions portal.

These are not "never" — they are "not in the first version." Note them so you don't accidentally design them away.

## 4. Roles

| Role | Where they work | What they do |
|---|---|---|
| **Authority / Admin** | **Web admin panel** (Laravel/Filament) | Create campuses, courses, subjects, batches; enroll students; assign teachers to subjects; publish institute-wide notices; view everything. |
| **Teacher / Counsellor** | **Android app** | Manage the subjects they teach in a batch: post class notices, upload syllabus & materials, schedule classes, create & grade MCQ tests. |
| **Student / Participant** | **Android app** | View schedule, syllabus, notices, and materials for their batch; attempt MCQ tests; see results; receive push notifications. |

> **Key simplification:** Authority lives on the web, not in the app. Filament gives you that admin panel almost for free, and it removes the hardest permission logic from mobile. The Android app only ever has two roles to worry about: teacher and student.

## 5. Scope by Phase

**MVP (Phase 1):**
1. Authentication + role-based access (admin/teacher/student)
2. Admin can set up the structure (campus → course → subject → batch) and enroll students + assign teachers
3. Notices (institute-wide and class-specific) with push notification
4. Syllabus per subject
5. Class schedule
6. Basic MCQ test with auto-grading and result view

**Phase 2:** attendance, assignment uploads, MCQ question bank + timed tests + analytics, downloadable result/grade sheets.

**Phase 3:** multi-campus operations at scale, installment/fee tracking, reporting dashboards, iOS build.

---

## 6. User Stories

Format: *As a [role], I want [capability] so that [benefit].* Ordered by priority within each role.

### Admin
- As an admin, I want to create a batch (course + campus + shift + session) so that a real cohort exists in the system.
- As an admin, I want to enroll a list of students into a batch so that they get app access scoped to their cohort.
- As an admin, I want to assign a teacher to a subject within a batch so that the teacher can manage that subject in the app.
- As an admin, I want to publish an institute-wide notice so that every active user is informed at once.

### Teacher
- As a teacher, I want to log in and see only the batches/subjects I'm assigned to so that my workspace is uncluttered.
- As a teacher, I want to post a notice to a specific class so that only those students are notified.
- As a teacher, I want to upload a syllabus and class materials (PDF/image) for my subject so that students always have the latest version.
- As a teacher, I want to schedule a class (date, time, room, topic) so that students see it on their timetable.
- As a teacher, I want to create an MCQ test with questions, options, and a correct answer so that I can quickly assess students.
- As a teacher, I want to see each student's score automatically so that I don't have to grade manually.

### Student
- As a student, I want to log in and see only my batch's content so that nothing irrelevant is shown.
- As a student, I want a single feed of notices for my batch and the institute so that I never miss an announcement.
- As a student, I want a push notification when a notice or test is posted so that I'm informed in real time.
- As a student, I want to view and download the syllabus and materials so that I can study offline.
- As a student, I want to attempt an MCQ test within its time window and see my result so that I know where I stand.

### Edge cases to handle (don't skip these)
- A student tries to open the app but isn't enrolled in any active batch → friendly empty state.
- A teacher opens a subject with no schedule/materials yet → empty state with a clear "add" action.
- A student opens an MCQ test after the window closed → blocked with a clear message.
- A student loses connection mid-test → decide the rule (e.g. answers saved server-side per question, or test voided). Document the choice.
- Login fails / token expired → clear error and re-login flow.

---

## 7. Requirements (MoSCoW + acceptance criteria)

### P0 — Must have (MVP ships with these)

**Authentication & roles**
- [ ] Users log in with email/phone + password and receive an API token (Laravel Sanctum).
- [ ] App reads the role and shows the teacher or student experience accordingly.
- [ ] A student only ever sees data for batches they're enrolled in; a teacher only sees subjects assigned to them.
- Given a logged-in student / When they open the app / Then they see only their enrolled batch's notices, schedule, syllabus, and tests.

**Structure management (admin, web)**
- [ ] Admin can create/edit campuses, courses, subjects, batches, enrollments, and teacher assignments via the web panel.

**Notices & push**
- [ ] Author (admin or teacher) creates a notice scoped to institute / batch / class.
- [ ] On publish, enrolled recipients with a saved device token get an FCM push.
- Given a teacher posts a class notice / When it's published / Then only students in that class receive the notification and see it in their feed.

**Syllabus**
- [ ] Teacher uploads syllabus text and/or a file to a subject; students can view and download it.

**Schedule**
- [ ] Teacher schedules a class (date, time, room, topic); students see an upcoming-classes list for their batch.

**MCQ (basic)**
- [ ] Teacher creates a test with questions, each having options and one correct option, plus an availability window.
- [ ] Student attempts the test within the window; the system auto-scores and stores the result.
- [ ] Teacher sees the list of students and scores.
- Given a published test within its window / When a student submits answers / Then their score is computed automatically and shown to both student and teacher.

### P1 — Nice to have (fast follow)
- Mark a notice as read / unread badge counts.
- Attendance per class session.
- Assignment upload + submission.
- Question bank + timed MCQ + per-question analytics.

### P2 — Future (design so we don't block these)
- Installment/fee tracking.
- Reporting dashboards for authority.
- iOS build.
- Multi-campus reporting rollups.

> Keep the P0 list ruthlessly small. If everything is a must-have, nothing is.

---

## 8. Success Signals (for the pilot)

Because this is a pilot with one batch, keep metrics simple and human:
- **Adoption:** % of the pilot batch that logs in within the first week.
- **Teacher use:** at least one notice + one material + one MCQ test posted by you within the pilot.
- **Reliability:** push notifications arrive; tests score correctly; no data loss.
- **Qualitative:** do students stop asking "where's the syllabus / when's class"? That's the real win.

---

## 9. Data Model

This is the structure you'll hand to Claude Code. It honors your hierarchy:
**Campus → Course → Batch (shift) → Subject → Class**, plus Users/Roles, Notices, Syllabus, and MCQ.

### 9.1 How the hierarchy maps to tables

- A **Course** (e.g. PGDHRM, ACBA) is a *program* in the catalogue and has a fixed set of **Subjects** (its curriculum).
- A **Batch** is one *running instance* of a course at a campus, with a shift and session (e.g. "PGDHRM — Dhaka — Evening — Jan 2026").
- A **Subject offering** (`batch_subjects`) ties a subject to a batch and assigns the **teacher** who teaches it there.
- A **Class** (one scheduled meeting) belongs to a subject offering. *(In the database this table is `class_sessions` / model `ClassSession`, because `Class` is a reserved word in PHP — but conceptually it's your "Class".)*
- A **Student** connects to a batch through **enrollments**.

### 9.2 Entity relationship diagram

```mermaid
erDiagram
    CAMPUS ||--o{ BATCH : hosts
    COURSE ||--o{ BATCH : "instantiated as"
    COURSE ||--o{ SUBJECT : "has curriculum"
    BATCH ||--o{ ENROLLMENT : has
    USER ||--o{ ENROLLMENT : "is student in"
    BATCH ||--o{ BATCH_SUBJECT : offers
    SUBJECT ||--o{ BATCH_SUBJECT : "offered as"
    USER ||--o{ BATCH_SUBJECT : "teaches (teacher)"
    BATCH_SUBJECT ||--o{ CLASS_SESSION : "scheduled as"
    SUBJECT ||--o| SYLLABUS : has
    SYLLABUS ||--o{ SYLLABUS_ITEM : contains
    BATCH_SUBJECT ||--o{ MCQ_TEST : has
    MCQ_TEST ||--o{ MCQ_QUESTION : contains
    MCQ_QUESTION ||--o{ MCQ_OPTION : has
    MCQ_TEST ||--o{ MCQ_ATTEMPT : "attempted in"
    USER ||--o{ MCQ_ATTEMPT : "attempts (student)"
    MCQ_ATTEMPT ||--o{ MCQ_ANSWER : records
    USER ||--o{ NOTICE : authors
```

### 9.3 Tables

Types are MySQL/Laravel conventions. `id` = `bigint unsigned` auto-increment PK. All tables get `created_at`, `updated_at` unless noted.

**users**
| column | type | notes |
|---|---|---|
| id | bigint | PK |
| name | string | |
| email | string | unique, nullable if using phone login |
| phone | string | unique, nullable |
| password | string | hashed |
| role | enum('admin','teacher','student') | drives access |
| campus_id | bigint FK → campuses | nullable; useful for filtering |
| designation | string | nullable (teachers) |
| registration_no | string | nullable (students) |
| status | enum('active','inactive') | default active |
| fcm_token | string/text | nullable; device token for push |

> For richer permissions later, swap the `role` column for **spatie/laravel-permission**. For MVP, the enum is fine.

**campuses** — `id`, `name` (Dhaka/Chattogram/Khulna), `address` (nullable), `status`.

**courses**
| column | type | notes |
|---|---|---|
| id | bigint | PK |
| code | string | e.g. PGDHRM |
| title | string | |
| type | enum('pgd','diploma','short','acba') | |
| duration_months | int | e.g. 12, 6 |
| description | text | nullable |
| status | enum('active','inactive') | |

**subjects** (the course curriculum)
| column | type | notes |
|---|---|---|
| id | bigint | PK |
| course_id | bigint FK | |
| code | string | e.g. 101 |
| title | string | |
| credit | decimal(3,1) | nullable |
| marks | int | nullable |
| part | string | nullable; "Part-I" / "Semester 1" etc. |
| order | int | display order |

**batches** (a running instance — this is where Campus + Course + shift meet)
| column | type | notes |
|---|---|---|
| id | bigint | PK |
| course_id | bigint FK | |
| campus_id | bigint FK | |
| name | string | e.g. "PGDHRM Dhaka Evening Jan-2026" |
| session | string | e.g. "Jan 2026" |
| shift | enum('day','evening') | |
| start_date | date | nullable |
| end_date | date | nullable |
| status | enum('upcoming','running','completed') | |

**enrollments** (students ↔ batches)
| column | type | notes |
|---|---|---|
| id | bigint | PK |
| batch_id | bigint FK | |
| user_id | bigint FK → users (student) | |
| roll_no | string | nullable |
| status | enum('active','dropped','completed') | |
| | | unique(batch_id, user_id) |

**batch_subjects** (subject offering + teacher assignment — conceptually "the class a teacher runs")
| column | type | notes |
|---|---|---|
| id | bigint | PK |
| batch_id | bigint FK | |
| subject_id | bigint FK | |
| teacher_id | bigint FK → users (teacher) | nullable until assigned |
| | | unique(batch_id, subject_id) |

**class_sessions** (your "Class" = one scheduled meeting; model `ClassSession`)
| column | type | notes |
|---|---|---|
| id | bigint | PK |
| batch_subject_id | bigint FK | |
| topic | string | nullable |
| scheduled_date | date | |
| start_time | time | |
| end_time | time | nullable |
| room | string | nullable |
| status | enum('scheduled','held','cancelled') | default scheduled |

**notices** (institute-wide and class-specific; push trigger)
| column | type | notes |
|---|---|---|
| id | bigint | PK |
| author_id | bigint FK → users | |
| title | string | |
| body | text | |
| scope | enum('institute','campus','course','batch','batch_subject') | who it targets |
| scope_id | bigint | nullable; the id of the campus/course/batch/batch_subject (null when scope = institute) |
| published_at | datetime | nullable until published |

> Resolve recipients from `scope` + `scope_id` → enrolled students → their `fcm_token`s → send FCM. Keep the send in a **queued job**.

**syllabi** — `id`, `subject_id` FK (or `batch_subject_id` if you want it per-offering), `overview` (text). One per subject.

**syllabus_items** — `id`, `syllabus_id` FK, `title`, `description` (text, nullable), `order` (int).

**attachments** (polymorphic — reuse for notices, syllabus items, class materials)
| column | type | notes |
|---|---|---|
| id | bigint | PK |
| attachable_type | string | morph type (Notice, SyllabusItem, ClassSession…) |
| attachable_id | bigint | morph id |
| path | string | storage path |
| original_name | string | |
| mime | string | |
| size | int | bytes |
| uploaded_by | bigint FK → users | |

**mcq_tests**
| column | type | notes |
|---|---|---|
| id | bigint | PK |
| batch_subject_id | bigint FK | the class this test belongs to |
| created_by | bigint FK → users (teacher) | |
| title | string | |
| instructions | text | nullable |
| total_marks | int | computed or set |
| duration_minutes | int | nullable (0 = untimed in MVP) |
| available_from | datetime | |
| available_to | datetime | |
| is_published | boolean | default false |

**mcq_questions** — `id`, `mcq_test_id` FK, `question_text` (text), `marks` (int, default 1), `order` (int).

**mcq_options** — `id`, `mcq_question_id` FK, `option_text` (string), `is_correct` (boolean), `order` (int).

**mcq_attempts** — `id`, `mcq_test_id` FK, `user_id` FK (student), `started_at`, `submitted_at` (nullable), `score` (int, nullable until submitted). unique(mcq_test_id, user_id).

**mcq_answers** — `id`, `mcq_attempt_id` FK, `mcq_question_id` FK, `mcq_option_id` FK (chosen), `is_correct` (boolean).

### 9.4 Notes for the developer (you + Claude Code)
- Use **foreign key constraints** with `onDelete('cascade')` where children should die with parents (e.g. options with questions), and `restrict`/`set null` where they shouldn't (e.g. don't cascade-delete a batch's enrollments by accident).
- Add **indexes** on every FK and on `notices.scope + scope_id`, `enrollments(batch_id,user_id)`, `mcq_attempts(mcq_test_id,user_id)`.
- Store files via Laravel's storage disk (local on your VPS); only the path lives in `attachments`.
- Keep correct-answer data (`mcq_options.is_correct`) **out of the student-facing API response** until after submission — a common security slip.

---

## 10. Open Questions (decide before/while building)

- **Login identity:** email, phone, or a BIM-issued registration number? (Affects the `users` unique key and the login screen.)
- **Account creation:** does admin bulk-create student accounts on enrollment, or do students self-register and get approved? (Self-registration needs an approval step.)
- **Mid-test disconnect rule:** save per-question server-side, or void the attempt? (Affects MCQ API design.)
- **Notice → push fan-out:** how big can a batch get? If hundreds, the FCM send must be queued and batched.
- **Data ownership formalities:** since BIM authorized this verbally, get the scope of permission in writing before you put real student data on the server (what data, who owns it, who can access it).
- **Backups:** where do daily DB + file backups go, and who restores them if the VPS dies?
