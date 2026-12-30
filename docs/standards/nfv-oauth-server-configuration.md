# ETSI NFV OAuth server metadata

Path `/.well-known/nfv-oauth-server-configuration`. NFV API consumers use this document to locate the token endpoint and public keys and discover server capabilities.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/nfv-oauth-server-configuration.md) for validation rules and limitations.
Replace the sample values before enabling this endpoint.

Run `vendor/bin/well-known init --profile=api` for a disabled template.
For static publication use a root issuer and save the following as `well-known.json`.

```json
{
  "endpoints": {
    "nfv-oauth-server-configuration": {
      "enabled": false,
      "issuer": "https://example.com",
      "token_endpoint": "https://example.com/token",
      "jwks_uri": "https://example.com/keys",
      "response_types_supported": [
        "token nfv_token"
      ],
      "grant_types_supported": [
        "client_credentials"
      ],
      "nfv_token_signing_alg_values_supported": [
        "RS256"
      ],
      "tls_client_certificate_bound_access_tokens": true
    }
  }
}
```

Set `enabled` to `true` in your deployment copy. Validate the issuer against the public origin.

```sh
vendor/bin/well-known describe nfv-oauth-server-configuration --capability
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render nfv-oauth-server-configuration --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=nfv-oauth-server-configuration --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
```

Remove `--dry-run` to write the file. Serve it as `application/json` with the generated headers.
After deployment, run `vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only` against your own site.
Use a dynamic adapter for an issuer such as `https://example.com/team`.
