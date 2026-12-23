<?php

it('responde na rota de saúde, usada pelo servidor para saber se o sistema está de pé', function () {
    $this->get('/up')->assertOk();
});
