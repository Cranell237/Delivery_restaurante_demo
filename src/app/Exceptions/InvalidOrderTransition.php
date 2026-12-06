<?php

namespace App\Exceptions;

use App\Enums\OrderStatus;
use DomainException;

/**
 * RN-10: cualquier transición fuera del grafo de estados es un error de dominio.
 */
class InvalidOrderTransition extends DomainException
{
    public static function between(OrderStatus $from, OrderStatus $to): self
    {
        return new self(__('Un pedido :from no puede pasar a :to.', [
            'from' => mb_strtolower($from->label()),
            'to' => mb_strtolower($to->label()),
        ]));
    }

    public static function because(string $message): self
    {
        return new self($message);
    }
}
