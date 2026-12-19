<?php

namespace App\Actions\Boards;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Project;
use Illuminate\Support\Facades\DB;

class CreateBoardColumn
{
    /**
     * @param  array{name: string, category: string, wip_limit?: int|null}  $data
     */
    public function handle(Project $project, array $data): BoardColumn
    {
        return DB::transaction(function () use ($project, $data): BoardColumn {
            $board = Board::query()
                ->where('project_id', $project->id)
                ->where('is_default', true)
                ->lockForUpdate()
                ->firstOrFail();

            $highestPosition = $board->columns()->max('position');
            $position = $highestPosition === null ? 0 : ((int) $highestPosition) + 1;

            return $board->columns()->create([
                'name' => $data['name'],
                'category' => $data['category'],
                'position' => $position,
                'wip_limit' => $data['wip_limit'] ?? null,
            ]);
        });
    }
}
