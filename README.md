# Agenda de salão

[![Testes](https://github.com/RenatoThomazDev/agenda-salao/actions/workflows/testes.yml/badge.svg)](https://github.com/RenatoThomazDev/agenda-salao/actions/workflows/testes.yml)

Agendamento online para salão de beleza, em Laravel 12. A cliente escolhe os serviços e vê só os horários que cabem de verdade. O salão confirma os pedidos, cuida da equipe e das folgas, e os lembretes saem sozinhos na véspera.

**[Abrir a demonstração](https://agenda.renatothomaz.dev.br)** ou ir direto ao [painel do salão](https://agenda.renatothomaz.dev.br/painel), com o login já preenchido. A primeira abertura pode levar cerca de 1 minuto, porque a hospedagem gratuita desliga quando ninguém está usando. Os dados são recriados pelo menos uma vez por hora.

![A cliente escolhe corte e manicure, um dia, um horário livre e envia o pedido](docs/marcar.gif)

Projeto pessoal. O Studio Lume é um salão fictício, e todos os nomes e telefones são inventados.

## O que faz

**Para a cliente, sem cadastro nem senha**
- Escolhe um ou mais serviços, com quem quer ser atendida ou "quem estiver livre".
- Vê os horários livres calculados na hora.
- Recebe um link para ver, remarcar ou cancelar.

**Para o salão, com login**
- Agenda do dia por profissional, com a semana em volta e os pedidos a confirmar.
- Confirmar, cancelar, marcar como atendido ou falta.
- Cadastro de serviços, equipe, expediente e folgas.
- Lembrete na véspera, enviado pela fila.

![Agenda do dia no painel, com uma coluna por profissional](docs/agenda.png)

<details>
<summary>Mais telas: celular, tema escuro e expediente</summary>

![No celular: escolha do horário, agenda e mensagens no tema escuro](docs/celular.png)

![Cadastro do expediente, com dois períodos por dia](docs/expediente.png)

</details>

## Decisões que valem ser lidas

**Duas pessoas não marcam o mesmo horário.** Mostrar o horário como livre não garante nada: outra pessoa pode clicar no mesmo segundo. Por isso [BookAppointment](app/Actions/BookAppointment.php) trava a agenda e refaz a conta dentro da transação. [Um teste](tests/Feature/BookingRaceTest.php) põe seis processos disputando o mesmo horário, e só um consegue.

**A regra de horário livre fica em um lugar só.** [Availability](app/Services/Availability.php) calcula expediente, menos folgas, menos o que já está marcado, em passos de 15 minutos. A tela usa para mostrar, e a gravação usa de novo para conferir.

**O combinado não muda depois.** Cada agendamento guarda o preço e a duração do momento da marcação. Mudar a tabela de preços não altera quem já marcou.

**O salão não passa por cima de quem já marcou.** Uma [folga](app/Actions/BlockTime.php) ou um [expediente novo](app/Actions/SaveProfessional.php) que deixaria alguém sem atendimento não é gravado. O painel mostra quem está no caminho, com link para resolver.

**O painel não confirma o que ninguém viu.** Se a cliente remarcar enquanto a tela do salão está aberta, o clique em "Confirmar" é recusado, porque valia para o horário antigo.

**O lembrete não repete e não sai à toa.** O [job](app/Jobs/SendMessage.php) relê o agendamento antes de enviar: se foi remarcado ou cancelado, a mensagem é descartada. Se o envio falhar, tenta de novo com espera crescente.

## Tecnologias

PHP 8.4, Laravel 12, Blade, Alpine.js, Tailwind CSS 4, SQLite, Pest e Docker, com FrankenPHP na produção.

## Rodar

Só precisa do Docker.

```bash
cp .env.example .env
docker compose build app
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan migrate --seed --force
docker run --rm -u $(id -u):$(id -g) -e HOME=/tmp -v "$PWD":/app -w /app node:22-alpine sh -c "npm ci && npm run build"
docker compose up -d
```

O site abre em http://localhost:8020 e o painel em http://localhost:8020/painel, com o login de demonstração já preenchido.

- **Recriar os dados fictícios:** `docker compose exec app php artisan demo:reset`. Evite `migrate:fresh` com os containers no ar: ele esvazia o arquivo do SQLite que os outros processos estão usando, e o banco trava.
- **Usar de verdade:** troque para `DEMO_MODE=false`. Ligado, ele apaga e recria tudo de hora em hora, mostra a senha na tela de login e trava os nomes que aparecem na página pública.
- **Publicar:** o passo a passo para o Render (grátis, só para a demonstração) e para um servidor próprio está em [docs/publicar.md](docs/publicar.md).
- **Outro usuário no Linux:** se o seu não for o 1000, defina `HOST_UID` e `HOST_GID` no `.env`.

## Testes

```bash
docker compose run --rm app php artisan test
```

Usam um SQLite em memória e não mexem no banco local. O GitHub Actions roda os testes, o estilo do código e o build das telas a cada push na `main` e a cada pull request.

## Limites de hoje

- O envio do lembrete é simulado e aparece só no painel. Para usar um serviço real, basta outra classe com o contrato [MessageChannel](app/Contracts/MessageChannel.php).
- A trava foi testada em SQLite. O código usa `lockForUpdate`, que vale para MySQL e PostgreSQL, mas o teste de disputa ainda não rodou neles.
- Não há tela para criar usuários do painel nem backup automático do banco.

O que entrou no escopo e o que ficou para depois está em [PLANO.md](PLANO.md).

## Licença

[MIT](LICENSE).
