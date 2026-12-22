# CSV metadata locations

Path `/.well-known/csvm`. **Core level L2**. Disabled by default.

[W3C CSVW Model §5.3](https://www.w3.org/TR/tabular-data-model/#default-locations-and-site-wide-location-configuration) lets CSV readers try metadata locations in order. The example lists the defaults readers use after a 4xx or 5xx response. A custom list replaces both defaults. Keep them at the end if you want them as fallbacks.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/csvm.md) for validation and transport limits.

Start with `vendor/bin/well-known init --profile=publishing --format=json` or save this as `well-known.json`.

```json
{
  "endpoints": {
    "csvm": {
      "enabled": false,
      "mode": "static",
      "templates": [
        "{+url}-metadata.json",
        "csv-metadata.json"
      ]
    }
  }
}
```

Set `enabled` to true after review. Use `apache` instead of `nginx` for Apache. Run the final command after deployment.

```sh
vendor/bin/well-known describe csvm
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render csvm --config=well-known.json
mkdir -p public state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/state"
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only
```
