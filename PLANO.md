# Agenda de salão em Laravel: plano

Projeto pessoal, público no GitHub, com demo online em `agenda.renatothomaz.dev.br`.
Salão fictício: Studio Lume, o mesmo da demo do portfólio. Tudo escrito do zero, sem código ou dado de empresa.

## O que mostra

- Regra de negócio de verdade: duração dos serviços, expediente de cada profissional, sem horário sobreposto.
- Laravel 12 com fila (lembrete), testes (Pest) e Docker.
- Um README que explica as decisões, para quem avalia o código.

## Versão 1 (o que entra)

**Lado da cliente (público, sem login)**
1. Escolhe um ou mais serviços (preço e duração).
2. Escolhe a profissional ou "quem estiver livre".
3. Vê só os horários livres de verdade, calculados pela agenda.
4. Informa nome e celular e confirma.
5. Recebe um link para ver, remarcar ou cancelar o horário (sem senha, link com código secreto).

**Lado do salão (com login)**
1. Agenda do dia e da semana, por profissional.
2. Confirmar, marcar como atendido, faltou ou cancelado.
3. Cadastro de serviços, profissionais e horário de trabalho de cada uma, com folgas e bloqueios.

**Lembrete**
- Um dia antes, um job na fila gera a mensagem de lembrete.
- Na demo, o envio é simulado: a mensagem aparece numa tela "Mensagens enviadas". O código fica pronto para trocar por uma API real de WhatsApp.

## Fica para depois

Pagamento antecipado, vários salões no mesmo sistema, app de celular, relatórios.

## Tabelas

| Tabela | Campos principais |
|---|---|
| services | nome, duração (min), preço, preço "a partir de" |
| professionals | nome, serviços que faz |
| work_hours | profissional, dia da semana, início, fim |
| time_off | profissional, início, fim, motivo |
| appointments | cliente, celular, profissional, início, fim, status, token |
| appointment_service | agendamento, serviço, preço e duração no momento da marcação |
| messages | agendamento, tipo, texto, enviado em (a "caixa" simulada) |

## Regra central

Horários livres = expediente da profissional, menos folgas e bloqueios, menos agendamentos ativos, em passos de 15 min, e cabendo a duração total dos serviços escolhidos.
Ao gravar, a checagem é refeita dentro de uma transação com trava, para duas pessoas não pegarem o mesmo horário ao mesmo tempo.

## Stack

- Laravel 12, PHP 8.4 (a trava de escrita do SQLite depende dele), Blade + Alpine.js + Tailwind.
- SQLite (demo) e MySQL ou PostgreSQL (opção para produção).
- Pest para testes; GitHub Actions rodando os testes a cada push.
- Docker para rodar local e no servidor.

## Demo online

- Plano grátis do Render, com Docker; subdomínio `agenda` no Registro.br apontando para ele.
- Dados fictícios recriados de hora em hora (comando agendado), e nomes públicos travados.
- Login do painel com usuário de demonstração exibido na tela.
- Faixa fixa: "Demonstração. Dados fictícios."

## Etapas

As etapas 1 a 6 estão prontas. Falta a 7.

1. Projeto Laravel com Docker, tabelas e dados fictícios.
2. Cálculo de horários livres, com testes (a parte mais importante).
3. Telas da cliente.
4. Painel do salão.
5. Lembrete na fila e caixa de mensagens.
6. README com prints e GIF, GitHub Actions.
7. Publicar a demo e ligar no portfólio ("Ver código" e "Abrir demonstração").
