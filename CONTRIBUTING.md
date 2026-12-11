# Contributing

This guide covers working on Shellvar from a clone: local setup, the lint and test commands, building the PHAR and how releases are published.

## Local setup

You need PHP 8.2 or later and Composer 2.11 or later. Install the dependencies:

```bash
composer install
```

Run the tool from the clone:

```bash
./shellvar extract path/to/script.sh
```

## Lint and test

The project uses PHP_CodeSniffer, PHPStan and Rector for linting and PHPUnit for tests:

```bash
composer lint
composer lint-fix
composer test
composer test-coverage
```

`composer test` runs without coverage. `composer test-coverage` writes a coverage report to `.logs/` and needs a coverage driver such as Xdebug or PCOV.

To run a single test class or method, pass a filter:

```bash
./vendor/bin/phpunit --filter=VariableTest
```

## Build the PHAR

Build a standalone PHAR with [Box](https://github.com/box-project/box):

```bash
composer build
```

The PHAR is written to `.build/shellvar`. The build patches Box for PHP 8.5 with `box-php85.patch`, so it needs the `patch` utility.

The Docker image copies in that PHAR, so build the PHAR first, then the image:

```bash
composer build
docker build -t drevops/shellvar .
```

## Add a filter or formatter

Extractors, filters and formatters are discovered automatically from their directories under `src/`. To add a filter or formatter:

1. Create a class in `src/Filter/` or `src/Formatter/` that extends `AbstractFilter` or `AbstractFormatter`.
2. Return a unique name from `getName()`. For a formatter, this name is the value of `--format`.
3. Return any console options from `getConsoleOptions()`. The `extract` command picks them up.

## Submit a change

Follow these rules for every pull request:

- Open the pull request against `main`.
- Add tests with every feature and every bug fix. A test for a bug fix fails without the fix.
- Make every check on the pull request pass. The `main` branch ruleset blocks the merge until they do.

The checks come from the `Test` and `Audit` workflows. `Test` runs the PHP tests, builds the PHAR, then builds and tests the Docker image from that PHAR.

To report a security issue, follow [`SECURITY.md`](SECURITY.md) instead of opening a pull request.

## Releases

To release a version, follow [`RELEASING.md`](RELEASING.md).

The [Docker image](https://hub.docker.com/r/drevops/shellvar) is built for `linux/amd64` and `linux/arm64` and pushed to Docker Hub with the following tags:

- `XX.YY.ZZ` and `latest` - when a release tag is pushed, from the `Release` workflow after its tests pass.
- `canary` - on every push to the `main` branch, from the `Test` workflow after its Docker tests pass on both architectures.

Both workflows log in to Docker Hub with the `DOCKER_USER` and `DOCKER_PASS` repository secrets. To push to a different image, set the `DOCKER_IMAGE` repository variable.

## Maintain the project

Only the project's maintainers need the steps in this section.

### Update from the template

To pull the latest infrastructure from the Scaffold template into this project, ask Claude Code to "update scaffold". Claude Code follows the instructions in [`AGENTS.md`](AGENTS.md).

### Configure the GitHub repository

To apply the Scaffold repository settings, labels, security settings and rulesets to this project's GitHub repository, run the following command in the project's root directory:

```bash
curl -fsSL https://getscaffold.dev/install.sh | bash -s -- github
```

The command needs [GitHub CLI](https://cli.github.com) and a GitHub token in `SCAFFOLD_GITHUB_TOKEN`. The [GitHub repository setup](https://getscaffold.dev/github) page lists the permissions the token needs.

After the repository is configured, follow [Harden your project](https://getscaffold.dev/harden) for the security steps that only the project's owner can take, such as earning the OpenSSF Best Practices badge.
