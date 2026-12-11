# The image runs the PHAR that 'composer build' writes to '.build/shellvar', so
# the image and the release asset hold the same binary.
FROM php:8.6-cli@sha256:9bc69093cdff73d2dcf12bc34f4c308b8496a27dc3e6a4d0c332877289c6bf13

LABEL org.opencontainers.image.source="https://github.com/drevops/shellvar"

COPY --chmod=755 .build/shellvar /usr/local/bin/shellvar

WORKDIR /app

ENTRYPOINT ["/usr/local/bin/shellvar"]
