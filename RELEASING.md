# Releasing

Follow this guide to release a new version of this project. It's for maintainers with write access to the repository. It covers what a release publishes, the setup each release workflow needs and the steps to publish a version. To change the code, follow [`CONTRIBUTING.md`](CONTRIBUTING.md).

To change how this project releases, follow [Change the release process](#change-the-release-process).

## What a release publishes

A version tag is 3 numbers with an optional suffix, such as `1.2.3` or `1.2.3-rc.1`, with no `v`. A version tag starts the `Release` workflow, which runs its jobs in this order:

1. `Test` runs the `Test` workflow on the tag: the PHP tests, the PHAR build and the Docker tests on an image built from that PHAR.
2. `Package PHP release` checks the tag, then writes the checksum and the attestation for the PHAR from step 1. It stops when the tag doesn't match the version format or the tagged commit isn't on `main`.
3. `Publish PHP release` and `Publish Docker release` run side by side. Each ships the PHAR from step 1, so the release asset and the image hold the same binary.

A failure in step 1 or 2 stops both publish jobs, so a release never ships an untested PHAR.

The `Draft release notes` workflow keeps a draft release, with notes for every pull request merged into `main`.

In asset names, `TAG` is the version tag. A `.sha256` file holds the checksum of an asset, and an `.intoto.jsonl` file holds its build attestation: a signed record of the workflow run that built it. A release of a private repository carries no `.intoto.jsonl` file, because GitHub offers attestations for private repositories only on GitHub Enterprise Cloud. [`SECURITY.md`](SECURITY.md) shows how to verify an asset with both files.

### Release signing

`Publish PHP release` signs every release asset, so anyone can confirm that a download comes from this project's maintainers. `Package PHP release` writes the asset's SHA-256 checksum to a `.sha256` file, then `Publish PHP release` signs that file with the project's GPG key as a `.sha256.asc` file. The public half of the key lives on [keys.openpgp.org](https://keys.openpgp.org) under the project's signing address, and verifiers fetch it from there:

```mermaid
sequenceDiagram
    participant M as Maintainer
    participant K as keys.openpgp.org
    participant W as Release workflow
    participant V as Verifier
    M->>M: Create a key for the signing address
    M->>K: Upload the public key
    K-->>M: Email a confirmation link to the address
    M->>K: Confirm the address
    M->>W: Store the private key and the address as secrets
    W->>W: Write the asset's .sha256 file
    W->>K: Fetch the key confirmed for the address
    W->>W: Stop unless it is the stored private key
    W->>W: Sign the .sha256 file as .sha256.asc
    W->>V: Publish the asset, .sha256 and .sha256.asc
    V->>K: Fetch the key confirmed for the address
    V->>V: Check the signature, then the checksum
```

keys.openpgp.org publishes an address on a key only after the address owner confirms it from that mailbox. A verifier who fetches the key by the address gets the key the maintainers confirmed. Someone who changes the repository's secrets can't replace that key without access to the mailbox.

`Publish PHP release` stops until signing is set up. `Publish Docker release` doesn't sign, so it still pushes the image. keys.openpgp.org links each address to 1 key, so give each project its own signing address. Create a dedicated mailbox, or use plus addressing where your mail provider supports it, such as `you+shellvar@example.com`.

To set up signing:

1. Create a signing key for the address. `gpg` asks for a passphrase and prints the key's fingerprint:

   ```bash
   gpg --quick-generate-key "shellvar releases <SIGNING_ADDRESS>" ed25519 sign 2y
   ```

2. Upload the public key to keys.openpgp.org:

   ```bash
   gpg --export KEY_FINGERPRINT | curl -T - https://keys.openpgp.org
   ```

3. Open the link that the upload prints, and request verification of the address. Confirm it from the email that keys.openpgp.org sends.
4. Create the `release` environment:

   ```bash
   gh api -X PUT repos/drevops/shellvar/environments/release
   ```

5. Store the private key, the signing address and the passphrase. The last 2 commands prompt for their values:

   ```bash
   gpg --armor --export-secret-keys KEY_FINGERPRINT | gh secret set GPG_PRIVATE_KEY --env release --repo drevops/shellvar
   gh secret set RELEASE_GPG_KEY_EMAIL --env release --repo drevops/shellvar
   gh secret set GPG_PASSPHRASE --env release --repo drevops/shellvar
   ```

6. In [`SECURITY.md`](SECURITY.md), replace `SIGNING_ADDRESS` with the signing address, so verifiers fetch the key by an address that the secrets can't change. In the `curl` URL, encode `+` as `%2B` and `@` as `%40`. Add the key's fingerprint, so verifiers can compare it with the key they fetch. Merge the change into `main` before you tag a release.

Replace `SIGNING_ADDRESS` with the project's signing address and `KEY_FINGERPRINT` with the fingerprint from step 1. Export only that key into `GPG_PRIVATE_KEY`, because the workflows stop on a secret that holds more than 1 key.

The key expires after 2 years. Before then, extend it with `gpg --quick-set-expire KEY_FINGERPRINT 2y`, upload it again as in step 2 and store it again as in step 5.

To have a reviewer approve each release before a workflow reads the key, add **Required reviewers** to the `release` environment under **Settings > Environments**. If you limit the environment's deployment branches, allow the version tags.

### PHP release asset

`Publish PHP release` attaches the `shellvar` PHAR to the release. Its checksum, signature and attestation go in `shellvar-php-TAG.sha256`, `shellvar-php-TAG.sha256.asc` and `shellvar-php-TAG.intoto.jsonl`.

Then the job publishes the release.

### Docker image

`Publish Docker release` copies the PHAR into the image and pushes the `drevops/shellvar` image for `linux/amd64` and `linux/arm64` to Docker Hub, tagged with the version. A tag without a suffix also moves `latest`.

To add the Docker Hub secrets that `Publish Docker release` signs in with:

1. In the repository, open **Settings > Secrets and variables > Actions**.
2. On the **Secrets** tab, add a `DOCKER_USER` secret with your Docker Hub username.
3. Add a `DOCKER_PASS` secret with a Docker Hub access token.

To publish to another image name, set the `DOCKER_IMAGE` repository variable on the **Variables** tab of the same page.

## Release a version

A release of this project starts on your machine, with a version tag. Follow 2 rules for every release:

- Release only by pushing the tag. `Publish PHP release` stops on a published release, so clicking **Publish release** on the draft leaves the release without its assets.
- Push 1 version tag at a time. `Publish PHP release` publishes 1 tag at a time, and each newly waiting run cancels the run that waited before it.

Before the first release, set up [release signing](#release-signing). To release a version:

1. Optional: On the repository's **Releases** page, open the draft release and edit its notes.
2. On an up-to-date `main`, tag the commit and push the tag:

   ```bash
   git tag 1.2.3
   git push origin 1.2.3
   ```

3. On the **Actions** tab, open the `Release` run for the tag. Confirm that every job passes and that everything in [What a release publishes](#what-a-release-publishes) is published. Re-run a canceled or failed job from the same page.

To release a pre-release, tag a version with a suffix, such as `1.2.3-rc.1`. `Publish PHP release` marks its GitHub release as a pre-release.

## Change the release process

The maintainers decide how this project releases. To change where a release starts or where its assets get built, change `.github/workflows/release.yml` and `.github/workflows/test.yml`.

When the process changes, update this guide in the same pull request as the workflow change. Keep these parts of the guide current:

- Where a release starts, and the commands or buttons that start it
- What each workflow publishes, and where
- The secrets and settings each workflow needs
- The checks that confirm a release worked

The [Scaffold release documentation](https://getscaffold.dev/ci/release) explains each release workflow in depth.
