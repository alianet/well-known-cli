# Privacy Pass issuer directory

Path `/.well-known/private-token-issuer-directory`. Clients discover the request URL and ordered public keys for Privacy Pass issuance.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/private-token-issuer-directory.md) for validation rules and limitations.
Replace the sample public point before enabling. Keep keys in preference order and retain base64url padding.
Serve the directory as `application/private-token-issuer-directory` over HTTPS with `Cache-Control: public, max-age=300`.

Run `vendor/bin/well-known init --profile=identity` for a disabled template. Save as `well-known.json`.

```json
{
  "endpoints": {
    "private-token-issuer-directory": {
      "enabled": false,
      "issuer-request-uri": "/request",
      "token-keys": [
        {
          "token-type": 1,
          "token-key": "A6qHyiK-iwU3jrHHHvMgrXRuHTtii6ebmFn3QeCCVCo4VQLyXb9VKWw6VF44cnYKtw=="
        }
      ]
    }
  }
}
```

Enable the endpoint in your deployment copy.

```sh
vendor/bin/well-known describe private-token-issuer-directory --capability
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render private-token-issuer-directory --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=private-token-issuer-directory --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
```

Remove `--dry-run` to write the file. Serve it with the generated headers.
After deployment, run `vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only` against your own site.
