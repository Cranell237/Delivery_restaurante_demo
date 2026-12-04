<?php

namespace Tests\Feature\Domain;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Grafo de la máquina de estados del pedido (RN-10, RN-11).
 */
class OrderStatusTest extends TestCase
{
    #[DataProvider('validTransitions')]
    public function test_valid_transitions(OrderStatus $from, OrderStatus $to, ?OrderType $type): void
    {
        $this->assertTrue($from->canTransitionTo($to, $type));
    }

    public static function validTransitions(): array
    {
        return [
            'pendiente → aceptado' => [OrderStatus::Pending, OrderStatus::Accepted, null],
            'pendiente → rechazado' => [OrderStatus::Pending, OrderStatus::Rejected, null],
            'pendiente → cancelado' => [OrderStatus::Pending, OrderStatus::Cancelled, null],
            'aceptado → en preparación' => [OrderStatus::Accepted, OrderStatus::Preparing, null],
            'aceptado → cancelado' => [OrderStatus::Accepted, OrderStatus::Cancelled, null],
            'en preparación → listo' => [OrderStatus::Preparing, OrderStatus::Ready, null],
            'listo → en camino (entrega)' => [OrderStatus::Ready, OrderStatus::OnTheWay, OrderType::Delivery],
            'listo → entregado (retiro)' => [OrderStatus::Ready, OrderStatus::Delivered, OrderType::Pickup],
            'en camino → entregado' => [OrderStatus::OnTheWay, OrderStatus::Delivered, null],
            'en camino → fallido' => [OrderStatus::OnTheWay, OrderStatus::Failed, null],
        ];
    }

    #[DataProvider('invalidTransitions')]
    public function test_invalid_transitions(OrderStatus $from, OrderStatus $to, ?OrderType $type): void
    {
        $this->assertFalse($from->canTransitionTo($to, $type));
    }

    public static function invalidTransitions(): array
    {
        return [
            'pendiente → listo (salta pasos)' => [OrderStatus::Pending, OrderStatus::Ready, null],
            'en preparación → cancelado' => [OrderStatus::Preparing, OrderStatus::Cancelled, null],
            'listo → en camino (retiro)' => [OrderStatus::Ready, OrderStatus::OnTheWay, OrderType::Pickup],
            'listo → entregado (entrega)' => [OrderStatus::Ready, OrderStatus::Delivered, OrderType::Delivery],
            'aceptado → pendiente (retrocede)' => [OrderStatus::Accepted, OrderStatus::Pending, null],
            'entregado → cancelado' => [OrderStatus::Delivered, OrderStatus::Cancelled, null],
            'cancelado → pendiente' => [OrderStatus::Cancelled, OrderStatus::Pending, null],
        ];
    }

    /**
     * RN-11: de un estado final no se sale.
     */
    public function test_final_statuses_have_no_transitions(): void
    {
        foreach (OrderStatus::cases() as $status) {
            if ($status->isFinal()) {
                $this->assertSame([], $status->allowedTransitions(), $status->value);
            }
        }

        $this->assertSame(
            [OrderStatus::Delivered, OrderStatus::Rejected, OrderStatus::Cancelled, OrderStatus::Failed],
            array_values(array_filter(OrderStatus::cases(), fn ($s) => $s->isFinal())),
        );
    }

    public function test_every_status_has_label_and_color(): void
    {
        foreach (OrderStatus::cases() as $status) {
            $this->assertNotSame('', $status->label());
            $this->assertStringStartsWith('bg-', $status->color());
        }

        $this->assertSame('En preparación', OrderStatus::Preparing->label());
    }

    public function test_timestamp_columns(): void
    {
        $this->assertSame('accepted_at', OrderStatus::Accepted->timestampColumn());
        $this->assertSame('dispatched_at', OrderStatus::OnTheWay->timestampColumn());
        $this->assertNull(OrderStatus::Preparing->timestampColumn());
    }
}
