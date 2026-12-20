# Incremento: configuración de tableros Kanban

Permitir que los roles `manager` o superiores configuren el tablero predeterminado de un proyecto Kanban: renombrar columnas, definir o limpiar su límite WIP, añadir columnas con categorías existentes y eliminar columnas vacías sin romper las invariantes del tablero.

## Specs

- **S1 — Renombrar columnas.** Texto del alcance autorizado: "Renombrar columnas." Un `manager` o superior puede actualizar `name` de una columna del tablero predeterminado del proyecto; el resto de los campos no cambia salvo `wip_limit` (S2). `name` es obligatorio, texto y máximo 100 caracteres, con mensajes de validación en español. La categoría de la columna no se modifica mediante la edición.
- **S2 — Límite WIP.** Texto del alcance autorizado: "Definir/limpiar límite WIP por columna (entero positivo o sin límite)." `wip_limit` es opcional: entero positivo (`min:1`, `max:65535`) o `null` para limpiarlo. El límite persiste y se aplica con la lógica WIP existente de crear, mover y completar tareas.
- **S3 — Añadir columnas.** Texto del alcance autorizado: "Añadir y eliminar columnas usando las categorías existentes (`backlog`, `todo`, `in_progress`, `review`, `done`, `cancelled`)". Una columna nueva se agrega al final del tablero (`position = max + 1`), con `name` obligatorio (máx. 100), categoría obligatoria del enum `BoardColumnCategory` y `wip_limit` opcional según S2. Se admiten categorías repetidas y nunca se crea en una posición duplicada.
- **S4 — Eliminar columnas.** Texto del alcance autorizado: "manteniendo siempre al menos una columna `done`, y sin permitir borrar columnas con tareas." Eliminar una columna se rechaza con error de validación si contiene cualquier tarea (archivada inclusive) o si es la última columna con categoría `done` del tablero. Si se permite, la fila de la columna se elimina y las tareas existentes no se tocan; las posiciones restantes permanecen únicas y ordenadas.
- **S5 — Permisos y alcance.** Texto del alcance autorizado: "Permisos: mismos que editar proyecto (rol `manager` o superior)." Las tres operaciones exigen el permiso de actualizar proyecto (`ProjectPolicy::update`). Usuarios sin membresía o con rol inferior reciben 403. Una columna de otro proyecto, tablero o espacio de trabajo responde 404 sin efectos.
- **S6 — Interfaz.** Texto del alcance autorizado: "UI: panel/modal de configuración accesible desde el tablero." El tablero muestra el control "Configurar tablero" solo a quien tiene permiso. El modal permite renombrar, definir/limpiar WIP, añadir columnas (con categoría) y eliminar columnas con confirmación, mostrando errores en español y manteniendo los flujos existentes de tareas, movimiento, edición, archivo y enfoque.
- **S7 — Documentación.** Actualizar `README.md` (estado actual: tareas, tableros, enfoque ya implementados; gamificación pendiente) y el ADR 0001 (nombres y límites WIP configurables; reglas de transición siguen provisionales).

## Fuera de alcance

- Gamificación: XP, racha, logros y su UI quedan diferidos ("Configuración de tableros primero").
- Reordenar columnas, editar su categoría, múltiples tableros por proyecto o límites de columnas globales.
- Mover o archivar automáticamente tareas al eliminar una columna.
- Notificaciones, tiempo real y métricas.

## Tasks

- [x] **BC-01** — Backend de configuración de columnas: requests, acciones, controlador, rutas, prop `canConfigureBoard` y pruebas Feature (S1-S5). Ruta: inline. Commit: `918f542`.
- [x] **BC-02** — Interfaz de configuración: modal accesible e integración en el tablero (S6). Ruta: inline. Commit: `4648856`.
- [x] **BC-03** — Documentación (`README.md`, ADR 0001), verificación completa y cierre del tracker (S7). Ruta: inline. Commit: este commit de documentación.

## Log

- **L1** — Usuario: "gamificacion + configuracion de tableros"
- **L2** — Usuario eligió: "Configuración de tableros primero" tras confirmar el alcance mínimo propuesto para tableros (renombrar, límite WIP, añadir/eliminar con categorías y reglas de `done`/tareas, permisos `manager`+, modal accesible). Gamificación queda para un incremento posterior.
- **L3** — Entorno: PHP 8.5.12 vía mise (PHP 8.6 local no satisface el lockfile de `nette/*`), dependencias instaladas en `vendor/` y `node_modules/` (ignorados por git); `php artisan test` base: 176/176 (853 aserciones); `npm run build` genera Wayfinder y `public/build`.
- **L4** — BC-01 implementado con TDD: primero `tests/Feature/Boards/BoardColumnConfigurationTest.php` (9 pruebas) en rojo por rutas inexistentes; luego Form Requests (`UpdateBoardColumnRequest`, `StoreBoardColumnRequest`), acciones `CreateBoardColumn`/`UpdateBoardColumn`/`DeleteBoardColumn`, `BoardColumnController`, rutas `board-columns.*` y prop `canConfigureBoard`. Decisiones: columnas nuevas al final (`max+1`), eliminación bloqueada con cualquier tarea (archivada inclusive) o última `done`, edición no cambia categoría. Evidencia: 9/9 pruebas nuevas en verde; suite completa 185/185 (992 aserciones); Pint en verde; PHPStan sin errores en archivos nuevos (quedan 9 errores preexistentes en archivos no tocados). Evaluación RDD del commit `918f542`: riesgo `medium`, `review_due=false` (`under_budget`).
- **L5** — BC-02 implementado: `resources/js/components/boards/board-configuration.tsx` (modal con vistas lista/editar/eliminar/añadir, `Form` de Inertia y errores en español) integrado en `resources/js/pages/projects/show.tsx` condicionado a `canConfigureBoard`. Evidencia: `npm run types:check` y `npm run build` en verde; `vp check` en verde sobre los archivos tocados. Evaluación RDD acumulada desde `7e316c8` sobre commits `918f542`+`4648856`: riesgo `medium`, `review_due=false` (`under_budget`).
- **L6** — BC-03: `README.md` actualizado (tableros, tareas, enfoque implementados; gamificación pendiente; nota de PostgreSQL corregida) y ADR 0001 actualizado (nombres y WIP configurables; transición sigue provisional). Verificación final: `php artisan test` 185/185 (992 aserciones), `pint --test` en verde, `npm run types:check` en verde, `npm run build` en verde, `vp check` en verde sobre los archivos del incremento. `composer test` completo no queda en verde por 9 errores PHPStan preexistentes en archivos no tocados (`RecordFocusSessionHeartbeat`, `ArchiveTask`, `CompleteTask`, `TaskController::update`, `ActiveFocusSession`, `TaskFactory`); `npm run check` global reporta además problemas de formato preexistentes en `.atl/*`, `odd/tasks/kanban-tasks.md`, `odd/tasks/task-edit-archive.md` y `resources/js/components/tasks/task-card-actions.tsx`. Los campos preexistentes modificados en el worktree (`.atl/*`) no se incluyeron en los commits.
