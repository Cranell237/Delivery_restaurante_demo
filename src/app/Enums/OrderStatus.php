<?php

namespace App\Enums;

/**
 * Máquina de estados del pedido (RN-10, RN-11, RN-16).
 *
 * Aquí vive el grafo de transiciones; quién puede hacer cada una y el
 * guardado con lockForUpdate quedan en la acción TransitionOrder (Fase 8).
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case OnTheWay = 'on_the_way';
    case Delivered = 'delivered';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pendiente'),
            self::Accepted => __('Aceptado'),
            self::Preparing => __('En preparación'),
            self::Ready => __('Listo'),
            self::OnTheWay => __('En camino'),
            self::Delivered => __('Entregado'),
            self::Rejected => __('Rechazado'),
            self::Cancelled => __('Cancelado'),
            self::Failed => __('Fallido'),
        };
    }

    /**
     * Clases de Tailwind de la píldora de estado (paleta definida en CLAUDE.md).
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800',
            self::Accepted => 'bg-sky-100 text-sky-800',
            self::Preparing => 'bg-indigo-100 text-indigo-800',
            self::Ready => 'bg-violet-100 text-violet-800',
            self::OnTheWay => 'bg-blue-100 text-blue-800',
            self::Delivered => 'bg-green-100 text-green-800',
            self::Rejected => 'bg-red-100 text-red-800',
            self::Cancelled => 'bg-stone-200 text-stone-700',
            self::Failed => 'bg-rose-100 text-rose-800',
        };
    }

    /**
     * RN-11: de un estado final no se sale.
     */
    public function isFinal(): bool
    {
        return in_array($this, [self::Delivered, self::Rejected, self::Cancelled, self::Failed], true);
    }

    /**
     * Estados a los que se puede pasar (RN-10). Si se indica el tipo de
     * pedido, desde "listo" solo queda el camino que corresponde:
     * entrega → en camino; retiro → entregado.
     *
     * @return list<self>
     */
    public function allowedTransitions(?OrderType $type = null): array
    {
        return match ($this) {
            self::Pending => [self::Accepted, self::Rejected, self::Cancelled],
            self::Accepted => [self::Preparing, self::Cancelled],
            self::Preparing => [self::Ready],
            self::Ready => match ($type) {
                OrderType::Delivery => [self::OnTheWay],
                OrderType::Pickup => [self::Delivered],
                null => [self::OnTheWay, self::Delivered],
            },
            self::OnTheWay => [self::Delivered, self::Failed],
            default => [],
        };
    }

    public function canTransitionTo(self $to, ?OrderType $type = null): bool
    {
        return in_array($to, $this->allowedTransitions($type), true);
    }

    /**
     * Transiciones que exigen un motivo (RN-10).
     */
    public function requiresReason(): bool
    {
        return in_array($this, [self::Rejected, self::Cancelled, self::Failed], true);
    }

    /**
     * Columna de orders que se marca al llegar a este estado (RN-13).
     */
    public function timestampColumn(): ?string
    {
        return match ($this) {
            self::Accepted => 'accepted_at',
            self::Ready => 'ready_at',
            self::OnTheWay => 'dispatched_at',
            self::Delivered => 'delivered_at',
            self::Rejected, self::Cancelled, self::Failed => 'cancelled_at',
            default => null,
        };
    }

    /**
     * Estados "en curso" (no finales), útiles para el tablero.
     *
     * @return list<self>
     */
    public static function active(): array
    {
        return array_values(array_filter(self::cases(), fn (self $s) => ! $s->isFinal()));
    }
}
