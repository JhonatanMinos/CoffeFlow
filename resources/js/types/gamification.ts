export type AchievementKey =
    | 'first_session'
    | 'ten_sessions'
    | 'thousand_minutes'
    | 'three_day_streak';

export type GamificationAchievement = {
    key: AchievementKey;
    name: string;
    description: string;
    unlocked: boolean;
    unlockedAt: string | null;
};

export type GamificationSummary = {
    xp: number;
    completedSessions: number;
    currentStreakDays: number;
    achievements: GamificationAchievement[];
};
