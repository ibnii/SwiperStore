FROM nginx:stable

# Memakai konfigurasi VPS yang sama; hanya sambungan ke PHP yang disesuaikan.
COPY deploy/nginx/swiperstore.conf /etc/nginx/conf.d/default.conf
COPY docker/ip-asli.conf /etc/nginx/conf.d/ip-asli.conf
RUN sed -i \
        -e 's#include snippets/fastcgi-php.conf;#try_files $uri =404; include fastcgi_params; fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;#' \
        -e 's#fastcgi_pass unix:.*;#fastcgi_pass app:9000;#' \
        -e 's#server_name .*;#server_name _;#' \
        /etc/nginx/conf.d/default.conf \
    && sed -i 's/^user .*/user www-data;/' /etc/nginx/nginx.conf \
    && grep -q 'fastcgi_pass app:9000;' /etc/nginx/conf.d/default.conf
