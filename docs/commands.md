# Command reference

Run `vendor/bin/well-known COMMAND --help` for option syntax.

| Command | Options and behavior |
| --- | --- |
| `commands` | List available commands. Also the default when invoked without a command. |
| `list` | List offline IANA entries and vendor extensions with Core levels, modes and paths. Use `--format=json` for structured output. |
| `describe ID` | Show the entry and capabilities for an exact registry suffix. Concrete-only IDs prompt for `--capability`. Supports `--format=json`. |
| `describe ID --capability` | Show an exact concrete resource profile, its managed Core modes and optional registration link. Supports `--format=json`. |
| `search TERM` | Find suffixes containing a case-insensitive substring. Supports `--format=json`. |
| `registry:info` | Show [IANA coverage](#iana-coverage), catalog level and static definitions. Supports `--format=json`. |
| `init` | Print a disabled template. Specify exactly one of `--full` and `--profile=NAME`. Use `--format=json` for JSON or `--schema` for the template schema. |
| `profile [NAME]` | List profiles or print a named disabled template. Supports `--format=json`. |
| `validate` | Validate documents and redirects from `--config=FILE`. Add `--origin=PUBLIC_ORIGIN` to assess static publication. Use `--mode=dynamic` for HTTP publishing assessment and `--strict` to fail on warnings. |
| `render ID` | Write the rendered bytes for an enabled endpoint from `--config=FILE` to stdout. |
| `generate` | Publish managed files. Use repeatable `--only=ID` to select endpoints. `--dry-run`, `--diff` and `--check` are read-only. `--force` returns 2. |
| `status` | Show pending publication and cleanup changes. |
| `clean` | Remove stale managed files. `--dry-run` previews cleanup. |
| `server-config apache\|nginx` | Print exact document and redirect rules for `--config=FILE` and `--origin=PUBLIC_ORIGIN`. Opt in to the legacy security.txt redirect with `--legacy-security-redirect`. |
| `inspect HTTPS_URL [--wire]` | Check document responses and configured redirects from `--config=FILE`. `--configured-only` selects the supported scope. Repeat `--optional=ID` to treat that endpoint's 404 or 410 as informational. Add `--wire` to assess the final document bytes and recipient header rules with [Core Wire](../README.md#wire-document-inspection). Supports `--format=json`. |
| `doctor` | Report local capabilities and assess an optional `--config=FILE`. Accepts the same assessment options as `validate` and supports `--format=json`. |
| `configure ID` | Preview updating endpoint fields in `--config=FILE`. Supply `--settings=JSON` or enter the object at the prompt. Supports `--format=json`. |
| `enable ID` | Preview enabling and validating the endpoint in `--config=FILE`. Supports `--format=json`. |
| `disable ID` | Preview disabling the endpoint in `--config=FILE`. Supports `--format=json`. |
| `config:diff CANDIDATE` | Compare `--config=FILE` with another local configuration. Supports `--format=json`. |
| `config:upgrade` | Preview adding missing documents and redirects as disabled entries to `--config=FILE`. Supports `--format=json`. |

For `generate`, `status` and `clean`, supply `--config=FILE`,
`--origin=PUBLIC_ORIGIN`, `--output=PUBLIC_ROOT` and `--state-dir=PRIVATE_DIR`.
Both directories must exist. Keep the state directory outside the public root.
Review proposed configuration changes before applying them to the source file.

The `validate`, `doctor`, `render`, `generate`, `status`, `clean` and
`server-config` commands accept `--validation-profile=strict|development|testing`.
The default is `strict`. `validate` and `doctor` without `--origin` check fields only in
all profiles. `render` applies field rules and writes the configured values
verbatim. It does not evaluate origin binding or publication mode.

With `--origin`, the default mode is `static`. For example, an enabled OAuth
protected resource with `resource: https://example.com/Tenant/` yields the
following diagnostic and exits 1.

```text
error oauth-protected-resource resource unsupported_static_path Use HTTP publishing for discovery identifiers with a path. [https://www.rfc-editor.org/rfc/rfc9728.html]
Publication mode: static
Document validity: valid
Environment acceptance (strict): rejected
Standards compliance: failed local checks
Production readiness: unverified
```

`validate --mode=dynamic --origin=https://example.com` accepts this
configuration for HTTP publishing. Document generation remains static. Selecting an assessment mode does not change it. `generate` and
its dry run still reject the path with exit 2. `doctor --format=json` includes
an `assessments` list with per-resource statuses and diagnostics when a
configuration is supplied. `--strict` is a warning-as-error switch for
`validate` and `doctor`. The validation profile controls the rules being
assessed. A preview can be locally accepted while the strict local checks
fail. Production readiness is always unverified by these commands.

Run `init --profile=redirects --authoring-schema` to see editable settings for
[discovery redirects](../README.md#discovery-redirects). Supply only `location`
to `configure`. Use `--origin` with `doctor`
to include redirect assessments. WebFinger requires an application provider.

`server-config` uses Core’s static response policies. See the [static server instructions](../README.md#apache-and-nginx-configuration)
for HTTP behavior and virtual-host requirements.

For `inspect --wire`, both text and JSON include `wire.outcome` for the body
and `wire.headers.outcome` for [recipient checks](../README.md#wire-response-headers),
each with a sibling `codes` list. A header error or unverified check exits 1.
Warnings alone preserve exit 0. Deployment or parser failures still exit 1.
Missing Core Wire APIs exit 2 before network access.

Exit code 0 indicates success. Code 1 indicates an unsuccessful operation
or pending publication changes with `generate --check`. Code 2 indicates
invalid input or an unavailable inspection transport. Symfony Console
handles argument parsing errors.

See the [README](../README.md) for deployment examples, optional dependencies,
and the inspection scope.

## IANA coverage

Run `well-known registry:info --format=json` for `ianaEntries`, `handledEntries`
and `missingEntries` (an ordered array of exact suffixes). Text mode prints
the same fields. Matrix counts once across both paths. Vendor entries, local
conventions and archived removals stay outside the IANA total. Missing support
does not change the command exit code.

### Service forwarding

Add `--services=services.json` to `server-config apache`
or `server-config nginx`. Keep the normal `--config` and `--origin` options.
For service-only hosting use `{}` as the document configuration. The separate
operator file maps reserved suffixes to fixed upstream origins, for example
`{"est":"https://backend:8443"}` on an isolated local network. Only configured
namespaces are proxied. The CLI makes no upstream connection.
For [HOBA](standards/hoba.md), proxy only register, logout and getchal to a trusted HTTPS backend.
For [WebRTC IdP proxy](standards/idp-proxy.md), set an HTTPS upstream and an optional list of protocols.
For [Looking Glass](standards/looking-glass.md), set the HTTPS origin of a trusted v1 application.
For [CoRE simple registration](standards/rd.md), use `describe rd`. HTTP delegation is unavailable.
For [Thread](standards/thread.md), delegate only the exact path for HTTP deployments. The format is not validated.
For [genid](standards/genid.md), only a single canonical identifier segment is proxied.
For [PKI validation](standards/pki-validation.md), delegate a single CA filename to an isolated backend.
For [OHTTP](standards/ohttp-gateway.md), delegate only the exact gateway path to an isolated HTTPS upstream.
For [STUN keys](standards/stun-key.md), require mutual TLS and application authorization on the exact service path.

For [ni](standards/ni.md), only supported algorithm and digest pairs are proxied.

Use a trusted destination. Paths, userinfo, variables, query strings, fragments
and the public origin itself are rejected. Verify DNS and avoid indirect loops.
[Mercure](standards/mercure.md) proxies the exact hub path with streaming enabled. Review virtual host logging before use.

[MASQUE](standards/masque.md) delegates HTTP/1.1 upgrades on two raw paths
with specific percent escapes, a trailing slash and no query.
For ordinary prefix proxies the upstream receives the well-known path and query. Only canonical ASCII
unreserved path segments are accepted, without empty segments, percent escapes
or dot traversal. The upstream must validate methods, parameters, body size,
authorization and responses. Do not trust client forwarding headers.

Enable Apache mod_proxy, mod_proxy_http, mod_headers and mod_rewrite. For HTTPS
upstreams configure mod_ssl and SSLProxyCACertificateFile or the Nginx
proxy_ssl_trusted_certificate directive in the enclosing host. The snippet
enables peer verification. Keep static handlers and competing proxy rules out
of delegated namespaces. Test the final virtual host before deployment.
