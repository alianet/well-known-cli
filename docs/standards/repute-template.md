# Reputation query templates

Path `/.well-known/repute-template`. **Core level L2**. Disabled by default.

[RFC 7072 §§3.2–3.5](https://www.rfc-editor.org/rfc/rfc7072.html#section-3.2) lets clients discover how to query a reputation service. List templates in preference order. Enable only after testing the corresponding query endpoints.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/repute-template.md) for validation and transport limits.

Start with `vendor/bin/well-known init --profile=publishing --format=json` or save this as `well-known.json`.

```json
{
  "endpoints": {
    "repute-template": {
      "enabled": false,
      "mode": "static",
      "templates": [
        "https://{service}/{application}/{subject}{?assertion}",
        "http://{service}/{application}/{subject}/{assertion}"
      ]
    }
  }
}
```

Set `enabled` to true after review. Use `apache` instead of `nginx` for Apache. Run the final command after deployment.

```sh
vendor/bin/well-known describe repute-template
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render repute-template --config=well-known.json
mkdir -p public state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/state"
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only
```
