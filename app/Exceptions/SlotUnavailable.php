<?php

namespace App\Exceptions;

use RuntimeException;

/** O horário pedido não está livre: alguém marcou antes, ou ele nunca foi oferecido. */
class SlotUnavailable extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Esse horário acabou de ser ocupado. Escolha outro.');
    }
}
