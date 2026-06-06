<?php

use App\Enums\EnrollmentStatus;
use App\Enums\NoticeScope;
use App\Jobs\SendNoticePush;
use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\Notice;
use App\Models\User;
use App\Services\Notice\Contracts\FcmSender;
use App\Services\Notice\NoticeService;
use App\Services\Notice\RecipientResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

test('publishing sets published_at and queues the push job (never inline)', function () {
    Queue::fake();

    $notice = Notice::factory()->create(['published_at' => null]);

    $result = app(NoticeService::class)->publish($notice);

    expect($result->isPublished())->toBeTrue()
        ->and($notice->fresh()->published_at)->not->toBeNull();

    Queue::assertPushed(SendNoticePush::class, fn ($job) => $job->notice->is($notice));
});

test('the push fan-out runs through the FcmSender with the resolved batch tokens', function () {
    $batch = Batch::factory()->create();

    foreach (['tok-a', 'tok-b'] as $token) {
        $student = User::factory()->student()->create(['fcm_token' => $token]);
        Enrollment::factory()->create([
            'batch_id' => $batch->id,
            'user_id' => $student->id,
            'status' => EnrollmentStatus::Active,
        ]);
    }

    $notice = Notice::factory()->forScope(NoticeScope::Batch, $batch->id)->published()->create();

    $sent = [];
    $this->mock(FcmSender::class, function ($mock) use (&$sent) {
        $mock->shouldReceive('send')->once()->andReturnUsing(function (array $tokens) use (&$sent) {
            $sent = $tokens;
        });
    });

    (new SendNoticePush($notice))->handle(
        app(RecipientResolver::class),
        app(FcmSender::class),
    );

    expect($sent)->toEqualCanonicalizing(['tok-a', 'tok-b']);
});

test('the job does not call the sender when there are no recipients', function () {
    $notice = Notice::factory()->forScope(NoticeScope::Batch, Batch::factory()->create()->id)->create();

    $this->mock(FcmSender::class, fn ($mock) => $mock->shouldNotReceive('send'));

    (new SendNoticePush($notice))->handle(
        app(RecipientResolver::class),
        app(FcmSender::class),
    );
});
