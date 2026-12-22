# Privacy Sandbox attestations

`/.well-known/privacy-sandbox-attestations.json` is disabled by default.
IANA marks this registration as deprecated. Validation reports
`deprecated_registration` and allows publication.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/privacy-sandbox-attestations.json.md)
for field checks and limitations. Use HTTPS and `application/json`.
Supply the original public Google file as a string in `content` (maximum 256 KiB).
Review the file for secrets. Replace the synthetic example before enabling it.
Keep all whitespace, including the final newline.

Path `/.well-known/privacy-sandbox-attestations.json`. Run
`vendor/bin/well-known init --profile=security` or save this as `well-known.json`.

```json
{
  "endpoints": {
    "privacy-sandbox-attestations.json": {
      "enabled": false,
      "mediaType": "application/json",
      "content": "{\"attestation_parser_version\":1,\"attestation_version\":1,\"privacy_policy\":\"https://example.com/privacy\",\"ownership_token\":\"sample\",\"issued_seconds_since_epoch\":1700000000,\"expiry_seconds_since_epoch\":1800000000,\"enrollment_id\":\"demo\",\"platform_attestations\":{\"web\":{\"topics_api\":[{\"ServiceNotUsedForIdentifyingUserAcrossSites\":true}]}}}",
      "mode": "static"
    }
  }
}
```

For trusted PHP configuration, assign `file_get_contents(__DIR__ . '/privacy-sandbox-attestations.json')`
to `content`. Keep the state directory outside the web root.

```sh
vendor/bin/well-known describe privacy-sandbox-attestations.json
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render privacy-sandbox-attestations.json --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/well-known-state" --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only
```

`validate --strict` fails on the warning. Remove `--dry-run` to write the file.
For Apache use `server-config apache`. Inspect after deployment. Even a single
extra space produces `content_mismatch`.
