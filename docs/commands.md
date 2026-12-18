# Command reference

Run `vendor/bin/well-known COMMAND --help` for option syntax.

| Command | Options and behavior |
| --- | --- |
| `commands` | List available commands. Also the default when invoked without a command. |
| `list` | List offline IANA entries and vendor extensions. Use `--format=json` for structured output. |
| `describe ID` | Show the entry for an exact registry suffix. Supports `--format=json`. |
| `describe ID --capability` | Show an exact concrete resource profile, its managed Core modes and optional registration link. Requires Core with the resource capability API. Supports `--format=json`. |
| `search TERM` | Find suffixes containing a case-insensitive substring. Supports `--format=json`. |
| `registry:info` | Summarize the bundled catalog (L0) and static definitions. Supports `--format=json`. |
| `init` | Print a disabled template. Specify exactly one of `--full` and `--profile=NAME`. Use `--format=json` for JSON or `--schema` for the template schema. |
| `profile [NAME]` | List profiles or print a named disabled template. Supports `--format=json`. |
| `validate` | Validate enabled documents from `--config=FILE`. Add `--origin=PUBLIC_ORIGIN` to assess static publication. Use `--mode=dynamic` for HTTP publishing assessment and `--strict` to fail on warnings. |
| `render ID` | Write the rendered bytes for an enabled endpoint from `--config=FILE` to stdout. |
| `generate` | Publish managed files. Use repeatable `--only=ID` to select endpoints. `--dry-run`, `--diff` and `--check` are read-only. `--force` returns 2. |
| `status` | Show pending publication and cleanup changes. |
| `clean` | Remove stale managed files. `--dry-run` previews cleanup. |
| `server-config apache\|nginx` | Print a static server snippet for `--config=FILE` and `--origin=PUBLIC_ORIGIN`. Opt in to the legacy security.txt redirect with `--legacy-security-redirect`. |
| `inspect HTTPS_URL` | Check enabled static resources from `--config=FILE`. `--configured-only` selects the supported scope. Repeat `--optional=ID` to treat that endpoint's 404 or 410 as informational. Supports `--format=json`. |
| `doctor` | Report local capabilities and assess an optional `--config=FILE`. Accepts the same assessment options as `validate` and supports `--format=json`. |
| `configure ID` | Preview updating endpoint fields in `--config=FILE`. Supply `--settings=JSON` or enter the object at the prompt. Supports `--format=json`. |
| `enable ID` | Preview enabling and validating the endpoint in `--config=FILE`. Supports `--format=json`. |
| `disable ID` | Preview disabling the endpoint in `--config=FILE`. Supports `--format=json`. |
| `config:diff CANDIDATE` | Compare `--config=FILE` with another local configuration. Supports `--format=json`. |
| `config:upgrade` | Preview adding missing static definitions as disabled entries to `--config=FILE`. Supports `--format=json`. |

For `generate`, `status` and `clean`, supply `--config=FILE`,
`--origin=PUBLIC_ORIGIN`, `--output=PUBLIC_ROOT` and `--state-dir=PRIVATE_DIR`.
Both directories must exist. Keep the state directory outside the public root.
Review proposed configuration changes before applying them to the source file.

The `validate`, `doctor`, `render`, `generate`, `status`, `clean` and
`server-config` commands accept `--validation-profile=strict|development|testing`.
The default is `strict`. With a Core version that provides publication
assessment, `validate` and `doctor` without `--origin` check fields only in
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
configuration for HTTP publishing. The CLI configuration remains a static
template. Selecting an assessment mode does not change it. `generate` and
its dry run still reject the path with exit 2. `doctor --format=json` includes
an `assessments` list with per-resource statuses and diagnostics when a
configuration is supplied. `--strict` is a warning-as-error switch for
`validate` and `doctor`. The validation profile controls the rules being
assessed. A preview can be locally accepted while the strict local checks
fail. Production readiness is always unverified by these commands.

Earlier compatible versions of Core retain legacy validation and field-only
doctor behavior. Upgrade Core to use dynamic assessment, mode-aware static
diagnostics and contextual doctor output.

For nonempty plans, `server-config` requires a Core version that provides
static response policies. See the [static server instructions](../README.md#apache-and-nginx-configuration)
for HTTP behavior and virtual-host requirements.

Exit code 0 indicates success. Code 1 indicates an unsuccessful operation
or pending publication changes with `generate --check`. Code 2 indicates
invalid input or an unavailable inspection transport. Symfony Console
handles argument parsing errors.

See the [README](../README.md) for deployment examples, optional dependencies,
and the inspection scope.
