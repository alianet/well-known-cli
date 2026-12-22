# Network probe description

Path `/.well-known/probing.txt`. **Core level L2**. Disabled by default.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/probing.txt.md) for validation and transport limits.

Use this file to tell recipients what your network measurements do and how to reach the operator. Replace all examples and choose a future expiry before enabling publication.

[RFC 9511 §2.2](https://www.rfc-editor.org/rfc/rfc9511.html#section-2.2) recommends all five fields. The [RFC 9116 grammar](https://www.rfc-editor.org/rfc/rfc9116.html#section-4) requires at least one contact and exactly one expiry. Supply ordered HTTPS, mailto or tel URIs and a future RFC 3339 timestamp. Renew within a year and regenerate static files before expiry.

Optional `canonical` must include the exact public URL when set. Use one nonblank line for `description` and a list of language tags such as `en` or `pl-PL` for `preferred_languages`. Review the text for sensitive information.

Start with `vendor/bin/well-known init --profile=publishing --format=json` or save this as `well-known.json`.

```json
{
  "endpoints": {
    "probing.txt": {
      "enabled": false,
      "mode": "static",
      "contact": ["mailto:lab@example.com"],
      "expires": "2030-01-01T00:00:00Z",
      "canonical": ["https://example.com/.well-known/probing.txt"],
      "preferred_languages": ["en", "pl"],
      "description": "We measure IPv6 reachability."
    }
  }
}
```

Set `enabled` to true after review. Use `apache` instead of `nginx` for Apache. Run the final command after deployment.

```sh
vendor/bin/well-known describe probing.txt
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render probing.txt --config=well-known.json
mkdir -p public state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/state"
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only
```
