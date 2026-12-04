// Livewire 4 incluye Alpine.js: se importan ambos desde un único archivo
// para evitar dos instancias de Alpine (error "multiple instances of Alpine").
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm.js';

window.Alpine = Alpine; // disponible para x-data, x-show, etc. en las vistas Blade

Livewire.start(); // arranca Livewire (y con él Alpine)
