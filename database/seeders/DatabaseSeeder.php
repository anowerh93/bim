<?php

namespace Database\Seeders;

use App\Enums\BatchStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\CourseType;
use App\Enums\NoticeScope;
use App\Enums\Role;
use App\Enums\Shift;
use App\Enums\Status;
use App\Enums\UserStatus;
use App\Models\Batch;
use App\Models\BatchSubject;
use App\Models\Campus;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\McqTest;
use App\Models\Notice;
use App\Models\Subject;
use App\Models\Syllabus;
use App\Models\SyllabusItem;
use App\Models\User;
use App\Services\Enrollment\EnrollmentService;
use App\Services\Mcq\McqService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * A full, realistic BIM slice for local/staging. Idempotent — safe to re-run.
     * All accounts use password "password".
     */
    public function run(): void
    {
        // --- People (admin / teacher / student) ---------------------------------
        $admin = User::updateOrCreate(
            ['email' => 'admin@bim.test'],
            [
                'name' => 'BIM Authority',
                'role' => Role::Admin,
                'status' => UserStatus::Active,
                'password' => Hash::make('password'),
            ],
        );

        $campus = Campus::updateOrCreate(
            ['name' => 'Dhaka Campus'],
            ['address' => '4 Sobhanbag, Mirpur Road, Dhaka-1207', 'status' => Status::Active],
        );

        $teacher = User::updateOrCreate(
            ['email' => 'teacher@bim.test'],
            [
                'name' => 'Counsellor Karim',
                'phone' => '01700000001',
                'campus_id' => $campus->id,
                'role' => Role::Teacher,
                'status' => UserStatus::Active,
                'designation' => 'Management Counsellor',
                'password' => Hash::make('password'),
            ],
        );

        $student = User::updateOrCreate(
            ['student_id' => 'BIM-100001'],
            [
                'name' => 'Participant Rahim',
                'email' => 'student@bim.test',
                'phone' => '01800000001',
                'campus_id' => $campus->id,
                'role' => Role::Student,
                'status' => UserStatus::Active,
                'registration_no' => 'REG-2026-0001',
                'password' => Hash::make('password'),
            ],
        );

        // --- Catalogue (course + curriculum) ------------------------------------
        $course = Course::updateOrCreate(
            ['code' => 'PGDHRM'],
            [
                'title' => 'Post Graduate Diploma in Human Resource Management',
                'type' => CourseType::Pgd,
                'duration_months' => 12,
                'description' => 'Flagship HR programme at BIM.',
                'status' => Status::Active,
            ],
        );

        $subjectsData = [
            ['code' => '101', 'title' => 'Principles of Management', 'order' => 1],
            ['code' => '102', 'title' => 'Human Resource Management', 'order' => 2],
            ['code' => '103', 'title' => 'Organizational Behavior', 'order' => 3],
            ['code' => '104', 'title' => 'Business Communication', 'order' => 4],
        ];

        $subjects = collect($subjectsData)->map(fn (array $data) => Subject::updateOrCreate(
            ['course_id' => $course->id, 'code' => $data['code']],
            ['title' => $data['title'], 'credit' => 3.0, 'marks' => 100, 'part' => 'Part-I', 'order' => $data['order']],
        ));

        // --- Running batch (the cohort) -----------------------------------------
        $batch = Batch::updateOrCreate(
            ['course_id' => $course->id, 'campus_id' => $campus->id, 'session' => 'Jan 2026', 'shift' => Shift::Evening],
            [
                'name' => 'PGDHRM Dhaka Evening Jan-2026',
                'start_date' => '2026-01-15',
                'end_date' => '2027-01-14',
                'status' => BatchStatus::Running,
            ],
        );

        // Offer every subject in the batch; assign Karim to HRM (102).
        $subjects->each(function (Subject $subject) use ($batch, $teacher) {
            BatchSubject::updateOrCreate(
                ['batch_id' => $batch->id, 'subject_id' => $subject->id],
                ['teacher_id' => $subject->code === '102' ? $teacher->id : null],
            );
        });

        // Enroll the student through the domain service (idempotent guard).
        if (! Enrollment::where('batch_id', $batch->id)->where('user_id', $student->id)->exists()) {
            app(EnrollmentService::class)->enroll($batch, $student, rollNo: '01');
        }

        // A published institute-wide notice and a class-scoped draft. (We set
        // published_at directly here to avoid dispatching push during seeding.)
        Notice::updateOrCreate(
            ['title' => 'Welcome to the BIM Course App'],
            [
                'author_id' => $admin->id,
                'body' => 'The new BIM course app is now live for all participants.',
                'scope' => NoticeScope::Institute,
                'scope_id' => null,
                'published_at' => now(),
            ],
        );

        $hrmOffering = BatchSubject::where('batch_id', $batch->id)
            ->where('teacher_id', $teacher->id)
            ->first();

        if ($hrmOffering) {
            // Syllabus for the HRM offering with a few items.
            $syllabus = Syllabus::updateOrCreate(
                ['batch_subject_id' => $hrmOffering->id],
                ['overview' => 'Foundations of HRM: functions, recruitment, and development.'],
            );

            foreach ([
                ['Introduction to HRM', 1],
                ['Recruitment & Selection', 2],
                ['Training & Development', 3],
            ] as [$title, $order]) {
                SyllabusItem::updateOrCreate(
                    ['syllabus_id' => $syllabus->id, 'title' => $title],
                    ['order' => $order],
                );
            }

            // A couple of scheduled HRM class meetings.
            foreach ([['2026-02-05', 'Introduction to HRM'], ['2026-02-12', 'Recruitment & Selection']] as [$date, $topic]) {
                ClassSession::updateOrCreate(
                    ['batch_subject_id' => $hrmOffering->id, 'scheduled_date' => $date],
                    [
                        'topic' => $topic,
                        'start_time' => '18:00',
                        'end_time' => '19:30',
                        'room' => 'Room 301',
                        'status' => ClassSessionStatus::Scheduled,
                    ],
                );
            }

            // A published MCQ test for the HRM offering (open for a week).
            if (! McqTest::where('batch_subject_id', $hrmOffering->id)->exists()) {
                $mcq = app(McqService::class)->create([
                    'batch_subject_id' => $hrmOffering->id,
                    'title' => 'HRM Basics Quiz',
                    'instructions' => 'Choose the best answer for each question.',
                    'available_from' => now()->subDay(),
                    'available_to' => now()->addWeek(),
                    'questions' => [
                        [
                            'question_text' => 'HRM primarily deals with?',
                            'marks' => 1,
                            'options' => [
                                ['option_text' => 'People', 'is_correct' => true],
                                ['option_text' => 'Machines', 'is_correct' => false],
                                ['option_text' => 'Inventory', 'is_correct' => false],
                            ],
                        ],
                        [
                            'question_text' => 'Recruitment is part of?',
                            'marks' => 1,
                            'options' => [
                                ['option_text' => 'Staffing', 'is_correct' => true],
                                ['option_text' => 'Accounting', 'is_correct' => false],
                            ],
                        ],
                    ],
                ], $teacher);

                app(McqService::class)->publish($mcq);
            }

            Notice::updateOrCreate(
                ['title' => 'HRM class rescheduled'],
                [
                    'author_id' => $teacher->id,
                    'body' => 'This week\'s HRM class moves to Thursday 6pm.',
                    'scope' => NoticeScope::BatchSubject,
                    'scope_id' => $hrmOffering->id,
                    'published_at' => null,
                ],
            );
        }
    }
}
