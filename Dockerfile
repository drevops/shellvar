# The image runs the PHAR that 'composer build' writes to '.build/shellvar', so
# the image and the release asset hold the same binary.
FROM php:8.6-cli@sha256:a0db6ef9e38b73a8f87ea30c1797bbb7425f4213488c98d43a25d989916b0a50

LABEL org.opencontainers.image.source="https://github.com/drevops/shellvar"

COPY --chmod=755 .build/shellvar /usr/local/bin/shellvar

WORKDIR /app

ENTRYPOINT ["/usr/local/bin/shellvar"]
