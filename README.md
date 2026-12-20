# CoffeeFlow

CoffeeFlow combina sesiones de enfoque, gestión de proyectos y progreso personal para equipos de software. La aplicación usa Laravel 13, React 19, TypeScript e Inertia.js.

## Estado actual

Este repositorio incluye:

- autenticación con Laravel Fortify;
- espacios de trabajo personales y de equipo;
- membresías con roles `owner`, `admin`, `manager`, `member` y `guest`;
- invitaciones, cambio de espacio y autorización mediante Policies;
- creación atómica del usuario, su espacio personal y la membresía propietaria.
- proyectos Kanban con creación autorizada, listado paginado y aislamiento por espacio;
- tablero inicial creado atómicamente con columnas de estado estables;
- configuración del tablero por `manager` o superiores: renombrar columnas, definir o limpiar límites WIP, añadir columnas con las categorías existentes y eliminar columnas vacías conservando al menos una columna `done`;
- tareas con creación, movimiento entre columnas con límite WIP, edición, archivo y finalización explícita;
- sesiones de enfoque con inicio, pausa, reanudación, confirmación por heartbeat, finalización e interrupción con tiempo verificado en el servidor;
- gamificación personal con XP por minuto confirmado de sesiones completadas, racha diaria de días consecutivos con al menos una sesión completada y catálogo fijo de logros visible en el dashboard.

La política inicial permite ver proyectos a cualquier miembro del espacio y crearlos o editar sus tableros a los roles `owner`, `admin` y `manager`. Los permisos específicos por proyecto se incorporarán cuando exista colaboración a ese nivel.

## Desarrollo local

Requisitos: PHP 8.3 o posterior, Composer, Node.js y PostgreSQL. Copia `.env.example` a `.env`, configura la conexión y ejecuta:

```bash
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed
npm install
npm run dev
```

La cuenta creada por el seeder es `test@example.com` y su contraseña de desarrollo es `password`.

## Verificación

```bash
composer test
npm run check
npm run types:check
npm run build
```

Las pruebas usan SQLite en memoria para aislar cada caso. Las restricciones específicas de PostgreSQL (como los índices únicos parciales de las sesiones de enfoque) deberán cubrirse además con pruebas de integración.
