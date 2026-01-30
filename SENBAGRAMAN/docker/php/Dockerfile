FROM php:8.2-apache-bullseye

# Install system dependencies and docker client
# We need docker client to run docker commands from within the container
RUN apt-get update && apt-get install -y \
    libzip-dev \
    sudo \
    docker.io \
    && docker-php-ext-install pdo pdo_mysql mysqli \
    && echo "Defaults env_keep += \"DOCKER_API_VERSION\"" >> /etc/sudoers \
    && echo "www-data ALL=(ALL) NOPASSWD: /usr/bin/docker" >> /etc/sudoers

# Enable Apache mod_rewrite
RUN a2enmod rewrite
