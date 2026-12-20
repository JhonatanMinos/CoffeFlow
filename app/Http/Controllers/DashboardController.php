<?php

namespace App\Http\Controllers;

use App\Actions\Gamification\SyncGamification;
use App\Models\User;
use App\Models\WorkspaceInvitation;
use App\Queries\Focus\ActiveFocusSession as ActiveFocusSessionQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        ActiveFocusSessionQuery $activeFocusSessionQuery,
        SyncGamification $syncGamification,
    ): Response {
        $user = $request->user();
        abort_if(! $user instanceof User, 403);

        $email = strtolower($user->email);
        $activeFocusSession = $activeFocusSessionQuery->forOwner($user);

        $pendingInvitations = WorkspaceInvitation::query()
            ->with(['inviter', 'workspace'])
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', now()))
            ->latest()
            ->get()
            ->map(fn (WorkspaceInvitation $invitation) => [
                'code' => $invitation->code,
                'inviterName' => $invitation->inviter->name,
                'workspace' => [
                    'name' => $invitation->workspace->name,
                    'slug' => $invitation->workspace->slug,
                ],
            ]);

        return Inertia::render('dashboard', [
            'pendingInvitations' => $pendingInvitations,
            'activeFocusSession' => $activeFocusSession,
            'gamification' => $syncGamification->handle($user),
        ]);
    }
}
