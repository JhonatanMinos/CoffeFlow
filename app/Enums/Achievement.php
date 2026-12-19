<?php

namespace App\Enums;

enum Achievement: string
{
    case FirstSession = 'first_session';
    case TenSessions = 'ten_sessions';
    case ThousandMinutes = 'thousand_minutes';
    case ThreeDayStreak = 'three_day_streak';

    public function label(): string
    {
        return match ($this) {
            self::FirstSession => 'Primera sesión',
            self::TenSessions => 'Diez sesiones',
            self::ThousandMinutes => '1000 minutos',
            self::ThreeDayStreak => 'Racha de 3 días',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::FirstSession => 'Completa tu primera sesión de enfoque.',
            self::TenSessions => 'Completa 10 sesiones de enfoque.',
            self::ThousandMinutes => 'Acumula 1000 minutos confirmados en sesiones completadas.',
            self::ThreeDayStreak => 'Completa al menos una sesión durante 3 días consecutivos.',
        };
    }

    public function isUnlockedBy(int $xp, int $completedSessions, int $longestStreakDays): bool
    {
        return match ($this) {
            self::FirstSession => $completedSessions >= 1,
            self::TenSessions => $completedSessions >= 10,
            self::ThousandMinutes => $xp >= 1000,
            self::ThreeDayStreak => $longestStreakDays >= 3,
        };
    }
}
