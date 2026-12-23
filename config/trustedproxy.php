<?php

return [
    // Para quando outro servidor recebe o HTTPS e repassa o pedido, como no Render. Sem isso, os endereços sairiam com
    // http. "*" confia em quem conectar: só use onde ninguém alcança a aplicação sem passar por esse servidor.
    'proxies' => env('TRUSTED_PROXIES'),

    // Cabeçalho em que esse servidor informa o IP de quem visita, para o limite de pedidos contar cada pessoa. Só vale
    // se ele sempre sobrescrever o que vier de fora: senão, bastaria inventar um IP para escapar do limite.
    'ip_header' => env('CLIENT_IP_HEADER'),
];
