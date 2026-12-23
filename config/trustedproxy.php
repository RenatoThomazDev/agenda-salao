<?php

return [
    // Para quando outro servidor recebe o HTTPS e repassa o pedido, como no Render. Sem isso, os endereços sairiam com
    // http. "*" confia em quem conectar: só use onde ninguém alcança a aplicação sem passar por esse servidor.
    'proxies' => env('TRUSTED_PROXIES'),
];
