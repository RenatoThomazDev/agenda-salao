<?php

return [
    // Para o painel aberto a qualquer visitante. Recria os dados fictícios de hora em hora, apagando todos os
    // agendamentos, mostra o usuário abaixo na tela de login, esconde parte dos celulares e não deixa mudar os nomes que
    // aparecem na página pública. Num salão de verdade, fica desligado.
    'enabled' => (bool) env('DEMO_MODE', false),

    // Público de propósito: é o acesso de quem visita a demonstração.
    'email' => 'demo@studiolume.test',
    'password' => 'demonstracao',

    // Para onde leva o "Voltar ao portfólio".
    'portfolio' => env('PORTFOLIO_URL', 'https://renatothomaz.dev.br'),
];
