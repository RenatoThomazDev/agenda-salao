# Publicar

Há dois caminhos: o [Render](#render-grátis-só-para-a-demonstração), grátis, para a demonstração, e um [servidor próprio](#servidor-próprio), para uso de verdade.

# Render (grátis, só para a demonstração)

O arquivo [render.yaml](../render.yaml) já tem toda a configuração, e o Render cria a chave da aplicação sozinho.

1. No painel do Render, escolha **New** e depois **Blueprint**, e aponte para este repositório. Num fork, troque antes o domínio no `render.yaml`.
2. Confira se o plano mostrado é o **Free** e confirme.
3. No DNS, crie um registro **CNAME** do subdomínio (por exemplo `agenda`) para o endereço `.onrender.com` que o serviço recebeu.
4. Nas configurações do serviço, em **Custom Domains**, clique em **Verify**. O certificado HTTPS sai sozinho.

A cada envio para a `main`, o Render publica a versão nova se os testes passarem.

O que muda em relação a um servidor próprio:

- Depois de 15 minutos sem visita, o site dorme. O próximo acesso espera cerca de 1 minuto.
- O banco some ao dormir e é recriado com os dados fictícios ao acordar. Não use para um salão de verdade.
- O lembrete das 10h só sai se o site estiver acordado.

# Servidor próprio

Serve para qualquer VPS com Ubuntu 24.04 e 1 GB de memória. O sistema inteiro (site, fila e agendador) usa perto de 130 MB; o resto é folga para construir a imagem.

## 1. Apontar o domínio

No DNS, crie um registro **A** do subdomínio (por exemplo `agenda`) para o IP do servidor. Espere ele responder antes do passo 4, porque o certificado HTTPS depende disso:

```bash
host agenda.exemplo.com.br
```

## 2. Preparar o servidor

```bash
apt update && apt install -y docker.io docker-compose-v2 docker-buildx git
```

Com 1 GB de memória, 2 GB de swap evitam que a construção da imagem pare no meio:

```bash
fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile && echo '/swapfile none swap sw 0 0' >> /etc/fstab
```

As portas 80 e 443 precisam estar abertas no firewall do provedor.

## 3. Baixar e configurar

```bash
git clone https://github.com/RenatoThomazDev/agenda-salao.git /opt/agenda-salao && cd /opt/agenda-salao && cp .env.production.example .env.production && chmod 600 .env.production
```

Em `.env.production`, preencha `APP_KEY`, `SERVER_NAME` e `APP_URL`. O arquivo explica como gerar a chave. Ela não deve ir para o repositório nem para mensagens.

## 4. Subir

```bash
docker compose -f docker-compose.prod.yml up -d --build --wait
```

O banco é criado sozinho, e o certificado HTTPS também.

## Atualizar

```bash
cd /opt/agenda-salao && git pull && docker compose -f docker-compose.prod.yml up -d --build --wait && docker image prune -f
```

O site fica alguns segundos fora do ar durante a troca.

## Quando algo der errado

```bash
docker compose -f docker-compose.prod.yml ps
docker compose -f docker-compose.prod.yml logs --tail 100 site
```

- **O navegador reclama do certificado:** o DNS ainda não aponta para o servidor, ou a porta 80 está fechada.
- **Página "O site teve um problema":** o motivo está no log do `site`.

## Num salão de verdade

- `DEMO_MODE=false`. Ligado, ele apaga tudo de hora em hora.
- Crie o usuário do painel com uma senha própria: o da demonstração é público e só existe quando os dados fictícios são criados.
- Faça cópia do volume `dados`, onde fica o banco. Esta configuração não faz backup.
- Troque o envio simulado por um serviço real ([MessageChannel](../app/Contracts/MessageChannel.php)).
