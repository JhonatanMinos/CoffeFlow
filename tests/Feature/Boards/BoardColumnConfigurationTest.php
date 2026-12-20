<?php

use App\Enums\WorkspaceRole;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use Inertia\Testing\AssertableInertia as Assert;

/** @return array{0: User, 1: Workspace, 2: Project, 3: Board} */
function boardConfigurationFixture(string $projectName = 'Proyecto configurable'): array
{
    $owner = User::factory()->create();
    $workspace = $owner->personalWorkspace();

    test()->actingAs($owner)
        ->post(route('projects.store', $workspace), ['name' => $projectName]);

    $project = Project::where('workspace_id', $workspace->id)->firstOrFail();
    $board = $project->boards()->where('is_default', true)->firstOrFail();

    return [$owner, $workspace, $project, $board];
}

test('managers can rename columns and set or clear their WIP limit', function () {
    [$owner, $workspace, $project, $board] = boardConfigurationFixture();
    $manager = User::factory()->create();
    $workspace->members()->attach($manager, ['role' => WorkspaceRole::Manager->value]);

    $column = $board->columns()->where('category', 'todo')->firstOrFail();
    $updateUrl = route('board-columns.update', [$workspace, $project->slug, $column->id]);

    $this->actingAs($manager)
        ->put($updateUrl, ['name' => 'Por hacer', 'wip_limit' => 3])
        ->assertRedirect(route('projects.show', [$workspace, $project->slug]));

    $this->assertDatabaseHas('board_columns', [
        'id' => $column->id,
        'board_id' => $board->id,
        'name' => 'Por hacer',
        'category' => 'todo',
        'position' => 0,
        'wip_limit' => 3,
    ]);

    $this->actingAs($manager)
        ->get(route('projects.show', [$workspace, $project->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canConfigureBoard', true)
            ->where('board.columns.0.name', 'Por hacer')
            ->where('board.columns.0.wipLimit', 3),
        );

    $this->actingAs($manager)
        ->put($updateUrl, ['name' => 'Por hacer', 'wip_limit' => null, 'category' => 'done'])
        ->assertRedirect(route('projects.show', [$workspace, $project->slug]));

    $this->assertDatabaseHas('board_columns', [
        'id' => $column->id,
        'category' => 'todo',
        'wip_limit' => null,
    ]);

    $this->actingAs($owner)
        ->put($updateUrl, ['name' => 'Pendientes', 'wip_limit' => null])
        ->assertRedirect(route('projects.show', [$workspace, $project->slug]));

    $this->assertDatabaseHas('board_columns', [
        'id' => $column->id,
        'name' => 'Pendientes',
    ]);
});

test('column updates are validated with Spanish messages', function () {
    [$owner, $workspace, $project, $board] = boardConfigurationFixture();
    $column = $board->columns()->where('category', 'in_progress')->firstOrFail();
    $updateUrl = route('board-columns.update', [$workspace, $project->slug, $column->id]);

    $this->actingAs($owner)
        ->put($updateUrl, ['name' => '', 'wip_limit' => 2])
        ->assertSessionHasErrors([
            'name' => 'El nombre de la columna es obligatorio.',
        ]);

    $this->actingAs($owner)
        ->put($updateUrl, ['name' => str_repeat('a', 101), 'wip_limit' => 2])
        ->assertSessionHasErrors([
            'name' => 'El nombre de la columna no puede superar los 100 caracteres.',
        ]);

    foreach ([0, -1, 'abc', 65536] as $invalidLimit) {
        $this->actingAs($owner)
            ->put($updateUrl, ['name' => 'En progreso', 'wip_limit' => $invalidLimit])
            ->assertSessionHasErrors('wip_limit');
    }

    $this->assertDatabaseHas('board_columns', [
        'id' => $column->id,
        'name' => 'En progreso',
        'wip_limit' => null,
    ]);
});

test('members, guests and outsiders cannot configure board columns', function () {
    [$owner, $workspace, $project, $board] = boardConfigurationFixture();
    $column = $board->columns()->where('category', 'todo')->firstOrFail();
    $emptyColumn = $board->columns()->where('category', 'review')->firstOrFail();

    $member = User::factory()->create();
    $guest = User::factory()->create();
    $outsider = User::factory()->create();

    $workspace->members()->attach($member, ['role' => WorkspaceRole::Member->value]);
    $workspace->members()->attach($guest, ['role' => WorkspaceRole::Guest->value]);

    foreach ([$member, $guest, $outsider] as $user) {
        $this->actingAs($user)
            ->put(route('board-columns.update', [$workspace, $project->slug, $column->id]), [
                'name' => 'Secuestrada',
                'wip_limit' => 1,
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('board-columns.store', [$workspace, $project->slug]), [
                'name' => 'Intrusa',
                'category' => 'backlog',
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->delete(route('board-columns.destroy', [$workspace, $project->slug, $emptyColumn->id]))
            ->assertForbidden();
    }

    $this->assertDatabaseHas('board_columns', [
        'id' => $column->id,
        'name' => 'Pendiente',
        'wip_limit' => null,
    ]);
    $this->assertDatabaseHas('board_columns', ['id' => $emptyColumn->id]);
    $this->assertDatabaseMissing('board_columns', ['name' => 'Intrusa']);
    expect($board->columns()->count())->toBe(4);
});

test('board props only allow configuration for managers and above', function () {
    [$owner, $workspace, $project] = boardConfigurationFixture();
    $manager = User::factory()->create();
    $member = User::factory()->create();
    $workspace->members()->attach($manager, ['role' => WorkspaceRole::Manager->value]);
    $workspace->members()->attach($member, ['role' => WorkspaceRole::Member->value]);

    foreach ([[$owner, true], [$manager, true], [$member, false]] as [$user, $expected]) {
        $this->actingAs($user)
            ->get(route('projects.show', [$workspace, $project->slug]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canConfigureBoard', $expected),
            );
    }
});

test('managers can add columns at the end of the board using existing categories', function () {
    [$owner, $workspace, $project, $board] = boardConfigurationFixture();
    $manager = User::factory()->create();
    $workspace->members()->attach($manager, ['role' => WorkspaceRole::Manager->value]);

    $this->actingAs($manager)
        ->post(route('board-columns.store', [$workspace, $project->slug]), [
            'name' => 'Ideas',
            'category' => 'backlog',
            'wip_limit' => null,
        ])
        ->assertRedirect(route('projects.show', [$workspace, $project->slug]));

    $this->assertDatabaseHas('board_columns', [
        'board_id' => $board->id,
        'name' => 'Ideas',
        'category' => 'backlog',
        'position' => 4,
        'wip_limit' => null,
    ]);

    $this->actingAs($manager)
        ->post(route('board-columns.store', [$workspace, $project->slug]), [
            'name' => 'Bloqueado',
            'category' => 'cancelled',
            'wip_limit' => 2,
        ])
        ->assertRedirect(route('projects.show', [$workspace, $project->slug]));

    $this->actingAs($manager)
        ->post(route('board-columns.store', [$workspace, $project->slug]), [
            'name' => 'Terminado extra',
            'category' => 'done',
        ])
        ->assertRedirect(route('projects.show', [$workspace, $project->slug]));

    $this->assertDatabaseHas('board_columns', [
        'board_id' => $board->id,
        'name' => 'Bloqueado',
        'category' => 'cancelled',
        'position' => 5,
        'wip_limit' => 2,
    ]);
    $this->assertDatabaseHas('board_columns', [
        'board_id' => $board->id,
        'name' => 'Terminado extra',
        'category' => 'done',
        'position' => 6,
        'wip_limit' => null,
    ]);
    expect($board->columns()->pluck('position')->all())->toBe([0, 1, 2, 3, 4, 5, 6]);
});

test('new columns require a valid name, category and WIP limit', function () {
    [$owner, $workspace, $project, $board] = boardConfigurationFixture();
    $storeUrl = route('board-columns.store', [$workspace, $project->slug]);

    $this->actingAs($owner)
        ->post($storeUrl, ['name' => '', 'category' => 'todo'])
        ->assertSessionHasErrors([
            'name' => 'El nombre de la columna es obligatorio.',
        ]);

    $this->actingAs($owner)
        ->post($storeUrl, ['name' => str_repeat('a', 101), 'category' => 'todo'])
        ->assertSessionHasErrors([
            'name' => 'El nombre de la columna no puede superar los 100 caracteres.',
        ]);

    $this->actingAs($owner)
        ->post($storeUrl, ['name' => 'Sin categoría'])
        ->assertSessionHasErrors([
            'category' => 'La categoría es obligatoria.',
        ]);

    $this->actingAs($owner)
        ->post($storeUrl, ['name' => 'Categoría rara', 'category' => 'blocked'])
        ->assertSessionHasErrors([
            'category' => 'La categoría seleccionada no es válida.',
        ]);

    foreach ([0, -2, 'x', 65536] as $invalidLimit) {
        $this->actingAs($owner)
            ->post($storeUrl, ['name' => 'Límite raro', 'category' => 'todo', 'wip_limit' => $invalidLimit])
            ->assertSessionHasErrors('wip_limit');
    }

    expect($board->columns()->count())->toBe(4);
});

test('columns can be deleted only when empty and while a done column remains', function () {
    [$owner, $workspace, $project, $board] = boardConfigurationFixture();

    $review = $board->columns()->where('category', 'review')->firstOrFail();
    $todo = $board->columns()->where('category', 'todo')->firstOrFail();
    $done = $board->columns()->where('category', 'done')->firstOrFail();

    $task = Task::factory()->create([
        'project_id' => $project->id,
        'column_id' => $review->id,
        'created_by' => $owner->id,
        'title' => 'Tarea en revisión',
    ]);

    $this->actingAs($owner)
        ->delete(route('board-columns.destroy', [$workspace, $project->slug, $review->id]))
        ->assertSessionHasErrors([
            'column' => 'No se puede eliminar una columna que tiene tareas.',
        ]);

    $this->assertDatabaseHas('board_columns', ['id' => $review->id]);
    $this->assertDatabaseHas('tasks', ['id' => $task->id]);

    $task->update(['archived_at' => now()]);

    $this->actingAs($owner)
        ->delete(route('board-columns.destroy', [$workspace, $project->slug, $review->id]))
        ->assertSessionHasErrors([
            'column' => 'No se puede eliminar una columna que tiene tareas.',
        ]);

    $this->assertDatabaseHas('board_columns', ['id' => $review->id]);
    $this->assertDatabaseHas('tasks', ['id' => $task->id]);

    $this->actingAs($owner)
        ->delete(route('board-columns.destroy', [$workspace, $project->slug, $done->id]))
        ->assertSessionHasErrors([
            'column' => 'El tablero debe conservar al menos una columna de categoría Terminado.',
        ]);

    $this->assertDatabaseHas('board_columns', ['id' => $done->id]);

    $this->actingAs($owner)
        ->delete(route('board-columns.destroy', [$workspace, $project->slug, $todo->id]))
        ->assertRedirect(route('projects.show', [$workspace, $project->slug]));

    $this->assertDatabaseMissing('board_columns', ['id' => $todo->id]);
    $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    expect($board->columns()->pluck('position')->all())->toBe([1, 2, 3]);

    $this->actingAs($owner)
        ->post(route('board-columns.store', [$workspace, $project->slug]), [
            'name' => 'Terminado extra',
            'category' => 'done',
        ]);

    $secondDone = $board->columns()->where('name', 'Terminado extra')->firstOrFail();
    expect($secondDone->position)->toBe(4);

    $this->actingAs($owner)
        ->delete(route('board-columns.destroy', [$workspace, $project->slug, $done->id]))
        ->assertRedirect(route('projects.show', [$workspace, $project->slug]));

    $this->assertDatabaseMissing('board_columns', ['id' => $done->id]);

    $this->actingAs($owner)
        ->delete(route('board-columns.destroy', [$workspace, $project->slug, $secondDone->id]))
        ->assertSessionHasErrors([
            'column' => 'El tablero debe conservar al menos una columna de categoría Terminado.',
        ]);

    $this->assertDatabaseHas('board_columns', ['id' => $secondDone->id]);
});

test('column configuration respects project, board and workspace scope', function () {
    [$owner, $workspace, $project, $board] = boardConfigurationFixture('Proyecto propio');
    $column = $board->columns()->where('category', 'todo')->firstOrFail();

    [$otherOwner, $otherWorkspace, $otherProject] = boardConfigurationFixture('Proyecto ajeno');

    $this->actingAs($owner)
        ->put(route('board-columns.update', [$otherWorkspace, $otherProject->slug, $column->id]), [
            'name' => 'Cruzada',
            'wip_limit' => null,
        ])
        ->assertForbidden();

    $this->actingAs($owner)
        ->put(route('board-columns.update', [$workspace, 'proyecto-ajeno', $column->id]), [
            'name' => 'Cruzada',
            'wip_limit' => null,
        ])
        ->assertNotFound();

    $secondaryBoard = Board::factory()->for($project)->create([
        'name' => 'Secundario',
        'slug' => 'secundario',
        'is_default' => false,
    ]);
    $secondaryColumn = BoardColumn::factory()->create([
        'board_id' => $secondaryBoard->id,
        'name' => 'Columna secundaria',
        'category' => 'todo',
        'position' => 0,
    ]);

    $this->actingAs($owner)
        ->put(route('board-columns.update', [$workspace, $project->slug, $secondaryColumn->id]), [
            'name' => 'Editada',
            'wip_limit' => null,
        ])
        ->assertNotFound();

    $this->actingAs($owner)
        ->delete(route('board-columns.destroy', [$workspace, $project->slug, $secondaryColumn->id]))
        ->assertNotFound();

    $this->actingAs($otherOwner)
        ->delete(route('board-columns.destroy', [$otherWorkspace, $otherProject->slug, $column->id]))
        ->assertNotFound();

    $this->assertDatabaseHas('board_columns', [
        'id' => $column->id,
        'name' => 'Pendiente',
        'wip_limit' => null,
    ]);
    $this->assertDatabaseHas('board_columns', ['id' => $secondaryColumn->id]);
});

test('updated WIP limits are enforced by task creation', function () {
    [$owner, $workspace, $project, $board] = boardConfigurationFixture();
    $column = $board->columns()->where('category', 'todo')->firstOrFail();

    $this->actingAs($owner)
        ->put(route('board-columns.update', [$workspace, $project->slug, $column->id]), [
            'name' => 'Pendiente',
            'wip_limit' => 1,
        ]);

    $payload = [
        'title' => 'Primera tarea',
        'board_id' => $board->id,
        'column_id' => $column->id,
    ];

    $this->actingAs($owner)
        ->post(route('tasks.store', [$workspace, $project->slug]), $payload)
        ->assertRedirect(route('projects.show', [$workspace, $project->slug]));

    $this->actingAs($owner)
        ->post(route('tasks.store', [$workspace, $project->slug]), [
            'title' => 'Segunda tarea',
            'board_id' => $board->id,
            'column_id' => $column->id,
        ])
        ->assertSessionHasErrors([
            'column_id' => 'La columna alcanzó su límite WIP.',
        ]);

    $this->actingAs($owner)
        ->put(route('board-columns.update', [$workspace, $project->slug, $column->id]), [
            'name' => 'Pendiente',
            'wip_limit' => null,
        ]);

    $this->actingAs($owner)
        ->post(route('tasks.store', [$workspace, $project->slug]), [
            'title' => 'Segunda tarea',
            'board_id' => $board->id,
            'column_id' => $column->id,
        ])
        ->assertRedirect(route('projects.show', [$workspace, $project->slug]));

    expect($column->tasks()->count())->toBe(2);
});
