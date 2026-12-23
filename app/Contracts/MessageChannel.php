<?php

namespace App\Contracts;

/**
 * Por onde a mensagem sai. Para enviar de verdade (uma API de WhatsApp, por exemplo), basta criar outra classe com este
 * contrato e trocar a ligação em AppServiceProvider. Se o envio falhar, lance uma exceção: a fila tenta de novo.
 */
interface MessageChannel
{
    /** @param  string  $phone  só dígitos, com DDD */
    public function send(string $phone, string $body): void;
}
