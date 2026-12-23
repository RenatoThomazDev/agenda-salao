<?php

namespace App\Services;

use App\Contracts\MessageChannel;

/** Não envia nada a ninguém: a mensagem só aparece na tela "Mensagens" do painel. */
class SimulatedChannel implements MessageChannel
{
    public function send(string $phone, string $body): void
    {
        //
    }
}
