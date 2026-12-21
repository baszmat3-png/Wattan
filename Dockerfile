FROM php:8.3-apache
RUN a2dismod -f mpm_event mpm_worker || true \
 && a2enmod mpm_prefork rewrite headers \
 && printf '<Directory /var/www/html>\n  AllowOverride All\n  Options -Indexes +FollowSymLinks\n</Directory>\n' > /etc/apache2/conf-available/site.conf \
 && a2enconf site \
 && printf 'ServerName localhost\n' > /etc/apache2/conf-available/servername.conf && a2enconf servername
RUN printf 'upload_max_filesize=26M\npost_max_size=30M\nmemory_limit=128M\nmax_execution_time=120\ndisplay_errors=Off\ndisplay_startup_errors=Off\nlog_errors=On\nerror_reporting=E_ALL\n' > /usr/local/etc/php/conf.d/uploads.ini
WORKDIR /var/www/html
COPY . /var/www/html
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh \
 && mkdir -p /var/www/html/data /var/www/html/uploads \
 && chown -R www-data:www-data /var/www/html
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
