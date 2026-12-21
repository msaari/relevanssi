ARG PHP_IMAGE=php:8.5-cli-bookworm
FROM ${PHP_IMAGE} AS php
ARG PHPUNIT_VERSION=9.6.38
ARG XDEBUG_VERSION
ENV XDEBUG_MODE=off
RUN docker-php-ext-install mysqli \
    && if [ -n "$XDEBUG_VERSION" ]; then pecl install "xdebug-$XDEBUG_VERSION" && docker-php-ext-enable xdebug; fi
RUN if ! php -m | grep -qi '^mbstring$'; then \
        apt-get update \
        && apt-get install -y --no-install-recommends libonig-dev \
        && docker-php-ext-install mbstring \
        && rm -rf /var/lib/apt/lists/*; \
    fi

FROM curlimages/curl:8.17.0 AS phpunit
ARG PHPUNIT_VERSION=9.6.38
WORKDIR /tmp
RUN curl --fail --retry 3 --silent --show-error --location "https://phar.phpunit.de/phpunit-${PHPUNIT_VERSION}.phar" -o phpunit.phar

FROM php AS phpunit-base
COPY --from=phpunit /tmp/phpunit.phar /opt/phpunit.phar
WORKDIR /workspace
ENTRYPOINT ["sh", "/workspace/testing/run.sh"]
CMD ["unit"]

FROM phpunit-base AS unit
COPY . ./

FROM curlimages/curl:8.17.0 AS wordpress
ARG WORDPRESS_VERSION=7.1.5
ARG WORDPRESS_TEST_REF
WORKDIR /tmp
RUN mkdir wordpress development polyfills \
    && curl --fail --retry 3 --silent --show-error --location "https://wordpress.org/wordpress-${WORDPRESS_VERSION}.tar.gz" -o wordpress.tar.gz \
    && tar -xzf wordpress.tar.gz -C wordpress --strip-components=1 \
    && ref="${WORDPRESS_TEST_REF:-$WORDPRESS_VERSION}" \
    && curl --fail --retry 3 --silent --show-error --location "https://codeload.github.com/WordPress/wordpress-develop/tar.gz/${ref}" -o wordpress-tests.tar.gz \
    && tar -xzf wordpress-tests.tar.gz -C development --strip-components=1 \
    && mv development/tests/phpunit wordpress-tests \
    && curl --fail --retry 3 --silent --show-error --location "https://codeload.github.com/Yoast/PHPUnit-Polyfills/tar.gz/refs/tags/1.1.5" -o polyfills.tar.gz \
    && test -f wordpress-tests/includes/bootstrap.php \
    && tar -xzf polyfills.tar.gz -C polyfills --strip-components=1

FROM phpunit-base AS wordpress-base
COPY --from=wordpress /tmp/wordpress /opt/wordpress
COPY --from=wordpress /tmp/wordpress-tests /opt/wordpress-tests
COPY --from=wordpress /tmp/polyfills /opt/phpunit-polyfills
COPY testing/wp-tests-config.php /opt/wordpress-tests/wp-tests-config.php
RUN mkdir -p /opt/wordpress/wp-content/uploads
CMD ["all"]

FROM wordpress-base AS integration
COPY . ./
