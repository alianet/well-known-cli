# Manufacturer Usage Description (MUD)

Core serves only `/.well-known/mud` for legacy deployments. The endpoint starts
disabled. Validation reports `deprecated_registration` and permits publication.

Path `/.well-known/mud`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/mud.md)
for the registration history and limits. Supply a reviewed UTF-8 JSON object
of at most 256 KiB as `content`. Choose `application/mud+json` or `application/json`
explicitly. Replace the empty example before enabling it. The operator validates
the MUD model and signatures. Use HTTPS in strict mode.

Start with `vendor/bin/well-known init --profile=security` or save this as
`well-known.json`.

```json
{
  "endpoints": {
    "mud": {
      "enabled": false,
      "mode": "static",
      "mediaType": "application/mud+json",
      "content": "{}"
    }
  }
}
```

For a trusted PHP configuration, set `content` to
`file_get_contents(__DIR__ . '/public-device.json')`. A path string alone
will fail JSON validation. Keep the state directory outside the web root.

```sh
vendor/bin/well-known describe mud
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render mud --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com \
  --output="$PWD/public" --state-dir="$PWD/well-known-state" --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only
```

Validation with `--strict` fails on the withdrawal warning. Remove `--dry-run`
to generate the file. For Apache use `server-config apache`. Run inspection
after deployment to compare the exact bytes, selected media type and headers.
