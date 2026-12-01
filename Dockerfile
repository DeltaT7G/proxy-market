# ==============================================================================
# PROXY MARKETPLACE (FASE 3) - DOCKERFILE PARA DESPLIEGUE EN LA NUBE (RETO 4)
# Compatible con Render, Railway, Google Cloud Run, Azure App Service y AWS ECS
# Stack: PHP 8.3 + Apache + PDO MySQL + Extensión Oficial MongoDB (Atlas TLS/SRV)
# ==============================================================================
FROM php:8.3-apache

# Instalar paquetes de sistema requeridos por pdo_mysql, SSL/TLS y pecl mongodb
RUN apt-get update && apt-get install -y --no-install-recommends \
    libssl-dev \
    pkg-config \
    ca-certificates \
    curl \
    unzip \
    && docker-php-ext-install pdo pdo_mysql mysqli \
    && pecl install mongodb \
    && docker-php-ext-enable mongodb \
    && a2enmod rewrite headers \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Configurar PHP para producción segura (errores al log, no expuestos en HTML)
RUN { \
    echo "display_errors = Off"; \
    echo "log_errors = On"; \
    echo "error_log = /dev/stderr"; \
    echo "upload_max_filesize = 10M"; \
    echo "post_max_size = 12M"; \
    echo "session.cookie_httponly = 1"; \
    echo "session.use_strict_mode = 1"; \
} > /usr/local/etc/php/conf.d/proxy-production.ini

# Copiar el código de la aplicación (excluyendo .env y secretos vía .dockerignore)
WORKDIR /var/www/html
COPY . /var/www/html/

# Asegurar permisos de lectura y bloquear acceso HTTP directo a /database
RUN chown -R www-data:www-data /var/www/html \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Adaptar puerto dinámico ($PORT) usado por Render / Railway / Cloud Run (por defecto 8080)
ENV PORT=8080
EXPOSE 8080

CMD sh -c "sed -ri \"s/^Listen [0-9]+/Listen ${PORT}/\" /etc/apache2/ports.conf && sed -ri \"s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT}>/\" /etc/apache2/sites-available/000-default.conf && apache2-foreground"
