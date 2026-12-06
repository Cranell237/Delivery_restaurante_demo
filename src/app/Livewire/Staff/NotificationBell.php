<?php

namespace App\Livewire\Staff;

use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * RF-NOT-02 / RF-NOT-04: campana con los pedidos nuevos no leídos del usuario.
 */
class NotificationBell extends Component
{
    public const LIMIT = 8;

    /**
     * Marca como leída y abre el pedido en el panel del tablero.
     */
    public function open(string $id): void
    {
        $notification = auth()->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $this->redirectRoute('orders.board', ['order' => $notification->data['order_id'] ?? null]);
    }

    public function readAll(): void
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);
    }

    public function render(): View
    {
        $user = auth()->user();

        return view('livewire.staff.notification-bell', [
            'unread' => $user->unreadNotifications()->count(),
            'items' => $user->unreadNotifications()->latest()->limit(self::LIMIT)->get(),
            'pollSeconds' => config('delivery.polling.board_seconds') * 3,
        ]);
    }
}
