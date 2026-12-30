# Changelog

## Unreleased

## 0.3.0 — 2026-12-30

- Require Core `^0.3.0` for the expanded publication catalog and Wire inspection.
  Projects using Core 0.2.x should stay on CLI 0.2.x.
  See the [upgrade guide](README.md#upgrading-from-cli-02x-to-030).

- Add [`inspect --wire`](README.md#wire-document-inspection) to check the final
  response body and headers without extra requests. The option adds diagnostic
  codes to text and JSON reports. A failed Wire check can change the exit code
  from 0 to 1.

- Add opt-in [GNAP discovery for resource servers](docs/standards/gnap-as-rs.md).

- Add opt-in [ETSI NFV OAuth server metadata](docs/standards/nfv-oauth-server-configuration.md).

- Add a disabled identity template for the [Privacy Pass issuer directory](docs/standards/private-token-issuer-directory.md).

- Add OpenID Federation to the identity profile and document JWT publication.

- Add opt-in [DID Configuration](docs/standards/did-configuration.json.md) for domain linkage credentials.

- Add opt-in [SSF 1.0 transmitter metadata](docs/standards/ssf-configuration.md).
- Add [UMA 2.0 discovery](docs/standards/uma2-configuration.md) to the API profile.

- Add opt-in [SD-JWT VC issuer metadata](docs/standards/jwt-vc-issuer.md) with inline or referenced public keys.

## 0.2.0 — 2026-12-22

**Upgrade requirement** — CLI 0.2.0 requires Core `^0.2.0`. See the
[release notes](docs/releases/0.2.0.md) for upgrade instructions.

### Static publishing

- Support ORD 1.18.0 configuration at `/.well-known/open-resource-discovery` (L2).
- Support traffic advice for prefetch proxies at `/.well-known/traffic-advice` (L2).
- Support Terraform remote service discovery and login metadata at `/.well-known/terraform.json` (L2).
- Support Tor relay RSA fingerprints and Ed25519 public master keys under `/.well-known/tor-relay/` (L2).
- Support Internet Computer custom domains at `/.well-known/ic-domains` (L2).
- Support CSV metadata location templates at `/.well-known/csvm` (L2).
- Support RFC 7072 reputation query templates at `/.well-known/repute-template` (L2).
- Support RFC 9511 probe descriptions at `/.well-known/probing.txt` (L2).
- Include trust.txt in the publishing profile and static publishing commands.
- Include dnt-policy.txt in the website profile and static publishing commands.
- Include the TPCD grace period file in the security profile and static publishing commands.
- Include related-website-set.json in the security profile and static publishing commands.
- Include supplied Privacy Sandbox attestations in the security profile and static publishing commands.
- Include mud in the security profile and publish supplied files with their selected media type.
- Support http-opportunistic in the security profile and static publishing commands.

### Service validation and forwarding

- Validate and proxy the STUN key service over mutually authenticated HTTPS.
- Describe Thread and validate optional HTTP delegation for its exact path.
- Describe CoRE Resource Directory simple registration and reject HTTP proxies for `rd`.
- Describe, validate and proxy individual pki-validation filenames.
- Describe, validate and proxy the exact OHTTP gateway path.
- Describe, validate and proxy canonical RFC 6920 object names.
- Validate Mercure hub origins and proxy unbuffered event streams.
- Validate MASQUE delegation and generate HTTP/1.1 Upgrade rules for Apache and Nginx.
- Describe, validate and proxy Looking Glass v1 command paths.
- Validate and proxy configured WebRTC IdP protocol paths.
- Describe, validate and proxy the three HOBA POST operations.
- Describe, validate and proxy single-segment genid lookups.
- Validate and proxy exact EST operation paths with optional CA labels.
- Describe EDHOC and reject HTTP proxy and document settings.
- Describe DOTS and reject HTTP publication and proxy settings.
- Describe and proxy cyclic trigger requests on the exact go path.
- Describe CoAP-EAP and reject HTTP proxy and document settings.
- Validate and delegate the CoAP WebSocket handshake on its exact path.
- Validate and proxy CMP paths for configured certificate profiles.
- Describe BRSKI and proxy only registered operations to a validated upstream.
- Describe external BACnet/WS discovery and validate and proxy its exact path.
- Describe appspecific and validate and proxy individual reverse DNS file names.
- Describe ACME HTTP-01 and validate service proxy targets with `validate --services`.
- Forward explicit service namespaces with `server-config --services` and reserve all 23 service paths against static publication.

### Registry, configuration and inspection

- Require Core `^0.2.0`. Projects that keep Core 0.1.x should stay on CLI 0.1.x.
- Report IANA coverage in `registry:info`.
- Check the guide index, shared guide text and README rows against installed Core during QA.
- Configure, validate and inspect CalDAV, CardDAV and change-password redirects
  with Core's new route configuration API. Generate Apache and Nginx rules.
- Show implementation levels, modes and paths alongside registry metadata.
  Suggest `--capability` for concrete-only IDs and explain WebFinger hosting.
- Add identity, matrix, publishing and redirects profiles while preserving
  existing named selections.
- Inspect deployments in batches of up to 32 with a 10-second budget per batch.
  Cache-Control, CORS, Link and redirect mismatches now fail inspection.

## 0.1.0 — 2026-12-18

- Report the installed Composer package version with `--version`.
- Compare deployment media types independently of parameter spacing, quoting
  and order, including empty parameter slots and trailing semicolons.
- Browse the bundled IANA registry and vendor extensions. Print disabled
  configuration templates, named profiles, and a template schema.
- Validate and render static documents with core. Preview, check, generate,
  and clean managed files using the core publication plan and manifest.
- Print Apache and Nginx snippets for the configured static endpoints.
- Inspect configured HTTPS deployments and preview configuration changes
  through the CLI. Use doctor to check optional capabilities.
- Accept PHP and JSON configuration, with Symfony YAML available as an
  optional dependency for YAML input.

Force-overwrite remains unavailable. Requires released Core ^0.1.0.
