# Incremento: gamificación personal (XP, racha y logros)

Implementar la gamificación mínima aprobada para cada usuario: XP por minutos confirmados de sesiones de enfoque completadas, racha diaria de días consecutivos con al menos una sesión completada, catálogo fijo de logros y resumen privado en el dashboard.

Rama: `feature/gamification` (desde `main` 7e316c8) | Estrategia de entrega: `ask-on-risk` (pronóstico >400 líneas autoradas; commits por unidad en la rama, pedir estrategia antes de PR) | Runner: Pest con SQLite en memoria (`php artisan test`).

## Specs

- **S1 — XP.** Texto del alcance autorizado: "1 XP por minuto confirmado de sesiones `completed` únicamente". Solo cuentan sesiones de enfoque con estado `completed` del usuario; sesiones `running`, `paused` e `interrupted` no otorgan XP. Los minutos confirmados son la suma de los segundos confirmados de los intervalos (sin pausas ni tiempo no confirmado) de todas las sesiones completadas, dividida por 60 con truncamiento hacia abajo (`intdiv(totalSeconds, 60)`). Supuesto marcado: el redondeo se aplica sobre el total acumulado, no por sesión.
- **S2 — Racha diaria.** Texto del alcance autorizado: "racha diaria basada en días consecutivos con ≥1 sesión completada". Cada sesión completada se atribuye al día calendario de `ended_at` (o `started_at` si faltara) en la zona horaria de la aplicación (`UTC`). La racha actual cuenta días consecutivos con al menos una sesión completada: sigue viva si el último día con actividad es hoy o ayer, y vale 0 si el último día es anterior a ayer. Varias sesiones el mismo día cuentan como un solo día. Supuestos marcados: día calendario en UTC y gracia de "ayer" para la racha actual.
- **S3 — Catálogo fijo de logros.** Texto del alcance autorizado: "catálogo fijo de logros (primera sesión, 10 sesiones, 1000 minutos confirmados, racha de 3 días)". Claves estables en inglés: `first_session` (≥1 sesión completada), `ten_sessions` (≥10 sesiones completadas), `thousand_minutes` (≥1000 XP/minutos confirmados), `three_day_streak` (racha histórica máxima ≥3 días). Los logros desbloqueados se persisten en `user_achievements` con `unlocked_at` y restricción única `(user_id, achievement)`, y nunca se revocan aunque la racha actual se corte. Nombres y descripciones visibles en español.
- **S4 — Resumen privado en el dashboard.** Texto del alcance autorizado: "resumen en el dashboard; privado por usuario". El dashboard expone la prop Inertia `gamification` del usuario autenticado con `xp`, `completedSessions`, `currentStreakDays` y `achievements` (lista en orden fijo del catálogo: `key`, `name`, `description`, `unlocked`, `unlockedAt`). Nunca incluye datos de otros usuarios ni requiere parámetros adicionales; funciona en cualquier espacio de trabajo del usuario.
- **S5 — Registro y reconciliación de logros.** Al completar una sesión mediante el flujo de cierre existente (`CloseFocusSession` con resultado `completed`), la evaluación de logros se ejecuta dentro de la transacción de cierre. La carga del dashboard también reconcilia logros faltantes de sesiones completadas históricas. Ambas rutas son idempotentes gracias a la restricción única y no duplican filas ni sobrescriben `unlocked_at`.
- **S6 — Interfaz.** El dashboard muestra una sección "Progreso" con XP, racha actual, sesiones completadas y el catálogo de logros con estado desbloqueado/bloqueado en español, accesible y sin romper los flujos existentes de enfoque e invitaciones.
- **S7 — Documentación.** Actualizar `README.md` (gamificación implementada), agregar ADR `docs/decisions/0002-gamificacion.md` con decisiones y supuestos, y cerrar este tracker con evidencia.

## Fuera de alcance

- Ranking, comparación entre usuarios, XP por tareas o por cualquier otra acción.
- Notificaciones de logros, animaciones, rachas máximas visibles o recompensas canjeables.
- Endpoints públicos de gamificación o exposición de datos de otros usuarios.
- Cambios en las reglas de sesiones de enfoque (objetivo, heartbeat, cierre).

## Tasks

- [x] **GM-01** — Backend de gamificación: migración `user_achievements`, modelo, enum `Achievement`, cálculo de XP/racha, sincronización de logros en `CloseFocusSession` y prop `gamification` en `DashboardController`. Pruebas Feature (S1-S5). Ruta: inline. Commit `556b322`.
- [x] **GM-02** — Interfaz del dashboard: tipos TS y sección "Progreso" con logros (S6). Ruta: inline. Commit `998e59b`.
- [x] **GM-03** — Documentación (`README.md`, ADR 0002), verificación completa y cierre del tracker (S7). Ruta: inline. Commit de documentación en esta rama.

## Log

- **L1** — Usuario: "gamificacion + configuracion de tableros"
- **L2** — Usuario eligió: "Configuración de tableros primero" y luego de probar el tablero indicó: "cierra el server y continua con los demas puntos". Se retoma la gamificación con el alcance mínimo propuesto previamente.
- **L3** — Supuestos registrados antes de implementar: XP = `intdiv(segundos confirmados totales de sesiones completed, 60)`; día calendario en `UTC` según `ended_at`/`started_at`; racha actual viva si el último día con sesión completada es hoy o ayer; logro de racha de 3 días evaluado sobre la racha histórica máxima; logros persistidos y nunca revocados. Rama `feature/gamification` creada desde `main` (`7e316c8`), separada de `feature/board-configuration`.
- **L4** — RED observado: `tests/Feature/Gamification/GamificationTest.php` falló inicialmente por tabla `user_achievements` inexistente y por fixture inválido de sesiones activas concurrentes; se corrigió el fixture. GREEN: 6 pruebas, 194 aserciones. Cobertura S1-S5: XP truncado sobre total acumulado e ignorando `running`/`paused`/`interrupted`, aislamiento entre usuarios, racha con gracia de ayer y cortes, logros únicos persistentes que no se revocan, desbloqueo atómico al completar sesión y reconciliación histórica en dashboard.
- **L5** — Verificación completa (rama `feature/gamification`): `php artisan test` → 182 passed, 1047 assertions; `pint --test` → pass; `npm run types:check` → pass; `npm run build` → pass; `vp check` sobre archivos tocados → pass. PHPStan mantiene los 9 errores preexistentes de `main` (ninguno en archivos de gamificación). Pruebas existentes de dashboard y cierre de enfoque siguen pasando sin cambios de comportamiento no solicitados.
- **L6** — RDD `gentle-ai review assess` commit `556b322` vs `7e316c8`: `risk: medium`, `review_due: false` (`under_budget`). Evaluación final del slice `7e316c8..e41a426` (14 paths, 730 líneas cambiadas): `risk: medium`, `review_due: false` (`under_budget`). Sin revisión nativa iniciada. Entrega pendiente: no se hace push ni PR sin pedido explícito del usuario.
