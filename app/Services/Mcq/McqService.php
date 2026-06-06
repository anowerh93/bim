<?php

namespace App\Services\Mcq;

use App\Models\McqQuestion;
use App\Models\McqTest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Authoring side of the MCQ subsystem: create/update a test with its questions
 * and options (validating exactly one correct option per question), publish it,
 * and release the answer key. Authorization is the caller's responsibility.
 */
class McqService
{
    /**
     * @param  array<string, mixed>  $data  includes batch_subject_id, title, …, and questions[]
     */
    public function create(array $data, User $author): McqTest
    {
        $questions = $data['questions'] ?? [];
        $this->validateQuestions($questions);

        return DB::transaction(function () use ($data, $author, $questions) {
            $test = McqTest::create([
                'batch_subject_id' => $data['batch_subject_id'],
                'created_by' => $author->id,
                'title' => $data['title'],
                'instructions' => $data['instructions'] ?? null,
                'duration_minutes' => $data['duration_minutes'] ?? null,
                'available_from' => $data['available_from'],
                'available_to' => $data['available_to'],
                'is_published' => $data['is_published'] ?? false,
                'total_marks' => $this->totalMarks($questions),
            ]);

            $this->writeQuestions($test, $questions);

            return $test;
        });
    }

    /**
     * Replace a test's questions/options wholesale (simplest correct edit).
     *
     * @param  array<string, mixed>  $data
     */
    public function update(McqTest $test, array $data): McqTest
    {
        $questions = $data['questions'] ?? [];
        $this->validateQuestions($questions);

        return DB::transaction(function () use ($test, $data, $questions) {
            $test->update([
                'title' => $data['title'] ?? $test->title,
                'instructions' => $data['instructions'] ?? null,
                'duration_minutes' => $data['duration_minutes'] ?? null,
                'available_from' => $data['available_from'] ?? $test->available_from,
                'available_to' => $data['available_to'] ?? $test->available_to,
                'total_marks' => $this->totalMarks($questions),
            ]);

            $test->questions()->delete(); // cascades to options
            $this->writeQuestions($test, $questions);

            return $test;
        });
    }

    public function publish(McqTest $test): McqTest
    {
        $test->update(['is_published' => true]);

        return $test;
    }

    public function releaseAnswers(McqTest $test): McqTest
    {
        $test->update(['answers_released_at' => now()]);

        return $test;
    }

    /**
     * Exactly one correct option per question; at least two options; at least
     * one question. The single authoring rule reused by Filament and the API.
     *
     * @param  array<int, array<string, mixed>>  $questions
     *
     * @throws ValidationException
     */
    public function validateQuestions(array $questions): void
    {
        if ($questions === []) {
            throw ValidationException::withMessages(['questions' => ['Add at least one question.']]);
        }

        foreach (array_values($questions) as $index => $question) {
            $options = $question['options'] ?? [];
            $position = $index + 1;

            if (count($options) < 2) {
                throw ValidationException::withMessages([
                    'questions' => ["Question {$position} needs at least two options."],
                ]);
            }

            $correct = collect($options)->filter(fn ($o) => ! empty($o['is_correct']))->count();

            if ($correct !== 1) {
                throw ValidationException::withMessages([
                    'questions' => ["Question {$position} must have exactly one correct option."],
                ]);
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $questions
     */
    private function totalMarks(array $questions): int
    {
        return collect($questions)->sum(fn ($q) => (int) ($q['marks'] ?? 1));
    }

    /**
     * @param  array<int, array<string, mixed>>  $questions
     */
    private function writeQuestions(McqTest $test, array $questions): void
    {
        foreach (array_values($questions) as $qIndex => $question) {
            $created = $test->questions()->create([
                'question_text' => $question['question_text'],
                'marks' => (int) ($question['marks'] ?? 1),
                'order' => (int) ($question['order'] ?? $qIndex + 1),
            ]);

            $this->writeOptions($created, $question['options'] ?? []);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $options
     */
    private function writeOptions(McqQuestion $question, array $options): void
    {
        foreach (array_values($options) as $oIndex => $option) {
            $question->options()->create([
                'option_text' => $option['option_text'],
                'is_correct' => ! empty($option['is_correct']),
                'order' => (int) ($option['order'] ?? $oIndex + 1),
            ]);
        }
    }
}
