<?php

namespace App\Http\Controllers\Boards;

use App\Actions\Boards\CreateBoardColumn;
use App\Actions\Boards\DeleteBoardColumn;
use App\Actions\Boards\UpdateBoardColumn;
use App\Http\Controllers\Controller;
use App\Http\Requests\Boards\StoreBoardColumnRequest;
use App\Http\Requests\Boards\UpdateBoardColumnRequest;
use App\Models\Project;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class BoardColumnController extends Controller
{
    public function store(StoreBoardColumnRequest $request, CreateBoardColumn $createBoardColumn): RedirectResponse
    {
        [$workspace, $project] = $this->resolveProject($request);
        Gate::authorize('update', $project);

        $createBoardColumn->handle($project, [
            'name' => $request->string('name')->toString(),
            'category' => $request->string('category')->toString(),
            'wip_limit' => $request->filled('wip_limit') ? $request->integer('wip_limit') : null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Columna creada.')]);

        return $this->redirectToProject($workspace, $project);
    }

    public function update(UpdateBoardColumnRequest $request, UpdateBoardColumn $updateBoardColumn): RedirectResponse
    {
        [$workspace, $project] = $this->resolveProject($request);
        Gate::authorize('update', $project);

        $updateBoardColumn->handle($project, $this->columnId($request), [
            'name' => $request->string('name')->toString(),
            'wip_limit' => $request->filled('wip_limit') ? $request->integer('wip_limit') : null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Columna actualizada.')]);

        return $this->redirectToProject($workspace, $project);
    }

    public function destroy(Request $request, DeleteBoardColumn $deleteBoardColumn): RedirectResponse
    {
        [$workspace, $project] = $this->resolveProject($request);
        Gate::authorize('update', $project);

        $deleteBoardColumn->handle($project, $this->columnId($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Columna eliminada.')]);

        return $this->redirectToProject($workspace, $project);
    }

    /** @return array{0: Workspace, 1: Project} */
    private function resolveProject(Request $request): array
    {
        $workspace = $request->route('current_workspace');
        $projectSlug = $request->route('project');

        abort_if(! $workspace instanceof Workspace, 404);
        abort_if(! is_string($projectSlug), 404);

        $project = $workspace->projects()->where('slug', $projectSlug)->firstOrFail();

        return [$workspace, $project];
    }

    private function columnId(Request $request): int
    {
        $columnId = $request->route('column');

        if (! is_string($columnId) || ! ctype_digit($columnId)) {
            abort(404);
        }

        return (int) $columnId;
    }

    private function redirectToProject(Workspace $workspace, Project $project): RedirectResponse
    {
        return to_route('projects.show', [
            'current_workspace' => $workspace->slug,
            'project' => $project->slug,
        ]);
    }
}
