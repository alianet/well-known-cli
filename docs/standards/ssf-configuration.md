# Shared Signals Framework transmitter metadata

Path `/.well-known/ssf-configuration`. Receivers use this JSON document to discover a transmitter and its stream management endpoints.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/ssf-configuration.md) for validation rules and limitations.
Replace the sample values before enabling this endpoint.

Run `vendor/bin/well-known init --profile=api` for a disabled template.
For static publication use a root issuer and save the following as `well-known.json`.

```json
{
  "endpoints": {
    "ssf-configuration": {
      "enabled": false,
      "issuer": "https://example.com",
      "spec_version": "1_0",
      "jwks_uri": "https://example.com/keys",
      "delivery_methods_supported": ["urn:ietf:rfc:8935"]
    }
  }
}
```

Set `enabled` to `true` in your deployment copy. Validate the issuer against the public origin.

```sh
vendor/bin/well-known describe ssf-configuration --capability
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render ssf-configuration --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=ssf-configuration --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
```

Remove `--dry-run` to write the file. Serve it as `application/json` with the generated headers.
After deployment, run `vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only` against your own site.
Use a dynamic adapter for an issuer such as `https://example.com/team`.
