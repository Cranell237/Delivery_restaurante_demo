<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tareas programadas: las ejecuta el contenedor "scheduler" (schedule:work).
*/

// RF-AUTO-01 / HU-08: rechazo automático de pedidos pendientes vencidos.
Schedule::command('orders:auto-reject')
    ->everyMinute()
    ->withoutOverlapping();
