<?php

namespace App\Actions\Boards;

use App\Enums\BoardColumnCategory;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteBoardColumn
{
    public function handle(Project $project, int $columnId): void
    {
        DB::transaction(function () use ($project, $columnId): void {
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

            if ($column->tasks()->exists()) {
                throw ValidationException::withMessages([
                    'column' => 'No se puede eliminar una columna que tiene tareas.',
                ]);
            }

            if ($column->category === BoardColumnCategory::Done) {
                $doneColumns = BoardColumn::query()
                    ->where('board_id', $board->id)
                    ->where('category', BoardColumnCategory::Done->value)
                    ->count();

                if ($doneColumns <= 1) {
                    throw ValidationException::withMessages([
                        'column' => 'El tablero debe conservar al menos una columna de categoría Terminado.',
                    ]);
                }
            }

            $column->delete();
        });
    }
}
