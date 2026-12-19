# 0002 — Gamificación personal mínima

## Estado

Aceptado para el incremento mínimo de gamificación. Las reglas pueden ampliarse en incrementos posteriores.

## Decisión

Cada usuario tiene un resumen privado de gamificación visible en el dashboard:

1. **XP**: 1 XP por minuto confirmado de sesiones de enfoque con estado `completed`. Los segundos confirmados de los intervalos de todas las sesiones completadas se suman y se dividen por 60 con truncamiento hacia abajo (`intdiv(totalSeconds, 60)`). Las sesiones `running`, `paused` e `interrupted` no otorgan XP.
2. **Racha diaria**: días calendario consecutivos con al menos una sesión completada. Cada sesión se atribuye al día de `ended_at` (o `started_at` si faltara) en la zona horaria de la aplicación (`UTC`). La racha actual sigue viva si el último día con actividad es hoy o ayer; si es anterior a ayer, vale 0. Varias sesiones el mismo día cuentan como un solo día.
3. **Logros fijos**:
    - `first_session`: primera sesión completada;
    - `ten_sessions`: 10 sesiones completadas;
    - `thousand_minutes`: 1000 minutos confirmados acumulados;
    - `three_day_streak`: racha histórica máxima de al menos 3 días.
4. Los logros desbloqueados se persisten en `user_achievements` con `unlocked_at` y restricción única `(user_id, achievement)`. Nunca se revocan aunque la racha actual se corte. La evaluación corre dentro de la transacción que completa la sesión y también se reconcilia de forma idempotente al cargar el dashboard para sesiones históricas.

## Motivo

Este mínimo entrega valor visible sobre datos ya verificados por el servidor (sesiones completadas) sin introducir puntajes por acciones no verificadas ni ranking social. Los supuestos de redondeo sobre el total acumulado, día calendario en UTC y gracia de "ayer" para la racha actual quedan documentados para revisarlos cuando se definan reglas más completas de gamificación. Los datos son privados por usuario y no se exponen endpoints adicionales.
