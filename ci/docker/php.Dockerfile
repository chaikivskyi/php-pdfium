ARG BASE=php:8.4-cli-trixie
FROM $BASE
ARG PARALLEL_VERSION=
RUN if command -v apk >/dev/null; then \
      apk add --no-cache $PHPIZE_DEPS libpng-dev libjpeg-turbo-dev curl tar; \
    else \
      apt-get update \
      && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev pkg-config valgrind \
      && rm -rf /var/lib/apt/lists/*; \
    fi \
 && if [ -n "$PARALLEL_VERSION" ]; then \
      mkdir /tmp/parallel \
      && curl -fsSL -o /tmp/parallel.tgz "https://pecl.php.net/get/parallel-$PARALLEL_VERSION.tgz" \
      && tar xzf /tmp/parallel.tgz --strip-components=1 -C /tmp/parallel "parallel-$PARALLEL_VERSION" \
      && (cd /tmp/parallel && phpize && ./configure && make && make install) \
      && rm -rf /tmp/parallel /tmp/parallel.tgz; \
    fi
