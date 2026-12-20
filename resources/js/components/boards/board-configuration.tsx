import { Form } from '@inertiajs/react';
import { Settings2 } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, store, update } from '@/routes/board-columns';
import type { BoardColumn } from '@/types/projects';

const categoryLabels: Record<BoardColumn['category'], string> = {
    backlog: 'Backlog',
    todo: 'Pendiente',
    in_progress: 'En progreso',
    review: 'En revisión',
    done: 'Terminado',
    cancelled: 'Cancelado',
};

const categories = Object.keys(categoryLabels) as BoardColumn['category'][];

type View =
    | { kind: 'list' }
    | { kind: 'edit'; columnId: number }
    | { kind: 'delete'; columnId: number }
    | { kind: 'add' };

type Props = {
    currentWorkspace: string;
    project: string;
    columns: BoardColumn[];
};

export default function BoardConfiguration({
    currentWorkspace,
    project,
    columns,
}: Props) {
    const [open, setOpen] = useState(false);
    const [view, setView] = useState<View>({ kind: 'list' });

    const handleOpenChange = (nextOpen: boolean) => {
        setOpen(nextOpen);

        if (!nextOpen) {
            setView({ kind: 'list' });
        }
    };

    const routeArgs = {
        current_workspace: currentWorkspace,
        project,
    };

    const activeColumn =
        view.kind === 'edit' || view.kind === 'delete'
            ? (columns.find((column) => column.id === view.columnId) ?? null)
            : null;
    const showingList = view.kind === 'list' || !activeColumn;

    return (
        <Dialog open={open} onOpenChange={handleOpenChange}>
            <DialogTrigger asChild>
                <Button type="button" variant="outline">
                    <Settings2 aria-hidden="true" />
                    Configurar tablero
                </Button>
            </DialogTrigger>
            <DialogContent>
                {showingList ? (
                    <>
                        <DialogHeader>
                            <DialogTitle>Configurar tablero</DialogTitle>
                            <DialogDescription>
                                Renombra columnas, ajusta sus límites WIP, añade
                                columnas nuevas o elimina columnas vacías.
                            </DialogDescription>
                        </DialogHeader>

                        <ul className="grid max-h-80 gap-3 overflow-y-auto pr-1">
                            {columns.map((column) => (
                                <li
                                    key={column.id}
                                    className="flex items-center justify-between gap-3 rounded-lg border p-3"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate font-medium">
                                            {column.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {categoryLabels[column.category]} ·{' '}
                                            {column.wipLimit !== null
                                                ? `Límite WIP: ${column.wipLimit}`
                                                : 'Sin límite WIP'}
                                        </p>
                                    </div>
                                    <div className="flex shrink-0 gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            aria-label={`Editar columna: ${column.name}`}
                                            onClick={() =>
                                                setView({
                                                    kind: 'edit',
                                                    columnId: column.id,
                                                })
                                            }
                                        >
                                            Editar
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            aria-label={`Eliminar columna: ${column.name}`}
                                            onClick={() =>
                                                setView({
                                                    kind: 'delete',
                                                    columnId: column.id,
                                                })
                                            }
                                        >
                                            Eliminar
                                        </Button>
                                    </div>
                                </li>
                            ))}
                        </ul>

                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button type="button" variant="secondary">
                                    Cerrar
                                </Button>
                            </DialogClose>
                            <Button
                                type="button"
                                onClick={() => setView({ kind: 'add' })}
                            >
                                Añadir columna
                            </Button>
                        </DialogFooter>
                    </>
                ) : null}

                {view.kind === 'edit' && activeColumn ? (
                    <Form
                        key={`column-edit-${activeColumn.id}`}
                        {...update.form.put({
                            ...routeArgs,
                            column: activeColumn.id,
                        })}
                        className="space-y-6"
                        onSuccess={() => setView({ kind: 'list' })}
                    >
                        {({ errors, processing }) => (
                            <>
                                <DialogHeader>
                                    <DialogTitle>Editar columna</DialogTitle>
                                    <DialogDescription>
                                        {`Cambia el nombre o el límite WIP de “${activeColumn.name}”.`}
                                    </DialogDescription>
                                </DialogHeader>

                                <div className="grid gap-4">
                                    <div className="grid gap-2">
                                        <Label
                                            htmlFor={`column-edit-name-${activeColumn.id}`}
                                        >
                                            Nombre
                                        </Label>
                                        <Input
                                            id={`column-edit-name-${activeColumn.id}`}
                                            name="name"
                                            defaultValue={activeColumn.name}
                                            maxLength={100}
                                            required
                                            autoFocus
                                            aria-invalid={Boolean(errors.name)}
                                            aria-describedby={
                                                errors.name
                                                    ? `column-edit-name-error-${activeColumn.id}`
                                                    : undefined
                                            }
                                        />
                                        <InputError
                                            id={`column-edit-name-error-${activeColumn.id}`}
                                            role="alert"
                                            message={errors.name}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label
                                            htmlFor={`column-edit-wip-${activeColumn.id}`}
                                        >
                                            Límite WIP (opcional)
                                        </Label>
                                        <Input
                                            id={`column-edit-wip-${activeColumn.id}`}
                                            name="wip_limit"
                                            type="number"
                                            min={1}
                                            max={65535}
                                            defaultValue={
                                                activeColumn.wipLimit ?? ''
                                            }
                                            aria-invalid={Boolean(
                                                errors.wip_limit,
                                            )}
                                            aria-describedby={`column-edit-wip-hint-${activeColumn.id}`}
                                        />
                                        <p
                                            id={`column-edit-wip-hint-${activeColumn.id}`}
                                            className="text-xs text-muted-foreground"
                                        >
                                            Deja el campo vacío para no aplicar
                                            límite.
                                        </p>
                                        <InputError
                                            id={`column-edit-wip-error-${activeColumn.id}`}
                                            role="alert"
                                            message={errors.wip_limit}
                                        />
                                    </div>
                                </div>

                                <DialogFooter className="gap-2">
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        disabled={processing}
                                        onClick={() =>
                                            setView({ kind: 'list' })
                                        }
                                    >
                                        Cancelar
                                    </Button>
                                    <Button type="submit" disabled={processing}>
                                        {processing
                                            ? 'Guardando…'
                                            : 'Guardar cambios'}
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                ) : null}

                {view.kind === 'delete' && activeColumn ? (
                    <Form
                        key={`column-delete-${activeColumn.id}`}
                        {...destroy.form.delete({
                            ...routeArgs,
                            column: activeColumn.id,
                        })}
                        className="space-y-6"
                        onSuccess={() => setView({ kind: 'list' })}
                    >
                        {({ errors, processing }) => (
                            <>
                                <DialogHeader>
                                    <DialogTitle>
                                        ¿Eliminar esta columna?
                                    </DialogTitle>
                                    <DialogDescription>
                                        {`“${activeColumn.name}” se eliminará del tablero. Solo se pueden eliminar columnas sin tareas y el tablero debe conservar al menos una columna de categoría Terminado.`}
                                    </DialogDescription>
                                </DialogHeader>

                                <InputError
                                    id={`column-delete-error-${activeColumn.id}`}
                                    role="alert"
                                    message={errors.column}
                                />

                                <DialogFooter className="gap-2">
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        disabled={processing}
                                        onClick={() =>
                                            setView({ kind: 'list' })
                                        }
                                    >
                                        Cancelar
                                    </Button>
                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        disabled={processing}
                                    >
                                        {processing
                                            ? 'Eliminando…'
                                            : 'Eliminar columna'}
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                ) : null}

                {view.kind === 'add' ? (
                    <Form
                        {...store.form.post(routeArgs)}
                        className="space-y-6"
                        onSuccess={() => setView({ kind: 'list' })}
                    >
                        {({ errors, processing }) => (
                            <>
                                <DialogHeader>
                                    <DialogTitle>Añadir columna</DialogTitle>
                                    <DialogDescription>
                                        La nueva columna se añade al final del
                                        tablero.
                                    </DialogDescription>
                                </DialogHeader>

                                <div className="grid gap-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="column-add-name">
                                            Nombre
                                        </Label>
                                        <Input
                                            id="column-add-name"
                                            name="name"
                                            maxLength={100}
                                            required
                                            autoFocus
                                            aria-invalid={Boolean(errors.name)}
                                            aria-describedby={
                                                errors.name
                                                    ? 'column-add-name-error'
                                                    : undefined
                                            }
                                        />
                                        <InputError
                                            id="column-add-name-error"
                                            role="alert"
                                            message={errors.name}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="column-add-category">
                                            Categoría
                                        </Label>
                                        <select
                                            id="column-add-category"
                                            name="category"
                                            defaultValue="todo"
                                            aria-invalid={Boolean(
                                                errors.category,
                                            )}
                                            aria-describedby={
                                                errors.category
                                                    ? 'column-add-category-error'
                                                    : undefined
                                            }
                                            className="rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                        >
                                            {categories.map((category) => (
                                                <option
                                                    key={category}
                                                    value={category}
                                                >
                                                    {categoryLabels[category]}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            id="column-add-category-error"
                                            role="alert"
                                            message={errors.category}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="column-add-wip">
                                            Límite WIP (opcional)
                                        </Label>
                                        <Input
                                            id="column-add-wip"
                                            name="wip_limit"
                                            type="number"
                                            min={1}
                                            max={65535}
                                            aria-invalid={Boolean(
                                                errors.wip_limit,
                                            )}
                                            aria-describedby="column-add-wip-hint"
                                        />
                                        <p
                                            id="column-add-wip-hint"
                                            className="text-xs text-muted-foreground"
                                        >
                                            Deja el campo vacío para no aplicar
                                            límite.
                                        </p>
                                        <InputError
                                            id="column-add-wip-error"
                                            role="alert"
                                            message={errors.wip_limit}
                                        />
                                    </div>
                                </div>

                                <DialogFooter className="gap-2">
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        disabled={processing}
                                        onClick={() =>
                                            setView({ kind: 'list' })
                                        }
                                    >
                                        Cancelar
                                    </Button>
                                    <Button type="submit" disabled={processing}>
                                        {processing
                                            ? 'Creando…'
                                            : 'Crear columna'}
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                ) : null}
            </DialogContent>
        </Dialog>
    );
}
