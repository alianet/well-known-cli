# UMA 2.0 authorization server metadata

Path `/.well-known/uma2-configuration`. Discover the authorization server, its optional claims interaction endpoint and supported UMA profile URIs.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/uma2-configuration.md) for validation rules and limitations.
Replace the sample values before enabling this endpoint.

Run `vendor/bin/well-known init --profile=api` for a disabled template.
For static publication use a root issuer and save the following as `well-known.json`.

```json
{
  "endpoints": {
    "uma2-configuration": {
      "enabled": false,
      "issuer": "https://example.com",
      "authorization_endpoint": "https://example.com/authorize",
      "token_endpoint": "https://example.com/token",
      "response_types_supported": ["code"],
      "grant_types_supported": ["authorization_code", "urn:ietf:params:oauth:grant-type:uma-ticket"],
      "claims_interaction_endpoint": "https://example.com/claims",
      "uma_profiles_supported": ["https://example.com/profiles/bearer"]
    }
  }
}
```

Set `enabled` to `true` in your deployment copy. Validate the issuer against the public origin.

```sh
vendor/bin/well-known describe uma2-configuration --capability
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render uma2-configuration --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=uma2-configuration --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
```

Remove `--dry-run` to write the file. Serve it as `application/json` with the generated headers.
After deployment, run `vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only` against your own site.
Use a dynamic adapter for an issuer such as `https://example.com/team`.
