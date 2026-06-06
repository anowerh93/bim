<?php

namespace App\Services\Mcq;

use App\Enums\EnrollmentStatus;
use App\Models\McqAttempt;
use App\Models\McqTest;
use App\Models\User;
use App\Services\Academics\ClassAccessService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The security-critical core of the MCQ subsystem.
 *
 *  - The student-facing payload NEVER contains mcq_options.is_correct.
 *  - Scores are computed on the SERVER from the stored answer key; any score in
 *    the request is ignored.
 *  - The availability window and the single-attempt rule are enforced here,
 *    inside one DB transaction (and backed by a unique constraint).
 */
class GradingService
{
    /**
     * The test as a student may see it while taking it — questions and options
     * with NO indication of which option is correct.
     *
     * @return array<string, mixed>
     */
    public function studentPayload(McqTest $test): array
    {
        $test->loadMissing('questions.options');

        return [
            'id' => $test->id,
            'title' => $test->title,
            'instructions' => $test->instructions,
            'duration_minutes' => $test->duration_minutes,
            'total_marks' => $test->total_marks,
            'available_from' => $test->available_from?->toIso8601String(),
            'available_to' => $test->available_to?->toIso8601String(),
            'questions' => $test->questions->map(fn ($question) => [
                'id' => $question->id,
                'question_text' => $question->question_text,
                'marks' => $question->marks,
                'order' => $question->order,
                'options' => $question->options->map(fn ($option) => [
                    'id' => $option->id,
                    'option_text' => $option->option_text,
                    'order' => $option->order,
                    // NOTE: is_correct is deliberately omitted.
                ])->values(),
            ])->values(),
        ];
    }

    /**
     * Published tests for the student's enrolled classes, newest window first,
     * each eager-loaded with the student's own attempt (if any). No answer key.
     *
     * @return Builder<McqTest>
     */
    public function listForStudent(User $student): Builder
    {
        $offeringIds = app(ClassAccessService::class)->offeringsFor($student)->pluck('id');

        return McqTest::query()
            ->whereIn('batch_subject_id', $offeringIds)
            ->where('is_published', true)
            ->with(['attempts' => fn ($q) => $q->where('user_id', $student->id)])
            ->orderByDesc('available_from');
    }

    /**
     * Grade and persist a student's submission.
     *
     * @param  array<int|string, int|string>  $selections  map of question id => chosen option id
     *
     * @throws AuthorizationException if the student may not attempt the test
     * @throws ValidationException if the test is closed/unpublished or already attempted
     */
    public function submit(McqTest $test, User $student, array $selections): McqAttempt
    {
        $this->assertStudentMayAttempt($test, $student);

        try {
            return DB::transaction(function () use ($test, $student, $selections) {
                // Single-attempt: explicit check inside the transaction; the unique
                // constraint is the ultimate guard against a race.
                if ($test->attempts()->where('user_id', $student->id)->exists()) {
                    throw ValidationException::withMessages([
                        'attempt' => ['You have already attempted this test.'],
                    ]);
                }

                $test->loadMissing('questions.options');

                $attempt = $test->attempts()->create([
                    'user_id' => $student->id,
                    'started_at' => now(),
                    'submitted_at' => now(),
                    'score' => 0,
                ]);

                $score = 0;

                foreach ($test->questions as $question) {
                    $chosenId = $selections[$question->id] ?? null;

                    if ($chosenId === null) {
                        continue;
                    }

                    // Only accept an option that actually belongs to this question.
                    $option = $question->options->firstWhere('id', (int) $chosenId);

                    if ($option === null) {
                        continue;
                    }

                    if ($option->is_correct) {
                        $score += $question->marks;
                    }

                    $attempt->answers()->create([
                        'mcq_question_id' => $question->id,
                        'mcq_option_id' => $option->id,
                        'is_correct' => $option->is_correct,
                    ]);
                }

                $attempt->update(['score' => $score]);

                return $attempt;
            });
        } catch (QueryException $e) {
            // Unique-constraint violation from a concurrent submission.
            throw ValidationException::withMessages([
                'attempt' => ['You have already attempted this test.'],
            ]);
        }
    }

    /**
     * Enforce who/when: an active-enrolled student, a published test, open now.
     *
     * @throws AuthorizationException|ValidationException
     */
    public function assertStudentMayAttempt(McqTest $test, User $student): void
    {
        if (! $student->isStudent()) {
            throw new AuthorizationException('Only students can attempt tests.');
        }

        $enrolled = $test->batchSubject->batch
            ->enrollments()
            ->where('user_id', $student->id)
            ->where('status', EnrollmentStatus::Active->value)
            ->exists();

        if (! $enrolled) {
            throw new AuthorizationException('You are not enrolled in this class.');
        }

        if (! $test->is_published) {
            throw ValidationException::withMessages(['test' => ['This test is not available.']]);
        }

        if (! $test->isAvailableNow()) {
            throw ValidationException::withMessages(['test' => ['This test is not open for submission.']]);
        }
    }

    /**
     * Post-test review WITH the answer key — only after the window has closed and
     * a teacher has released answers. Returns the student's own attempt details.
     *
     * @return array<string, mixed>
     */
    public function reviewPayload(McqTest $test, McqAttempt $attempt): array
    {
        $test->loadMissing('questions.options');
        $chosen = $attempt->answers()->pluck('mcq_option_id', 'mcq_question_id');

        return [
            'score' => $attempt->score,
            'total_marks' => $test->total_marks,
            'questions' => $test->questions->map(fn ($question) => [
                'id' => $question->id,
                'question_text' => $question->question_text,
                'your_option_id' => $chosen[$question->id] ?? null,
                'correct_option_id' => $question->options->firstWhere('is_correct', true)?->id,
                'options' => $question->options->map(fn ($option) => [
                    'id' => $option->id,
                    'option_text' => $option->option_text,
                    'is_correct' => $option->is_correct,
                ])->values(),
            ])->values(),
        ];
    }
}
