# Internet Computer custom domains

Path `/.well-known/ic-domains`. **Core level L2**. Disabled by default.

[ICP Custom domains, steps 2 and 3](https://docs.internetcomputer.org/guides/frontends/custom-domains/) describe a public ownership file with one custom domain per line. Replace the examples with domains you control. Serve the file at the canister origin, which can differ from the listed domains. Verify the deployed file before registering. DNS setup, deployment, registration and TLS provisioning are separate steps.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/ic-domains.md) for validation and transport limits.

Start with `vendor/bin/well-known init --profile=publishing --format=json` or save this as `well-known.json`.

```json
{
  "endpoints": {
    "ic-domains": {
      "enabled": false,
      "mode": "static",
      "domains": [
        "app.example.com",
        "www.example.com"
      ]
    }
  }
}
```

Set `enabled` to true after review. Use `apache` instead of `nginx` for Apache. Run the final command after deployment.

```sh
vendor/bin/well-known describe ic-domains
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render ic-domains --config=well-known.json
mkdir -p public state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/state"
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only
```
