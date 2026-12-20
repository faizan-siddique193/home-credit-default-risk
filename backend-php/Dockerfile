FROM python:3.12-slim-bookworm AS python-runtime
FROM php:8.4-apache-bookworm AS apache-module
FROM php:8.4-cli-bookworm

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1 \
    PYTHON_BIN=/opt/venv/bin/python

COPY --from=python-runtime /usr/local /usr/local
RUN apt-get update \
    && apt-get install --yes --no-install-recommends \
    libgomp1 \
    git \
    unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY requirements.txt ./requirements.txt
RUN /usr/local/bin/python3.12 -m venv /opt/venv \
    && /opt/venv/bin/pip install --no-cache-dir --upgrade pip \
    && /opt/venv/bin/pip install --no-cache-dir -r requirements.txt

COPY backend-php/composer.json backend-php/composer.lock ./backend-php/
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --working-dir=backend-php

# Keep Apache above the cached ML dependency layer.
COPY --from=apache-module /usr/lib/apache2/modules/libphp.so /usr/lib/apache2/modules/libphp.so
RUN apt-get update && apt-get install -y --no-install-recommends apache2 \
    && rm -rf /var/lib/apt/lists/* \
    && a2dismod mpm_event && a2enmod mpm_prefork \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY backend-php/apache.conf /etc/apache2/sites-available/000-default.conf
ENV MPLCONFIGDIR=/tmp/matplotlib
COPY backend-php/public backend-php/public
COPY backend-php/scripts backend-php/scripts
COPY backend-php/src backend-php/src
COPY backend/app backend/app
COPY src src
COPY models models
COPY reports reports
RUN install -d -o www-data -g www-data /app/backend-php/storage \
    && /opt/venv/bin/python -c "import sklearn, xgboost, shap" \
    && apache2ctl configtest
EXPOSE 80
CMD ["apachectl", "-D", "FOREGROUND"]
