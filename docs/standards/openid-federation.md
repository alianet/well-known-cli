# OpenID Federation Entity Configuration

Publish a supplied, self-issued Entity Configuration JWT without changing its bytes.

Path `/.well-known/openid-federation`. Replace the disabled example with a verified public JWT before enabling publication. Its sample signature and key are synthetic. Rotate before `exp`. Never supply a private key.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/openid-federation.md) for validation limits. Serve as `application/entity-statement+jwt` with `Cache-Control: no-store`.

Start with `vendor/bin/well-known init --profile=identity --format=json` and save the configuration as `well-known.json`.

```json
{
  "endpoints": {
    "openid-federation": {
      "enabled": false,
      "content": "eyJ0eXAiOiJlbnRpdHktc3RhdGVtZW50K2p3dCIsImFsZyI6IkVkRFNBIiwia2lkIjoiZGVtbyJ9.eyJpc3MiOiJodHRwczovL2V4YW1wbGUuY29tIiwic3ViIjoiaHR0cHM6Ly9leGFtcGxlLmNvbSIsImlhdCI6MTcwMDAwMDAwMCwiZXhwIjo0MTAyNDQ0ODAwLCJqd2tzIjp7ImtleXMiOlt7ImtpZCI6ImRlbW8iLCJrdHkiOiJPS1AiLCJjcnYiOiJFZDI1NTE5IiwieCI6IkFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUEifV19fQ.ZGVtbw"
    }
  }
}
```

Set `enabled` to true after replacing the token. Render writes the full token to stdout. Keep it out of build logs.

```sh
vendor/bin/well-known describe openid-federation --capability
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render openid-federation --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=openid-federation --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
```

Remove `--dry-run` to write the file. Serve it as `application/entity-statement+jwt` with the generated headers.
After deployment, run `vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only` against your own site.

For an entity such as `https://example.com/tenant/op`, use dynamic HTTP publication at `/tenant/op/.well-known/openid-federation`. Static generation supports root entities only.
