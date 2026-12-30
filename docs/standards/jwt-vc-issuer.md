# SD-JWT VC issuer metadata

Path `/.well-known/jwt-vc-issuer`. Publish public verification keys or a URL for a JWK Set.
[SD-JWT VC draft 28, §§3–4](https://datatracker.ietf.org/doc/html/draft-ietf-oauth-sd-jwt-vc-28#section-4)
requires GET and `application/json`. Copy the issuer exactly from the JWT `iss`, including case and any final slash.
Use the publication origin and exactly one of `jwks_uri` or `jwks`. Replace the example values before enabling publication.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/jwt-vc-issuer.md) for validation rules and limitations.

Save this example as `well-known.json`.

```json
{
  "endpoints": {
    "jwt-vc-issuer": {
      "enabled": false,
      "mode": "static",
      "issuer": "https://example.com",
      "jwks_uri": "https://example.com/keys"
    }
  }
}
```

The `identity` profile includes this disabled endpoint. Run `vendor/bin/well-known init --profile=identity` to start.
Static publication requires a root issuer. After configuring and enabling it, run these checks.
Run inspection only against your own deployed site.

```sh
vendor/bin/well-known describe jwt-vc-issuer --capability
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render jwt-vc-issuer --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=jwt-vc-issuer --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only --wire
```

Remove `--dry-run` to write the file. Inspect checks metadata without fetching the key set.
