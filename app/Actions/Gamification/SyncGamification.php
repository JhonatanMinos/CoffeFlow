<?php

namespace App\Actions\Gamification;

use App\Enums\Achievement;
use App\Models\FocusSession;
use App\Models\User;
use App\Models\UserAchievement;
use App\Queries\Focus\ActiveFocusSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SyncGamification
{
    /**
     * @return array{
     *     xp: int,
     *     completedSessions: int,
     *     currentStreakDays: int,
     *     achievements: list<array{
     *         key: string,
     *         name: string,
     *         description: string,
     *         unlocked: bool,
     *         unlockedAt: string|null
     *     }>
     * }
     */
    public function handle(User $user): array
    {
        $sessions = FocusSession::query()
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->with('intervals')
            ->get();

        $totalConfirmedSeconds = 0;
        foreach ($sessions as $session) {
            $totalConfirmedSeconds += ActiveFocusSession::confirmedSeconds($session);
        }

        $xp = intdiv(max(0, $totalConfirmedSeconds), 60);
        $completedSessions = $sessions->count();

        $days = $sessions
            ->map(fn (FocusSession $session): string => ($session->ended_at ?? $session->started_at)->toDateString())
            ->unique()
            ->sort()
            ->values()
            ->all();

        $longestStreakDays = $this->longestStreak($days);
        $currentStreakDays = $this->currentStreak($days);

        $now = now();
        $rows = [];
        foreach (Achievement::cases() as $achievement) {
            if ($achievement->isUnlockedBy($xp, $completedSessions, $longestStreakDays)) {
                $rows[] = [
                    'user_id' => $user->id,
                    'achievement' => $achievement->value,
                    'unlocked_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            DB::table('user_achievements')->insertOrIgnore($rows);
        }

        $unlocked = $user->achievements()
            ->get()
            ->keyBy(fn (UserAchievement $achievement): string => $achievement->achievement->value);

        $achievements = [];
        foreach (Achievement::cases() as $achievement) {
            $row = $unlocked->get($achievement->value);
            $achievements[] = [
                'key' => $achievement->value,
                'name' => $achievement->label(),
                'description' => $achievement->description(),
                'unlocked' => $row instanceof UserAchievement,
                'unlockedAt' => $row?->unlocked_at->toIso8601String(),
            ];
        }

        return [
            'xp' => $xp,
            'completedSessions' => $completedSessions,
            'currentStreakDays' => $currentStreakDays,
            'achievements' => $achievements,
        ];
    }

    /** @param array<int, string> $days */
    private function longestStreak(array $days): int
    {
        $longest = 0;
        $current = 0;
        $previous = null;

        foreach ($days as $day) {
            $date = Carbon::parse($day);

            if ($previous !== null && $date->equalTo($previous->copy()->addDay())) {
                $current++;
            } else {
                $current = 1;
            }

            $longest = max($longest, $current);
            $previous = $date;
        }

        return $longest;
    }

    /** @param array<int, string> $days */
    private function currentStreak(array $days): int
    {
        if ($days === []) {
            return 0;
        }

        $today = Carbon::today();
        $latestDay = Carbon::parse($days[count($days) - 1]);

        if (! $latestDay->equalTo($today) && ! $latestDay->equalTo($today->copy()->subDay())) {
            return 0;
        }

        $streak = 1;
        $expected = $latestDay->copy()->subDay();

        for ($index = count($days) - 2; $index >= 0; $index--) {
            $day = Carbon::parse($days[$index]);
            if (! $day->equalTo($expected)) {
                break;
            }

            $streak++;
            $expected = $expected->subDay();
        }

        return $streak;
    }
}
