FROM php:8.3-apache
RUN a2dismod -f mpm_event mpm_worker || true \
 && a2enmod mpm_prefork rewrite headers \
 && printf '<Directory /var/www/html>\n  AllowOverride All\n  Options -Indexes +FollowSymLinks\n</Directory>\n' > /etc/apache2/conf-available/site.conf \
 && a2enconf site \
 && printf 'ServerName localhost\n' > /etc/apache2/conf-available/servername.conf && a2enconf servername
RUN printf 'upload_max_filesize=26M\npost_max_size=40M\nmemory_limit=128M\nmax_execution_time=120\ndisplay_errors=Off\ndisplay_startup_errors=Off\nlog_errors=On\nerror_reporting=E_ALL\n' > /usr/local/etc/php/conf.d/uploads.ini
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev ffmpeg \
 && docker-php-ext-install pdo_pgsql \
 && rm -rf /var/lib/apt/lists/*
# عدد محدود من العمليات لأن كل عملية تحتفظ باتصال دائم واحد مع قاعدة Supabase
RUN printf '<IfModule mpm_prefork_module>\n  StartServers 2\n  MinSpareServers 2\n  MaxSpareServers 4\n  MaxRequestWorkers 12\n</IfModule>\n' > /etc/apache2/conf-available/prefork-tune.conf && a2enconf prefork-tune
WORKDIR /var/www/html
COPY . /var/www/html
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh \
 && mkdir -p /var/www/html/data /var/www/html/uploads \
 && chown -R www-data:www-data /var/www/html
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
