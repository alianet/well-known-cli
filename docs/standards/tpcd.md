# Third-party cookie grace period

`/.well-known/tpcd/grace-period.json` is disabled by default.
IANA marks this registration as deprecated. Validation reports
`deprecated_registration` and allows publication.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/tpcd.md)
for field checks and limitations. Use HTTPS and `application/json`.
Supply a trusted UTF-8 JSON file in `content` (maximum 256 KiB).
Review the file for secrets and replace the example before enabling it.
Set at least one of `FirstPartyOptOutPercentage`, `ThirdPartyOptOutPercentage`
or `SubdomainOptOuts`. Percentages must be 0, 25, 50 or 100. Additional JSON
members are preserved. Only the exact file path is served. Configure the web
server to return 404 for `/.well-known/tpcd` instead of redirecting to a directory.

Path `/.well-known/tpcd/grace-period.json`. Run
`vendor/bin/well-known init --profile=security` or save this as `well-known.json`.

```json
{
  "endpoints": {
    "tpcd/grace-period.json": {
      "enabled": false,
      "mediaType": "application/json",
      "content": "{\"FirstPartyOptOutPercentage\":25}",
      "mode": "static"
    }
  }
}
```

For trusted PHP configuration, assign `file_get_contents(__DIR__ . '/grace-period.json')`
to `content`. Keep the state directory outside the web root.

```sh
vendor/bin/well-known describe tpcd
vendor/bin/well-known describe tpcd/grace-period.json --capability
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render tpcd/grace-period.json --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/well-known-state" --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only
```

`validate --strict` fails on the warning. Remove `--dry-run` to write the file.
For Apache use `server-config apache`. Inspect after deployment. Even a single
extra space produces `content_mismatch`.
