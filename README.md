# Alianet Well-Known CLI

Discover well-known URI definitions, validate configuration, publish static
documents and inspect their HTTPS deployment. See the [command reference](docs/commands.md),
[0.2.0 release notes](docs/releases/0.2.0.md) and [changelog](CHANGELOG.md).

## Installation and requirements

| CLI | Required Core | Installation |
| --- | --- | --- |
| Published 0.2.x | `^0.2.0` | Run `composer require alianet/well-known-cli:^0.2.0` in your project. |
| Development branch | `^0.3.0` | Run `composer install` in a fresh CLI checkout. |

Both require PHP `^8.3` and Symfony Console `^6.4.51 || ^7.4.24 || ^8.1.12`.
Composer installs Core automatically. Use `vendor/bin/well-known` in a
consuming project and `php bin/well-known` in a CLI checkout.
For the upgrade from CLI 0.1.x, see the [0.2.0 release notes](docs/releases/0.2.0.md).

Optional YAML input requires Symfony YAML 6.4.50+, 7.4.23+ or 8.1.11+
within the respective major versions. HTTPS inspection requires cURL and PHP
process pipes on a Unix-like system. Linux is the target platform for 0.2.0.
See [CI](#ci) for the configured test matrix. Native Windows and macOS
compatibility remains unverified.

### Moving from CLI 0.2.x to the development branch

The development branch requires Core 0.3.x even if you never use `inspect --wire`.
If another dependency requires Core 0.2.x, keep CLI 0.2.x until you can upgrade
both. Run `composer prohibits alianet/well-known 0.3.0` in the consuming project
to identify conflicting constraints.

To evaluate the changes before upgrading your project, run these checks from
a fresh checkout of the CLI development branch. Replace the configuration path
and origin with your own. The checks leave the configuration and published files
unchanged.

```sh
composer install
composer show alianet/well-known
php bin/well-known registry:info
php bin/well-known validate --config=well-known.json --origin=https://example.com
php bin/well-known config:upgrade --config=well-known.json --format=json
php bin/well-known inspect --help
```

Review the `config:upgrade` preview locally. It can contain configuration values.
Missing documents and redirects are proposed as disabled entries. Apply only
the entries you need. If your project directly requires Core, change its
constraint to `^0.3.0` together with the CLI upgrade.

Existing inspection commands keep their report format. To add body and header
diagnostics, see [Wire document inspection](#wire-document-inspection).
Review the [exit codes](docs/commands.md#exit-codes) before enabling it in CI.

## Supported Well-Known URIs

<!-- BEGIN GENERATED STANDARD CATALOG -->

[Browse the standard guides](docs/standards/README.md) · [Complete registry catalog](https://github.com/alianet/well-known/blob/HEAD/docs/registry.md)

Publication is opt-in. Core levels describe catalog entries (L0), proof publication (L1), validated and rendered documents (L2), and HTTP lookups or redirects (L3). Consumer level C0 records catalog metadata for offline consumers.

The registry also lists resources without a publication profile. Each of `matrix` and `tor-relay` has two supported paths below. Neither base path has an endpoint.

OAuth and OpenID Connect discovery support static publication for root identifiers. Identifiers with path segments require an HTTP adapter.

The CLI generates static files and server rules for redirects. WebFinger needs an application provider.

### Security and privacy

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/brski/{operation}` | Device bootstrapping with application-managed vouchers. | L3 | C0 | Proxy | Service map | [Guide](docs/standards/brski.md) |
| `/.well-known/change-password` | Password change page discovery. | L3 | C0 | Redirect | Location | [Guide](docs/standards/change-password.md) |
| `/.well-known/cmp` | Certificate management over HTTP with an application PKI handler. | L3 | C0 | Proxy | Service map | [Guide](docs/standards/cmp.md) |
| `/.well-known/coap-eap` | EAP authentication over CoAP. | L0 | C0 | Describe only | — | [Guide](docs/standards/coap-eap.md) |
| `/.well-known/dnt-policy.txt` | EFF Do Not Track policy commitment. | L1 | C0 | Static | Fields | [Guide](docs/standards/dnt-policy.txt.md) |
| `/.well-known/dots/{operation}` | DDoS mitigation signaling over CoAP. | L0 | C0 | Describe only | — | [Guide](docs/standards/dots.md) |
| `/.well-known/edhoc` | EDHOC key exchange over CoAP. | L0 | C0 | Describe only | — | [Guide](docs/standards/edhoc.md) |
| `/.well-known/est/{operation}` | Certificate enrollment over secure transport with an application handler. | L3 | C0 | Proxy | Service map | [Guide](docs/standards/est.md) |
| `/.well-known/gpc.json` | Global Privacy Control declaration. | L2 | C0 | Static | Fields | [Guide](docs/standards/gpc.json.md) |
| `/.well-known/http-opportunistic` | HTTP origins for opportunistic encryption (Historic). | L2 | C0 | Static | Fields | [Guide](docs/standards/http-opportunistic.md) |
| `/.well-known/mud` | Manufacturer Usage Description file at the withdrawn registration. | L2 | C0 | Static | Fields | [Guide](docs/standards/mud.md) |
| `/.well-known/ohttp-gateway` | Oblivious HTTP key discovery and encapsulated requests. | L3 | C0 | Proxy | Service map | [Guide](docs/standards/ohttp-gateway.md) |
| `/.well-known/privacy-sandbox-attestations.json` | Google Privacy Sandbox attestation file (deprecated). | L2 | C0 | Static | Fields | [Guide](docs/standards/privacy-sandbox-attestations.json.md) |
| `/.well-known/probing.txt` | Network measurement description and contacts. | L2 | C0 | Static | Fields | [Guide](docs/standards/probing.txt.md) |
| `/.well-known/related-website-set.json` | Related Website Set primary or member file (deprecated). | L2 | C0 | Static | Fields | [Guide](docs/standards/related-website-set.json.md) |
| `/.well-known/repute-template` | URI templates for reputation queries. | L2 | C0 | Static | Fields | [Guide](docs/standards/repute-template.md) |
| `/.well-known/security.txt` | Vulnerability disclosure contacts and policy. | L2 | C0 | Static | Fields | [Guide](docs/standards/security.txt.md) |
| `/.well-known/stun-key` | STUN key delivery over mutually authenticated HTTPS. | L3 | C0 | Proxy | Service map | [Guide](docs/standards/stun-key.md) |
| `/.well-known/tdmrep.json` | Text and data mining reservation rules. | L2 | C0 | Static | Fields | [Guide](docs/standards/tdmrep.json.md) |
| `/.well-known/tpcd/grace-period.json` | Cookie grace period opt-out file (deprecated). | L2 | C0 | Static | Fields | [Guide](docs/standards/tpcd.md) |
| `/.well-known/trust.txt` | JournalList publisher affiliations and disclosures. | L2 | C0 | Static | Fields | [Guide](docs/standards/trust.txt.md) |

### Authentication and identity

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/atproto-did` | AT Protocol handle to DID mapping. | L2 | C0 | Static | Fields | [Guide](docs/standards/atproto-did.md) |
| `/.well-known/did-configuration.json` | Domain linkage credentials for decentralized identifiers. | L2 | C0 | Static | Fields | [Guide](docs/standards/did-configuration.json.md) |
| `/.well-known/did.json` | Domain-level did:web identity document. | L2 | C0 | Static | Fields | [Guide](docs/standards/did.json.md) |
| `/.well-known/genid/{id}` | RDF Skolem IRI lookup for replaced blank nodes. | L3 | C0 | Proxy | Service map | [Guide](docs/standards/genid.md) |
| `/.well-known/gnap-as-rs` | GNAP authorization server discovery for resource servers. | L2 | C0 | Static | Fields | [Guide](docs/standards/gnap-as-rs.md) |
| `/.well-known/hoba/{operation}` | Origin-bound authentication with application-managed keys and challenges. | L3 | C0 | Proxy | Service map | [Guide](docs/standards/hoba.md) |
| `/.well-known/idp-proxy/{protocol}` | Application JavaScript for WebRTC identity providers. | L3 | C0 | Proxy | Service map | [Guide](docs/standards/idp-proxy.md) |
| `/.well-known/jwks.json` | Public JSON Web Key Set at a conventional path. | L2 | C0 | Static | Fields | [Guide](docs/standards/jwks.json.md) |
| `/.well-known/jwt-vc-issuer` | SD-JWT VC issuer metadata and public key discovery. | L2 | C0 | Static | Fields | [Guide](docs/standards/jwt-vc-issuer.md) |
| `/.well-known/nfv-oauth-server-configuration` | ETSI NFV OAuth server metadata. | L2 | C0 | Static | Fields | [Guide](docs/standards/nfv-oauth-server-configuration.md) |
| `/.well-known/ni/{algorithm}/{digest}` | Retrieval of public objects by digest. | L3 | C0 | Proxy | Service map | [Guide](docs/standards/ni.md) |
| `/.well-known/nostr.json` | Nostr names, public keys and relay hints with browser CORS. | L2 | C0 | Static | Fields | [Guide](docs/standards/nostr.json.md) |
| `/.well-known/oauth-authorization-server` | OAuth authorization server metadata. | L2 | C0 | Static | Fields | [Guide](docs/standards/oauth-authorization-server.md) |
| `/.well-known/oauth-protected-resource` | OAuth protected resource metadata. | L2 | C0 | Static | Fields | [Guide](docs/standards/oauth-protected-resource.md) |
| `/.well-known/openid-configuration` | OpenID Connect provider discovery. | L2 | C0 | Static | Fields | [Guide](docs/standards/openid-configuration.md) |
| `/.well-known/openid-federation` | Supplied OpenID Federation Entity Configuration JWT. | L1 | C0 | Static | Fields | [Guide](docs/standards/openid-federation.md) |
| `/.well-known/private-token-issuer-directory` | Privacy Pass issuer request URL and public token keys. | L2 | C0 | Static | Fields | [Guide](docs/standards/private-token-issuer-directory.md) |
| `/.well-known/ssf-configuration` | Shared Signals Framework transmitter metadata. | L2 | C0 | Static | Fields | [Guide](docs/standards/ssf-configuration.md) |
| `/.well-known/uma2-configuration` | UMA 2.0 authorization server metadata. | L2 | C0 | Static | Fields | [Guide](docs/standards/uma2-configuration.md) |
| `/.well-known/webauthn` | Related origins for a WebAuthn relying party ID. | L2 | C0 | Static | Fields | [Guide](docs/standards/webauthn.md) |

### Mobile applications

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/apple-app-site-association` | Apple Universal Links and other Associated Domains relationships. | L2 | C0 | Static | Fields | [Guide](docs/standards/apple-app-site-association.md) |
| `/.well-known/assetlinks.json` | Digital Asset Links for Android apps and websites. | L2 | C0 | Static | Fields | [Guide](docs/standards/assetlinks.json.md) |

### Domain verification

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/acme-challenge/{token}` | ACME HTTP-01 key authorization lookup. | L3 | C0 | Proxy | Service map | [Guide](docs/standards/acme-challenge.md) |
| `/.well-known/apple-developer-merchantid-domain-association` | Apple Pay Web Merchant Registration API proof. | L1 | C0 | Static | Fields | [Guide](docs/standards/apple-developer-merchantid-domain-association.md) |
| `/.well-known/apple-developer-merchantid-domain-association.txt` | Apple Pay merchant portal proof. | L1 | C0 | Static | Fields | [Guide](docs/standards/apple-developer-merchantid-domain-association.txt.md) |
| `/.well-known/appspecific/{name}` | Application files named by reverse DNS. | L3 | C0 | Proxy | Service map | [Guide](docs/standards/appspecific.md) |
| `/.well-known/microsoft-identity-association.json` | Microsoft Entra publisher domain association. | L2 | C0 | Static | Fields | [Guide](docs/standards/microsoft-identity-association.json.md) |
| `/.well-known/tor-relay/ed25519-master-pubkey.txt` | Tor relay Ed25519 public master keys. | L2 | C0 | Static | Fields | [Guide](docs/standards/tor-relay.md) |
| `/.well-known/tor-relay/rsa-fingerprint.txt` | Tor relay RSA fingerprints. | L2 | C0 | Static | Fields | [Guide](docs/standards/tor-relay.md) |
| `/.well-known/pki-validation/{filename}` | Domain control proofs for certificate authorities. | L3 | C0 | Proxy | Service map | [Guide](docs/standards/pki-validation.md) |

### Email and messaging

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/matrix/client` | Matrix client discovery with browser CORS and OPTIONS. | L2 | C0 | Static | Fields | [Guide](docs/standards/matrix-client.md) |
| `/.well-known/mta-sts.txt` | SMTP transport security policy. | L2 | C0 | Static | Fields | [Guide](docs/standards/mta-sts.txt.md) |

### Calendars and contacts

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/caldav` | CalDAV service URL discovery. | L3 | C0 | Redirect | Location | [Guide](docs/standards/caldav.md) |
| `/.well-known/carddav` | CardDAV service URL discovery. | L3 | C0 | Redirect | Location | [Guide](docs/standards/carddav.md) |

### Federation

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/matrix/server` | Matrix federation server delegation with a 24-hour publication cache. | L2 | C0 | Static | Fields | [Guide](docs/standards/matrix-server.md) |
| `/.well-known/nodeinfo` | Links to NodeInfo 2.1 server metadata. | L2 | C0 | Static | Fields | [Guide](docs/standards/nodeinfo.md) |
| `/.well-known/webfinger` | Public resource descriptors looked up by URI. | L3 | C0 | HTTP adapter required | HTTP adapter required | [Guide](docs/standards/webfinger.md) |

### APIs and artificial intelligence

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/agent-card.json` | Agent-to-Agent discovery metadata. | L2 | C0 | Static | Fields | [Guide](docs/standards/agent-card.json.md) |
| `/.well-known/api-catalog` | JSON Linkset with a catalog Link on GET and HEAD in dynamic and generated Apache/Nginx hosting. | L2 | C0 | Static | Fields | [Guide](docs/standards/api-catalog.md) |
| `/.well-known/ashrae` | BACnet/WS server discovery. | L0 | C0 | Proxy | Service map | [Guide](docs/standards/ashrae.md) |
| `/.well-known/coap` | CoAP over WebSockets. | L0 | C0 | Proxy | Service map | [Guide](docs/standards/coap.md) |
| `/.well-known/csvm` | Ordered URI templates for CSV metadata discovery. | L2 | C0 | Static | Fields | [Guide](docs/standards/csvm.md) |
| `/.well-known/cyclic-trigger/go` | Parameterless activation of an application workload. | L3 | C0 | Proxy | Service map | [Guide](docs/standards/cyclic-trigger.md) |
| `/.well-known/ic-domains` | Custom domains for an Internet Computer canister. | L2 | C0 | Static | Fields | [Guide](docs/standards/ic-domains.md) |
| `/.well-known/looking-glass/v1/{command}` | Application-provided network diagnostics in JSend JSON. | L3 | C0 | Proxy | Service map | [Guide](docs/standards/looking-glass.md) |
| `/.well-known/masque` | External UDP and IP proxy over HTTP Datagrams. | L0 | C0 | Proxy | Service map | [Guide](docs/standards/masque.md) |
| `/.well-known/mercure` | External hub for Server-Sent Events and publications. | L0 | C0 | Proxy | Service map | [Guide](docs/standards/mercure.md) |
| `/.well-known/open-resource-discovery` | ORD document locations and access strategies. | L2 | C0 | Static | Fields | [Guide](docs/standards/open-resource-discovery.md) |
| `/.well-known/rd` | CoRE Resource Directory simple registration over CoAP. | L0 | C0 | Describe only | — | [Guide](docs/standards/rd.md) |
| `/.well-known/terraform.json` | Terraform remote service discovery and login metadata. | L2 | C0 | Static | Fields | [Guide](docs/standards/terraform.json.md) |
| `/.well-known/thread` | External Thread service. The format is not validated. | L0 | C0 | Proxy | Service map | [Guide](docs/standards/thread.md) |
| `/.well-known/traffic-advice` | Traffic advice for prefetch proxies and other agents. | L2 | C0 | Static | Fields | [Guide](docs/standards/traffic-advice.md) |

### Open source and funding

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/funding-manifest-urls` | Links to project funding manifests. | L2 | C0 | Static | Fields | [Guide](docs/standards/funding-manifest-urls.md) |

### Legacy and catalog-only resources

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/apple-developer-domain-association.txt` | Legacy Sign in with Apple association filename. | L0 | C0 | Catalog only | — | [Guide](docs/standards/apple-developer-domain-association.txt.md) |

<!-- END GENERATED STANDARD CATALOG -->

## Local development

With `well-known` and `well-known-cli` in sibling directories, run the following
from `well-known-cli`. The temporary Composer configuration assigns a development
version to the local Core snapshot. A temporary copy of the project manifest
allows that development version without changing the project's dependency
constraints or lock file.

```sh
(
  set -e
  COMPOSER_HOME="$(mktemp -d)"
  COMPOSER="$(mktemp ./composer-local-XXXXXX.json)"
  export COMPOSER_HOME COMPOSER
  trap 'rm -rf "$COMPOSER_HOME" "$COMPOSER" "${COMPOSER%.json}.lock"' EXIT
  cp composer.json "$COMPOSER"
  cat > "$COMPOSER_HOME/config.json" <<'JSON'
{"repositories":[{"type":"path","url":"../well-known","options":{"versions":{"alianet/well-known":"0.3.x-dev"},"symlink":false}}]}
JSON
  composer require --no-update alianet/well-known:0.3.x-dev
  composer update --no-interaction --prefer-dist
  php bin/well-known --help
  composer qa
  composer audit
)
```

Composer writes dependency files under `vendor/`. The CLI
has no install hooks. Installation and help leave application configuration and
public files untouched. A consuming project uses `vendor/bin/well-known`.

### Docker QA

Run these commands from this package directory. The default Docker workflow
resolves released Core from Packagist. Use separate copies for each PHP runtime;
do not share lock files or vendor trees across incompatible platforms.

```sh
tools/test-php-version 8.3 --install-only
tools/test-php-version 8.3
tools/test-php-versions
```

`--install-only` leaves `vendor/` and `composer.lock` in the package directory
for local use and IDE indexing. The command without the flag installs the
dependencies and runs `composer qa`. Use an independent working copy for each runtime resolution.

`tools/test-php-versions` runs QA for each version listed in `tools/php-versions`. With local dependencies installed, run `composer phpstan`,
`composer phpcs` or `composer cs-check` for individual checks. Use `composer cs-fix`
to apply formatting fixes.

## Registry and configuration templates

Run `well-known commands` to see the available commands.

```sh
well-known list --format=json
well-known describe security.txt --format=json
well-known search oauth --format=json
well-known init --full
well-known init --full --schema
well-known init --profile=mobile --format=json
well-known profile --format=json
well-known profile security
```

`list` exposes the full offline IANA snapshot shipped by core and its vendor
extensions. Entries are sorted by suffix. A null `status` identifies a vendor
extension. `describe` accepts an exact suffix. `search` matches substrings of
suffixes case-insensitively and returns an empty list when there are no matches.
`catalogLevel` stays L0 for registry metadata. `implementationLevel`,
`corePublicationModes` and `basePaths` summarize the matching Core capabilities.
For example, `describe matrix` lists both discovery paths. Use
`describe matrix/client --capability`, `describe matrix/server --capability`
or `describe jwks.json --capability` for concrete IDs without a registry entry.
`staticDocumentReference` identifies an exact static definition.
`applicationRequirement` explains why WebFinger needs an application.

`init --full` includes all documents and configurable redirects available in Core. `profile` lists the available profiles. `profile NAME` and
`init --profile=NAME` print the same template. Profiles include the applicable
definitions available in Core.
Templates contain only disabled settings and are printed to stdout. YAML includes
comments with the definition references. Use `--format=json` for JSON or add
`--schema` to `init` for a JSON Schema describing the disabled template.
Configure real values using the relevant core document requirements before
enabling an endpoint.

The following profiles group related resources.

| Profile | Resources |
| --- | --- |
| `api` | `api-catalog`, `gnap-as-rs`, `oauth-authorization-server`, `oauth-protected-resource`, `openid-configuration`, `ssf-configuration`, `nfv-oauth-server-configuration`, `uma2-configuration` |
| `identity` | `did-configuration.json`, `did.json`, `jwks.json`, `jwt-vc-issuer`, `microsoft-identity-association.json`, `nostr.json`, `openid-federation`, `private-token-issuer-directory`, `webauthn` |
| `matrix` | `matrix/client`, `matrix/server` |
| `publishing` | `tdmrep.json`, `trust.txt`, `probing.txt`, `repute-template`, `csvm`, `ic-domains`, `terraform.json`, `traffic-advice`, `open-resource-discovery` |
| `redirects` | `caldav`, `carddav`, `change-password` |

## Configuration adapter

`Alianet\WellKnownCli\ConfigurationLoader::load()` reads an explicitly selected
local PHP, JSON, YAML or YML file into a PHP array for the core configuration
API. Use string keys at the root. JSON requires an object, and an empty PHP
array or YAML collection represents empty configuration. Install `symfony/yaml`
in the consuming project to enable YAML. Use PHP configuration only when you
trust the file, since loading it runs PHP code.

CLI configuration uses the Core format: document fields sit beside `enabled`
inside `endpoints`. Symfony Bundle configuration places document fields under
`fields` and wraps its settings in `well_known`. These files are not interchangeable.
For example, CLI JSON:

```json
{"endpoints":{"gpc.json":{"enabled":true,"gpc":true,"lastUpdate":"2026-01-01"}}}
```

The equivalent Bundle YAML:

```yaml
well_known:
    origin: https://example.com
    endpoints:
        gpc.json:
            enabled: true
            fields:
                gpc: true
                lastUpdate: '2026-01-01'
```

When migrating, move document fields into or out of `fields` and add or remove
the Bundle wrapper and adapter options. Use the CLI format for CLI commands.

The shared exit codes are `0` for success, `1` for failure and `2` for invalid
input. Configuration loading is also available as a library API.

## CI

CI resolves released Core from Packagist on PHP 8.3–8.6 with lowest and
latest dependencies. Configured cells are not evidence of executed compatibility coverage.

CI generates Clover coverage with PCOV on PHP 8.3 (latest dependencies).
It uploads the report to Codecov using the `CODECOV_TOKEN` Actions secret.
Uploads are skipped for fork pull requests and Dependabot runs; upload errors fail CI.

## Distribution check

Run the consumer smoke test from a source checkout with PHP CLI and Composer.
Use a CLI ZIP produced by `composer archive --format=zip` and pass the Core version,
archive path and CLI version in that order. Core is acquired from Packagist using real release metadata.

```sh
tools/test-release-install 0.3.0 /path/to/cli.zip dev-main
```

The test installs into a temporary project and lets Composer resolve the runtime
dependencies. It checks the Composer binary proxy, bundled registry, optional
YAML diagnostics and static publication. Use release artifacts when verifying a
release. Local preview ZIPs exercise packaging and the bundled source snapshots.

## Static publishing

Use `validate --config=well-known.json` to validate enabled documents. Add
`--strict` to fail on core validation warnings. `render ID --config=well-known.json`
writes the exact document bytes to stdout. Add `--origin` to check whether the
enabled documents can be published statically. Use `--mode=dynamic` to assess
HTTP publishing for the same fields. Both options are available to `doctor`
with `--config`. See the [command reference](docs/commands.md) for diagnostics
and exit codes.

For filesystem commands, supply the configuration, public origin, existing
canonical public root and existing canonical state directory outside the
public root. Use a separate public root and state directory for each origin.

```sh
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com \
  --output=/srv/site/public --state-dir=/srv/site/well-known-state --dry-run
```

- `generate` publishes enabled documents. Repeat `--only=ID` to scope the
  operation to enabled endpoints.
- `--dry-run`, `--diff` and `--check` are read-only. `--diff` includes the
  manifest, current and desired SHA-256 hashes. `--check` returns 1 for
  pending changes. A full preview or check includes pending cleanup.
- `status` displays pending publication and cleanup changes. `clean`
  removes stale files owned by the core generator. `clean --dry-run`
  previews cleanup.
- `--force` returns 2 until core provides a safe force operation.

Exit code 0 indicates success. Exit code 1 indicates an invalid document,
publication conflict or failure, or pending changes under `--check`.
Exit code 2 indicates invalid configuration input or command option values.
Symfony Console reports argument parsing failures using its own exit code.

### Developing against localhost

For an enabled document in a local publication preview, run

```sh
vendor/bin/well-known validate --config=well-known.json \
  --origin=http://localhost:8085 --validation-profile=development
```

Apply the same profile to `generate` and `server-config` for publication, or
to `render` to print the document. With `--origin`, validation reports document validity, environment
acceptance, standards compliance and production readiness. An accepted preview
can still fail the strict publication checks. Live compliance and deployment
readiness require separate verification.

For production CI, use `validate --origin=https://example.com
--validation-profile=strict --strict`. The `inspect` command uses its existing
independent HTTPS inspection policy, including certificate verification and
public-address restrictions.

## Discovery redirects

Start with `init --profile=redirects`. For example, save this as `well-known.json`.

```json
{"endpoints":{"caldav":{"enabled":false,"mode":"redirect","location":"/dav/calendar"}}}
```

Preview a change with `configure caldav --settings='{"location":"/dav/"}' --config=well-known.json`.
The CLI supplies the redirect mode. Apply the desired location and set
`enabled` to true in your file when the target service exists.
`validate` and `doctor` check settings locally. Supply `--origin` for Core's
publication assessment. The document `--mode` option leaves redirects in
redirect mode. Use `server-config` to deploy the rules. `generate` manages
document files only and redirects have no body for `render`.

## Apache and Nginx configuration

Generate the documents and the snippet with the same configuration and HTTPS
origin. Run the snippet command without shell redirection to review its output.
It writes to stdout and leaves the server configuration and publication state
untouched.

```sh
vendor/bin/well-known server-config apache --config=well-known.json --origin=https://example.com
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
```

For application services, use the [operator upstream map](docs/commands.md#service-forwarding)
with `--services=services.json`. Core reserves all 23 service namespaces
against static publication.

The snippet serves the static publication plan at exact URI paths, with the
Core media types, per-route cache and CORS policy, and
`X-Content-Type-Options: nosniff`. API Catalog GET and HEAD include the Link
derived from the configured anchor. Matrix client OPTIONS returns 204 with
its CORS and Allow headers. Other static paths allow GET and HEAD.
CalDAV and CardDAV redirect GET, HEAD, OPTIONS and PROPFIND with 307 and
`no-cache`. Change-password redirects GET and HEAD with 302 and `no-store`.
Unsupported methods receive 405 and Allow. Apache expands a root-relative
target using the configured origin. Nginx preserves the relative path.
For safety, snippets reject targets containing `$` or `%` because server
directives can interpret variables or backreferences. Use an HTTP adapter
for such targets.
Within `/.well-known/` it blocks directory-index requests for that root and
access to dotfiles and common script extensions, including double-extension
script names. Existing ACME, PKI validation and explicitly delegated services retain responsibility
for their own access and headers. An empty plan prints a comment. Add
`--legacy-security-redirect` if you want `/security.txt` to return a 302 to the
enabled `/.well-known/security.txt` on the configured HTTPS origin. Confirm that
the legacy path is available before opting in.

1. Save the reviewed snippet in a separate include file for the intended HTTPS
   virtual host. Set its document root to the same canonical public directory
   used by `generate`. Keep that directory writable only by trusted deployment
   processes, with no symlinks in the managed paths. Keep directory listings
   disabled and retain your existing ACME HTTP-01 routing on port 80.
2. On Apache 2.4, include the snippet inside `<VirtualHost>` using `Include`.
   Enable `mod_authz_core`, `mod_headers` and `mod_rewrite`. Configure
   `TraceEnable off` in the virtual host for the same allowed methods as Core.
   Apache can append an empty Allow field on 405 with TRACE disabled. Keep `MultiViews` and `.htaccess` overrides disabled for
   managed files. Check that existing proxy, rewrite, alias and location
   rules leave these paths available to the static handler.
3. On Nginx, include the snippet inside the HTTPS `server` block. Place it before
   competing regex locations, check for duplicate exact locations and review
   any covering `^~` locations or server-level rewrites. Preserve any inherited
   response headers you need, such as HSTS, in generated locations where
   `add_header` changes inheritance on your version. Verify that custom script
   handlers remain disabled for the static paths.
4. Run `apachectl configtest` or `nginx -t` with the full configuration. Reload
   through your usual deployment process after validation. Check the real HTTPS
   URL with `curl -i` and `curl -I` for the expected body, MIME and cache headers.
   Check the legacy redirect without following it if enabled. Verify the
   existing ACME route, access controls and TLS in the target environment.

The server handles URI normalization, conditional and range requests, and
native error bodies. Nginx can omit Cache-Control for missing Matrix files.
Review the effective headers if the virtual host, proxy or CDN modifies them.
WebFinger requires an application that handles resource queries. The legacy
security.txt redirect above is a separate, optional rule.

The local HTTPS fixture uses installed CLI dependencies, OpenSSL, Python 3
and pre-existing Docker images for PHP, Apache and Nginx. It runs both
native configuration checkers and compares loopback responses against Core.
Set `WK_FIXTURE_PUBLIC_PORT` to check a different configured anchor port.
For a Debian-layout Apache image, set `WK_APACHE_LAYOUT=debian` and pass
the image as the second argument.

```sh
tools/test-server-config YOUR_LOCAL_PHP_IMAGE
```

See the directive documentation for [Apache 2.4](https://httpd.apache.org/docs/2.4/mod/core.html)
and [Nginx](https://nginx.org/en/docs/http/ngx_http_core_module.html).

## Wire document inspection

Core 0.3.0 includes the Wire document API and response header rules.

```sh
vendor/bin/well-known inspect https://example.com --config=well-known.json \
  --configured-only --wire --format=json
```

The `--wire` option adds a `wire` object to each endpoint
in text and JSON reports. For example, a valid document differing by one space
can produce

```json
{"path":"/.well-known/gpc.json","result":"content_mismatch","status":200,"wire":{"outcome":"parsed","codes":[],"headers":{"outcome":"ok","codes":[]}}}
```

| Wire outcome | Meaning | Effect on exit |
|---|---|---|
| `parsed` | Core parsed the configured JSON or text profile. Codes may include warnings. | Keep deployment result |
| `invalid` | Document failed a profile check. | 1 |
| `limit_exceeded` | Core stopped at a parser limit. | 1 |
| `unsupported` | Document remains unverified. Codes include `unverified`. | 1 |
| `opaque` | Apple merchant, DNT policy or OpenID Federation JWT bytes fit Core's retention limit. No structural check. | Keep deployment result |
| `not_applicable` | Configured redirect, unsuccessful status (including optional 404/410), or request failure. | Keep deployment result |

The example exits 1. Wire never clears a deployment failure. It reads the final
successful GET body once, without another request. The configured endpoint
selects the standard. The final URL and unambiguous parsed Content-Type supply
context. An absent, repeated or unparseable type leaves that context unset and
the deployment comparison still applies. Inspection retains its existing header
checks and transport limits. A transport size failure is `response_limit`
before parsing. Wire reports only outcomes and diagnostic codes. Parsing
does not establish freshness, authenticity or full protocol compliance.

### Wire response headers

Each assessed document uses Core's `Wire\ResponseHeaderPolicy` for its standard.
The publisher's `Http\ResponsePolicy` still drives the separate deployment
`result`. For example, a repeated Content-Type can produce `mime_mismatch`,
a parsed body and `wire.headers.codes: ["error.content-type.duplicate"]`.
Text and JSON share the same structure. Codes identify the rule and reason
(missing, duplicate singleton, invalid syntax or mismatch). No values are printed.

| wire.headers.outcome | Effect |
|---|---|
| `ok` | All applicable rules passed. Absent optional fields and children of absent parents are skipped. |
| `warning` | Missing recommendation, or invalid recommended or optional value. Keeps the other results and exit code. |
| `error` | Required rule failed. Exit 1. |
| `unverified` | Unsupported form or unknown rule. Exit 1. Errors take precedence and all findings remain in codes. |
| `not_applicable` | Same exclusions as the body assessment. Optional 404/410 alone still exit 0. |

#### Coverage of Core Wire v1

| Rule | Standards and checks |
|---|---|
| Content-Type | All 47 document policies in Core 0.3.0. One MIME essence, including JWKS, DID and MUD alternatives. Opaque resources may omit it. Reject duplicate parameters. |
| charset | Security and ORD require it. Probing, MTA-STS and Microsoft allow omission. Check decoded values with Core. |
| profile | API catalog. Compare space-separated URI tokens exactly after unquoting. |
| Link | API catalog. Simple angle-bracket targets with a single token relation, including quoted relations. Other forms give `unverified.link`. |
| Cache-Control and max-age | Agent Card. Repeated lines, quoted arguments and escapes, unique directive names, decimal age. |
| ETag, Last-Modified, Expires | Agent Card validators and Repute expiry. One strong or weak tag, or one IMF-fixdate respectively. |
| Access-Control-Allow-Origin | OpenID, Matrix Client, DID and Nostr. One HTTP(S) origin, null or wildcard, subject to Core restrictions. |
| Access-Control-Allow-Methods and Access-Control-Allow-Headers | Matrix Client. Combine repeated token lists. Check every expected token with Core's case rules. |

Children of malformed fields are skipped after reporting the parent. This scope
covers header syntax and policy comparisons only. It excludes general URI
validation, cache freshness and browser authorization. No additional routes,
preflights or requests are made. Without `--wire` there is no Wire report.

## Deployment inspection and configuration previews

```sh
vendor/bin/well-known doctor --config=well-known.json --format=json
vendor/bin/well-known registry:info --format=json
vendor/bin/well-known inspect https://example.com --config=well-known.json \
  --configured-only --optional=gpc.json --format=json
```

`registry:info` reports current IANA registrations, handled registrations and
missing suffixes. See the [command reference](docs/commands.md#iana-coverage)
for counting rules.

`inspect` sends GET requests for enabled documents and redirects.
For configured redirects it checks the first status and a single Location
against Core and the configured destination, without following that URL.
For documents it compares the final status, Content-Type and response bytes
to the local plan. Both checks compare Cache-Control, CORS allow headers and
Link with Core's expected values, including absence and duplicate fields.
Header values other than Content-Type are compared literally, so a proxy
that reorders directives can produce a mismatch.
Media type comparison ignores parameter spacing and order, accepts quoted
parameter values, and compares type names, parameter names and charset values
case-insensitively. Required parameters and their values must still match.
Core validates the configured document as part of rendering, including expiry
rules where applicable. A byte mismatch indicates a difference from the local
plan. Use repeatable `--optional=ID` for enabled endpoints whose 404 and 410
responses should be informational. Other checks still apply to those endpoints.
A failed check returns 1. Invalid input or an unavailable transport returns 2.
An empty publication plan returns an empty report without opening a connection.

Inspection requires cURL and PHP process pipes on a Unix-like system. Doctor
reports their absence and the absence of Symfony YAML as capability information.
HTTPS uses the default port and certificate verification. Every hop resolves
the same qualified hostname, rejects non-public answers and pins the connection
to a validated address. Document redirects accept same-origin absolute URLs and simple
root-relative paths. The inspector processes sequential batches of up to 32
endpoints. Each batch has a 10-second budget. Each document permits up to
three redirect hops. Limits include 2 seconds per DNS lookup and
connection setup, and 16 KiB of headers and 256 KiB of body per response.
Reports omit remote header values and response bodies.

```sh
vendor/bin/well-known configure gpc.json --config=well-known.json
vendor/bin/well-known enable gpc.json --config=well-known.json --format=json
vendor/bin/well-known disable gpc.json --config=well-known.json --format=json
vendor/bin/well-known config:diff candidate.json --config=well-known.json --format=json
vendor/bin/well-known config:upgrade --config=well-known.json --format=json
```

The configuration commands print a preview. Review the operations and apply
them in your source file to retain its formatting and comments. Each operation
contains an array of path segments and a proposed value for additions and
replacements. The output can include configuration values. `configure` prompts
for a JSON object of endpoint fields, or accepts it via `--settings`. Supplied
fields replace their previous values and omitted fields are preserved. Activation
uses the core validator. `config:upgrade` proposes adding missing documents and redirects as disabled entries and keeps settings for existing entries.

### IDE authoring schema

Run `well-known init --full --authoring-schema` to print the versioned JSON Schema for editable document and redirect configuration. Use `--profile=security` in place of `--full` to restrict the endpoint list. The existing `--schema` option continues to describe the disabled starter.

Associate the exported file with your JSON or YAML configuration in your editor. Run `well-known validate` with the selected origin and validation profile to assess publication eligibility.

### Configuration input limits

JSON and YAML files are operator-selected local regular files, read through a
bounded stream (262,144 bytes maximum, plus one byte for overflow detection).
Symlinks to regular files remain supported; operators must control the containing
directories. Stream wrappers, directories and special files are unsupported.
These fixed limits are independent of validation profiles: at most 32 value edges
from the root and 10,000 values including the root. Keys do not count as values.
The byte cap bounds parser allocation before the decoded node count is checked;
the node check is not an allocation quota or a CPU deadline. Parser-native depth
checks run before the decoded-tree check. Starter templates (23 disabled
resources, shallow mappings) fit comfortably; large embedded proofs should use
separately managed resources rather than raising these limits.

JSON syntax is validated by ext-json. Duplicate decoded member names at any
object level, including Unicode-escaped equivalent names, are rejected rather
than using last-member-wins behavior. Independent objects may reuse names.

YAML requires a Symfony YAML build exposing the native nesting/alias limits and
`PARSE_EXCEPTION_ON_ALIAS`; older builds fail closed with an upgrade diagnostic.
No object, constant or custom-tag parsing is enabled. Duplicate keys and deprecated
ambiguous syntax are rejected. The supported dialect deliberately excludes any
occurrence of `&`, `*`, `!` or `<<`, even inside quoted strings, comments or block
scalars. This excludes anchors, aliases, merges and tags before parsing. Use JSON
for literal values containing these characters. This is an intentional compatibility
restriction. Symfony's own nesting limit additionally applies to flow/block syntax.
Parse errors do not include input text, filenames or chained parser exceptions.

PHP configuration is trusted executable operator code loaded with `require`,
with no resource sandbox, output suppression or secret-redaction guarantee for
code that prints or logs. Never select PHP files from public uploads or untrusted
sources. The JSON/YAML budgets do not apply to PHP execution. These configuration
rules do not change Core wire parser contracts or qualify a public upload service.

## License

Owner-controlled code and documentation are licensed under the [MIT License](LICENSE).
Third-party material retains its original copyright and license terms.
