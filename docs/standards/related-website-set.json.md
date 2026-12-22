# Related Website Sets

`/.well-known/related-website-set.json` is disabled by default.
IANA marks this registration as deprecated. Validation reports
`deprecated_registration` and allows publication.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/related-website-set.json.md)
for field checks and limitations. Use HTTPS and `application/json`.
Supply a trusted UTF-8 JSON file in `content` (maximum 256 KiB).
Review the file for secrets and replace the example before enabling it.
This example is for a member at `https://example.com`. It must point to a
different primary. To publish a primary file, set `role` to `primary` alongside
`mediaType` and match the publishing origin. Core preserves the original bytes.

Path `/.well-known/related-website-set.json`. Run
`vendor/bin/well-known init --profile=security` or save this as `well-known.json`.

```json
{
  "endpoints": {
    "related-website-set.json": {
      "enabled": false,
      "mediaType": "application/json",
      "content": "{\"primary\":\"https://owner.example\"}",
      "mode": "static"
    }
  }
}
```

For trusted PHP configuration, assign `file_get_contents(__DIR__ . '/related-website-set.json')`
to `content`. Keep the state directory outside the web root.

```sh
vendor/bin/well-known describe related-website-set.json
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render related-website-set.json --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/well-known-state" --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only
```

`validate --strict` fails on the warning. Remove `--dry-run` to write the file.
For Apache use `server-config apache`. Inspect after deployment. Even a single
extra space produces `content_mismatch`.
