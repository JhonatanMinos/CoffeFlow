# ADR 0001: tablero Kanban inicial

## Estado

Provisional, hasta que se aprueben las reglas de transición entre columnas. Los nombres y límites WIP ya son configurables.

## Decisión

Cada proyecto Kanban nuevo crea atómicamente un tablero predeterminado con cuatro columnas:

1. `Pendiente` (`todo`)
2. `En progreso` (`in_progress`)
3. `En revisión` (`review`)
4. `Terminado` (`done`)

Las columnas comienzan sin límite WIP. Las categorías `backlog` y `cancelled` están disponibles en el modelo, pero no se crean inicialmente. Las migraciones generan la misma configuración para proyectos existentes.

Los roles `manager` o superiores pueden renombrar columnas, definir o limpiar su límite WIP, añadir columnas con cualquier categoría existente y eliminar columnas vacías. El tablero debe conservar siempre al menos una columna `done` y nunca se elimina una columna que tenga tareas.

## Motivo

Esta configuración permite entregar un recorrido Kanban mínimo sin inventar límites WIP ni reglas de transición. Los nombres y límites WIP son configurables por `manager` o superiores; las categorías internas permanecen estables para reglas de negocio y analítica.
