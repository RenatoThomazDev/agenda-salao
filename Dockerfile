# Ambiente de desenvolvimento. A imagem de produção entra na etapa de publicação da demo.
FROM php:8.4-cli-alpine

# pcntl: deixa o worker da fila encerrar o job atual antes de parar.
RUN docker-php-ext-install pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# O container roda com o usuário da máquina, que não tem pasta pessoal aqui dentro.
ENV HOME=/tmp COMPOSER_HOME=/tmp/composer

WORKDIR /app
EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
