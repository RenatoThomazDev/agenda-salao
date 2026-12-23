<?php

return [
    // Liga a recriação diária dos dados fictícios, que apaga todos os agendamentos. Também mostra o usuário abaixo na
    // tela de login e esconde parte dos celulares no painel. Num salão de verdade, fica desligado.
    'enabled' => (bool) env('DEMO_MODE', false),

    // Público de propósito: é o acesso de quem visita a demonstração.
    'email' => 'demo@studiolume.test',
    'password' => 'demonstracao',
];
