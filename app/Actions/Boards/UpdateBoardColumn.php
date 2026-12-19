<?php

namespace App\Actions\Boards;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Project;
use Illuminate\Support\Facades\DB;

class UpdateBoardColumn
{
    /**
     * @param  array{name: string, wip_limit?: int|null}  $data
     */
    public function handle(Project $project, int $columnId, array $data): BoardColumn
    {
        return DB::transaction(function () use ($project, $columnId, $data): BoardColumn {
            $board = Board::query()
                ->where('project_id', $project->id)
                ->where('is_default', true)
                ->lockForUpdate()
                ->firstOrFail();

            $column = BoardColumn::query()
                ->where('board_id', $board->id)
                ->whereKey($columnId)
                ->lockForUpdate()
                ->firstOrFail();

            $column->update([
                'name' => $data['name'],
                'wip_limit' => array_key_exists('wip_limit', $data) ? $data['wip_limit'] : $column->wip_limit,
            ]);

            return $column;
        });
    }
}
