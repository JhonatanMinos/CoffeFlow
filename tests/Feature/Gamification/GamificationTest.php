<?php

use App\Models\FocusSession;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

function gamificationCompletedSession(User $user, Carbon $endedAt, int $confirmedSeconds): FocusSession
{
    $session = FocusSession::create([
        'user_id' => $user->id,
        'status' => 'completed',
        'started_at' => $endedAt->copy()->subSeconds($confirmedSeconds),
        'ended_at' => $endedAt,
        'target_duration_seconds' => 1500,
    ]);

    $session->intervals()->create([
        'started_at' => $session->started_at->copy(),
        'ended_at' => $endedAt->copy(),
        'last_confirmed_at' => $endedAt->copy(),
    ]);

    return $session;
}

function gamificationSessionStatus(User $user, string $status): FocusSession
{
    $startedAt = Carbon::parse('2026-10-16 09:00:00');
    $session = FocusSession::create([
        'user_id' => $user->id,
        'status' => $status,
        'started_at' => $startedAt,
        'ended_at' => $status === 'completed' ? null : $startedAt->copy()->addMinutes(30),
        'target_duration_seconds' => 1500,
    ]);
    $session->intervals()->create([
        'started_at' => $startedAt,
        'ended_at' => $status === 'running' ? null : $startedAt->copy()->addMinutes(30),
        'last_confirmed_at' => $startedAt->copy()->addMinutes(30),
    ]);

    return $session;
}

test('completed focus sessions award xp per confirmed minute and ignore other statuses', function () {
    Carbon::setTestNow('2026-10-16 18:00:00');
    $user = User::factory()->create();
    $other = User::factory()->create();

    gamificationCompletedSession($user, Carbon::parse('2026-10-16 10:00:00'), 900);

    $split = FocusSession::create([
        'user_id' => $user->id,
        'status' => 'completed',
        'started_at' => Carbon::parse('2026-10-16 11:00:00'),
        'ended_at' => Carbon::parse('2026-10-16 13:00:00'),
        'target_duration_seconds' => 1500,
    ]);
    $split->intervals()->create([
        'started_at' => Carbon::parse('2026-10-16 11:00:00'),
        'ended_at' => Carbon::parse('2026-10-16 11:10:00'),
        'last_confirmed_at' => Carbon::parse('2026-10-16 11:10:00'),
    ]);
    $split->intervals()->create([
        'started_at' => Carbon::parse('2026-10-16 12:55:00'),
        'ended_at' => Carbon::parse('2026-10-16 13:00:00'),
        'last_confirmed_at' => Carbon::parse('2026-10-16 13:00:00'),
    ]);

    gamificationCompletedSession($user, Carbon::parse('2026-10-16 14:00:00'), 90);
    gamificationSessionStatus($user, 'paused');
    gamificationCompletedSession($other, Carbon::parse('2026-10-16 15:00:00'), 3600);
    gamificationSessionStatus($other, 'running');

    $this->actingAs($user)
        ->get(route('dashboard', $user->personalWorkspace()))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('gamification.xp', 31)
            ->where('gamification.completedSessions', 3)
            ->where('gamification.currentStreakDays', 1)
            ->has('gamification.achievements', 4)
            ->where('gamification.achievements.0.key', 'first_session')
            ->where('gamification.achievements.0.name', 'Primera sesión')
            ->where('gamification.achievements.0.unlocked', true)
            ->where('gamification.achievements.0.unlockedAt', now()->toIso8601String())
            ->where('gamification.achievements.1.key', 'ten_sessions')
            ->where('gamification.achievements.1.unlocked', false)
            ->where('gamification.achievements.1.unlockedAt', null)
            ->where('gamification.achievements.2.key', 'thousand_minutes')
            ->where('gamification.achievements.3.key', 'three_day_streak')
            ->missing('gamification.userId'),
        );
});

test('interrupted sessions do not award xp or achievements', function () {
    Carbon::setTestNow('2026-10-16 18:00:00');
    $user = User::factory()->create();
    $start = Carbon::parse('2026-10-16 12:00:00');
    $session = FocusSession::create([
        'user_id' => $user->id,
        'status' => 'interrupted',
        'started_at' => $start,
        'ended_at' => $start->copy()->addMinutes(30),
        'target_duration_seconds' => 1500,
    ]);
    $session->intervals()->create([
        'started_at' => $start,
        'ended_at' => $start->copy()->addMinutes(30),
        'last_confirmed_at' => $start->copy()->addMinutes(30),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard', $user->personalWorkspace()))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('gamification.xp', 0)
            ->where('gamification.completedSessions', 0)
            ->where('gamification.currentStreakDays', 0)
            ->where('gamification.achievements.0.unlocked', false)
            ->where('gamification.achievements.0.name', 'Primera sesión')
            ->where('gamification.achievements.0.description', 'Completa tu primera sesión de enfoque.')
            ->where('gamification.achievements.1.name', 'Diez sesiones')
            ->where('gamification.achievements.2.name', '1000 minutos')
            ->where('gamification.achievements.3.name', 'Racha de 3 días'),
        );

    $this->assertDatabaseCount('user_achievements', 0);
});

test('daily streak counts consecutive days with completed sessions and tolerates yesterday', function () {
    Carbon::setTestNow('2026-10-16 18:00:00');

    $consecutive = User::factory()->create();
    gamificationCompletedSession($consecutive, Carbon::parse('2026-10-14 09:00:00'), 600);
    gamificationCompletedSession($consecutive, Carbon::parse('2026-10-15 09:00:00'), 600);
    gamificationCompletedSession($consecutive, Carbon::parse('2026-10-16 09:00:00'), 600);
    gamificationCompletedSession($consecutive, Carbon::parse('2026-10-16 10:00:00'), 600);

    $yesterdayOnly = User::factory()->create();
    gamificationCompletedSession($yesterdayOnly, Carbon::parse('2026-10-15 09:00:00'), 600);

    $stale = User::factory()->create();
    gamificationCompletedSession($stale, Carbon::parse('2026-10-14 09:00:00'), 600);

    $gapped = User::factory()->create();
    gamificationCompletedSession($gapped, Carbon::parse('2026-10-16 09:00:00'), 600);
    gamificationCompletedSession($gapped, Carbon::parse('2026-10-14 09:00:00'), 600);

    $short = User::factory()->create();
    gamificationCompletedSession($short, Carbon::parse('2026-10-16 09:00:00'), 30);

    foreach ([
        [$consecutive, 3, 40, true],
        [$yesterdayOnly, 1, 10, false],
        [$stale, 0, 10, false],
        [$gapped, 1, 20, false],
        [$short, 1, 0, false],
    ] as [$user, $streak, $xp, $threeDayUnlocked]) {
        $this->actingAs($user)
            ->get(route('dashboard', $user->personalWorkspace()))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('gamification.currentStreakDays', $streak)
                ->where('gamification.xp', $xp)
                ->where('gamification.achievements.3.unlocked', $threeDayUnlocked),
            );
    }
});

test('achievements unlock once, persist and remain unlocked when the streak breaks', function () {
    Carbon::setTestNow('2026-10-16 18:00:00');
    $user = User::factory()->create();

    foreach (['2026-10-14', '2026-10-15'] as $day) {
        foreach ([1, 2, 3] as $slot) {
            gamificationCompletedSession($user, Carbon::parse($day.' 0'.$slot.':00:00'), 6000);
        }
    }
    foreach ([1, 2, 3, 4] as $slot) {
        gamificationCompletedSession($user, Carbon::parse('2026-10-16 0'.$slot.':00:00'), 6000);
    }

    $this->assertDatabaseCount('user_achievements', 0);

    $this->actingAs($user)
        ->get(route('dashboard', $user->personalWorkspace()))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('gamification.xp', 1000)
            ->where('gamification.completedSessions', 10)
            ->where('gamification.currentStreakDays', 3)
            ->where('gamification.achievements.0.unlocked', true)
            ->where('gamification.achievements.1.unlocked', true)
            ->where('gamification.achievements.2.unlocked', true)
            ->where('gamification.achievements.3.unlocked', true),
        );

    $this->assertDatabaseCount('user_achievements', 4);
    $unlockedAt = $user->achievements()->pluck('unlocked_at')->all();

    Carbon::setTestNow('2026-10-21 18:00:00');

    $this->actingAs($user)
        ->get(route('dashboard', $user->personalWorkspace()))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('gamification.currentStreakDays', 0)
            ->where('gamification.achievements.0.unlocked', true)
            ->where('gamification.achievements.3.unlocked', true),
        );

    $this->assertDatabaseCount('user_achievements', 4);
    expect($user->achievements()->pluck('unlocked_at')->all())->toEqual($unlockedAt);
});

test('completing a focus session unlocks achievements atomically', function () {
    $user = User::factory()->create();
    $workspace = $user->personalWorkspace();
    $start = Carbon::parse('2026-10-16 12:00:00');
    $finish = $start->copy()->addSeconds(1500);
    $session = FocusSession::create([
        'user_id' => $user->id,
        'status' => 'running',
        'started_at' => $start,
        'target_duration_seconds' => 1500,
    ]);
    $session->intervals()->create([
        'started_at' => $start,
        'last_confirmed_at' => $finish->copy()->subSecond(),
    ]);
    Carbon::setTestNow($finish);

    $this->actingAs($user)
        ->post(route('focus-sessions.finish', [$workspace, $session]))
        ->assertRedirect();

    expect($session->fresh()->status)->toBe('completed');
    $this->assertDatabaseHas('user_achievements', [
        'user_id' => $user->id,
        'achievement' => 'first_session',
    ]);
    expect($user->achievements()->count())->toBe(1);

    $this->actingAs($user)
        ->get(route('dashboard', $workspace))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('gamification.xp', 25)
            ->where('gamification.completedSessions', 1)
            ->where('gamification.achievements.0.unlocked', true),
        );
});

test('dashboard reconciles historical achievements and isolates other users', function () {
    Carbon::setTestNow('2026-10-16 18:00:00');
    $owner = User::factory()->create();
    $other = User::factory()->create();
    gamificationCompletedSession($owner, Carbon::parse('2026-10-16 10:00:00'), 600);
    gamificationCompletedSession($other, Carbon::parse('2026-10-16 10:00:00'), 6000);

    $this->assertDatabaseCount('user_achievements', 0);

    $this->actingAs($owner)
        ->get(route('dashboard', $owner->personalWorkspace()))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('gamification.xp', 10)
            ->where('gamification.achievements.0.unlocked', true),
        );

    $this->assertDatabaseHas('user_achievements', [
        'user_id' => $owner->id,
        'achievement' => 'first_session',
    ]);
    $this->assertDatabaseMissing('user_achievements', [
        'user_id' => $other->id,
    ]);
});
