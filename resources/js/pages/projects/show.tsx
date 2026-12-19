import { Form, Head, usePage } from '@inertiajs/react';
import { CircleDashed, Plus } from 'lucide-react';
import BoardConfiguration from '@/components/boards/board-configuration';
import FocusSessionControls from '@/components/focus/focus-session-controls';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import TaskCardActions from '@/components/tasks/task-card-actions';
import { index, show } from '@/routes/projects';
import type { Board } from '@/types';
import type { ActiveFocusSession } from '@/hooks/use-focus-session-controls';

type ProjectDetails = {
    id: number;
    name: string;
    slug: string;
    methodology: 'kanban';
    status: 'active' | 'archived';
};

type Props = {
    project: ProjectDetails;
    board: Omit<Board, 'columns'> & {
        columns: Array<
            Board['columns'][number] & {
                tasks: Array<{
                    id: number;
                    title: string;
                    description: string | null;
                    completedAt: string | null;
                }>;
            }
        >;
    };
    canCreateTask: boolean;
    canCompleteTasks: boolean;
    canEditTasks: boolean;
    canArchiveTasks: boolean;
    canConfigureBoard: boolean;
    activeFocusSession: ActiveFocusSession | null;
};

export default function ProjectShow({
    project,
    board,
    canCreateTask,
    canCompleteTasks,
    canEditTasks,
    canArchiveTasks,
    canConfigureBoard,
    activeFocusSession,
}: Props) {
    const { currentWorkspace } = usePage().props;
    const taskStoreUrl = currentWorkspace
        ? `/${encodeURIComponent(currentWorkspace.slug)}/projects/${encodeURIComponent(project.slug)}/tasks`
        : null;
    const focusSessionUrl = currentWorkspace
        ? `/${encodeURIComponent(currentWorkspace.slug)}/focus-sessions`
        : null;

    return (
        <>
            <Head title={project.name} />

            <div className="flex min-h-0 flex-1 flex-col gap-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading title={project.name} description={board.name} />
                    <div className="flex items-center gap-2">
                        {canConfigureBoard && currentWorkspace ? (
                            <BoardConfiguration
                                currentWorkspace={currentWorkspace.slug}
                                project={project.slug}
                                columns={board.columns.map(
                                    ({
                                        id,
                                        name,
                                        category,
                                        position,
                                        wipLimit,
                                    }) => ({
                                        id,
                                        name,
                                        category,
                                        position,
                                        wipLimit,
                                    }),
                                )}
                            />
                        ) : null}
                        <Badge variant="secondary">Kanban</Badge>
                    </div>
                </div>

                <FocusSessionControls
                    activeSession={activeFocusSession}
                    workspaceSlug={currentWorkspace?.slug ?? null}
                />

                <section
                    aria-label={`Tablero ${board.name}`}
                    className="flex min-h-0 gap-4 overflow-x-auto pb-4"
                >
                    {board.columns.map((column) => (
                        <article
                            key={column.id}
                            className="flex min-h-72 w-72 shrink-0 flex-col rounded-xl border bg-muted/30 p-3"
                        >
                            <header className="flex items-center justify-between gap-3 px-1 pb-3">
                                <h2 className="font-medium">{column.name}</h2>
                                {column.wipLimit !== null ? (
                                    <span className="text-xs text-muted-foreground">
                                        Límite {column.wipLimit}
                                    </span>
                                ) : null}
                            </header>

                            <div className="flex flex-1 flex-col gap-3">
                                {column.tasks.length > 0 ? (
                                    column.tasks.map((task) => (
                                        <article
                                            key={task.id}
                                            className="rounded-lg border bg-background p-3"
                                        >
                                            <h3 className="font-medium">
                                                {task.title}
                                            </h3>
                                            {task.description ? (
                                                <p className="mt-2 text-sm whitespace-pre-wrap text-muted-foreground">
                                                    {task.description}
                                                </p>
                                            ) : null}
                                            {taskStoreUrl &&
                                            (canEditTasks ||
                                                canArchiveTasks) ? (
                                                <TaskCardActions
                                                    task={task}
                                                    currentWorkspace={
                                                        currentWorkspace?.slug ??
                                                        null
                                                    }
                                                    project={project.slug}
                                                    canEdit={canEditTasks}
                                                    canArchive={canArchiveTasks}
                                                />
                                            ) : null}
                                            {focusSessionUrl ? (
                                                <Form
                                                    action={focusSessionUrl}
                                                    method="post"
                                                    className="mt-3 grid justify-items-start gap-2"
                                                >
                                                    {({
                                                        errors,
                                                        processing,
                                                    }) => (
                                                        <>
                                                            <input
                                                                type="hidden"
                                                                name="task_id"
                                                                value={task.id}
                                                            />
                                                            <InputError
                                                                id={`focus-session-error-${task.id}`}
                                                                role="alert"
                                                                message={
                                                                    errors.focus_session
                                                                }
                                                            />
                                                            <Button
                                                                type="submit"
                                                                variant="outline"
                                                                disabled={
                                                                    processing ||
                                                                    activeFocusSession !==
                                                                        null
                                                                }
                                                                aria-describedby={
                                                                    errors.focus_session
                                                                        ? `focus-session-error-${task.id}`
                                                                        : undefined
                                                                }
                                                            >
                                                                Iniciar enfoque
                                                            </Button>
                                                        </>
                                                    )}
                                                </Form>
                                            ) : null}
                                            {canCreateTask &&
                                            column.category !== 'done' &&
                                            taskStoreUrl ? (
                                                <Form
                                                    action={`${taskStoreUrl}/${task.id}/move`}
                                                    method="post"
                                                    className="mt-3 grid gap-2"
                                                >
                                                    {({
                                                        errors,
                                                        processing,
                                                    }) => (
                                                        <>
                                                            <Label
                                                                htmlFor={`task-move-${task.id}`}
                                                            >
                                                                Mover a
                                                            </Label>
                                                            <select
                                                                id={`task-move-${task.id}`}
                                                                name="column_id"
                                                                defaultValue={
                                                                    column.id
                                                                }
                                                                aria-invalid={Boolean(
                                                                    errors.column_id,
                                                                )}
                                                                aria-describedby={
                                                                    errors.column_id
                                                                        ? `task-move-error-${task.id}`
                                                                        : undefined
                                                                }
                                                                className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                                            >
                                                                {board.columns
                                                                    .filter(
                                                                        (
                                                                            target,
                                                                        ) =>
                                                                            target.category !==
                                                                            'done',
                                                                    )
                                                                    .map(
                                                                        (
                                                                            target,
                                                                        ) => (
                                                                            <option
                                                                                key={
                                                                                    target.id
                                                                                }
                                                                                value={
                                                                                    target.id
                                                                                }
                                                                            >
                                                                                {
                                                                                    target.name
                                                                                }
                                                                            </option>
                                                                        ),
                                                                    )}
                                                            </select>
                                                            <InputError
                                                                id={`task-move-error-${task.id}`}
                                                                message={
                                                                    errors.column_id
                                                                }
                                                            />
                                                            <Button
                                                                type="submit"
                                                                variant="outline"
                                                                disabled={
                                                                    processing
                                                                }
                                                            >
                                                                Mover
                                                            </Button>
                                                        </>
                                                    )}
                                                </Form>
                                            ) : null}
                                            {canCompleteTasks &&
                                            task.completedAt === null &&
                                            taskStoreUrl ? (
                                                <Form
                                                    action={`${taskStoreUrl}/${task.id}/complete`}
                                                    method="post"
                                                    className="mt-3 grid gap-2"
                                                >
                                                    {({
                                                        errors,
                                                        processing,
                                                    }) => (
                                                        <>
                                                            <InputError
                                                                id={`task-complete-error-${task.id}`}
                                                                role="alert"
                                                                message={
                                                                    errors.column_id
                                                                }
                                                            />
                                                            <Button
                                                                type="submit"
                                                                disabled={
                                                                    processing
                                                                }
                                                                aria-invalid={Boolean(
                                                                    errors.column_id,
                                                                )}
                                                                aria-describedby={
                                                                    errors.column_id
                                                                        ? `task-complete-error-${task.id}`
                                                                        : undefined
                                                                }
                                                            >
                                                                Completar tarea
                                                            </Button>
                                                        </>
                                                    )}
                                                </Form>
                                            ) : null}
                                        </article>
                                    ))
                                ) : (
                                    <div className="flex flex-1 flex-col items-center justify-center rounded-lg border border-dashed bg-background/60 p-5 text-center text-muted-foreground">
                                        <CircleDashed
                                            aria-hidden="true"
                                            className="mb-3 size-6"
                                        />
                                        <p className="text-sm">Sin tareas</p>
                                    </div>
                                )}
                            </div>

                            {canCreateTask &&
                            taskStoreUrl &&
                            column.category !== 'done' ? (
                                <details className="rounded-lg border bg-background p-3">
                                    <summary className="flex cursor-pointer list-none items-center gap-2 rounded-sm text-sm font-medium focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
                                        <Plus
                                            aria-hidden="true"
                                            className="size-4"
                                        />
                                        Crear tarea
                                    </summary>
                                    <Form
                                        action={taskStoreUrl}
                                        method="post"
                                        className="mt-3 grid gap-3"
                                        resetOnSuccess
                                    >
                                        {({ errors, processing }) => (
                                            <>
                                                <input
                                                    type="hidden"
                                                    name="board_id"
                                                    value={board.id}
                                                />
                                                <input
                                                    type="hidden"
                                                    name="column_id"
                                                    value={column.id}
                                                />
                                                <InputError
                                                    id={`task-column-error-${column.id}`}
                                                    role="alert"
                                                    message={errors.column_id}
                                                />
                                                <div className="grid gap-2">
                                                    <Label
                                                        htmlFor={`task-title-${column.id}`}
                                                    >
                                                        Título
                                                    </Label>
                                                    <Input
                                                        id={`task-title-${column.id}`}
                                                        name="title"
                                                        maxLength={160}
                                                        required
                                                        aria-invalid={Boolean(
                                                            errors.title,
                                                        )}
                                                        aria-describedby={
                                                            errors.title
                                                                ? `task-title-error-${column.id}`
                                                                : undefined
                                                        }
                                                    />
                                                    <InputError
                                                        id={`task-title-error-${column.id}`}
                                                        message={errors.title}
                                                    />
                                                </div>
                                                <div className="grid gap-2">
                                                    <Label
                                                        htmlFor={`task-description-${column.id}`}
                                                    >
                                                        Descripción (opcional)
                                                    </Label>
                                                    <textarea
                                                        id={`task-description-${column.id}`}
                                                        name="description"
                                                        maxLength={5000}
                                                        rows={3}
                                                        aria-invalid={Boolean(
                                                            errors.description,
                                                        )}
                                                        aria-describedby={
                                                            errors.description
                                                                ? `task-description-error-${column.id}`
                                                                : undefined
                                                        }
                                                        className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                                    />
                                                    <InputError
                                                        id={`task-description-error-${column.id}`}
                                                        message={
                                                            errors.description
                                                        }
                                                    />
                                                </div>
                                                <Button
                                                    type="submit"
                                                    disabled={processing}
                                                >
                                                    Crear tarea
                                                </Button>
                                            </>
                                        )}
                                    </Form>
                                </details>
                            ) : null}
                        </article>
                    ))}
                </section>
            </div>
        </>
    );
}

ProjectShow.layout = (
    props: Props & { currentWorkspace?: { slug: string } | null },
) => ({
    breadcrumbs: props.currentWorkspace
        ? [
              {
                  title: 'Proyectos',
                  href: index(props.currentWorkspace.slug),
              },
              {
                  title: props.project.name,
                  href: show([props.currentWorkspace.slug, props.project.slug]),
              },
          ]
        : [],
});
