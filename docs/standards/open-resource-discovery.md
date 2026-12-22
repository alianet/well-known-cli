# Open Resource Discovery (ORD)

Path `/.well-known/open-resource-discovery`. **Core level L2**. Disabled by default.

[ORD 1.18.0](https://github.com/open-resource-discovery/specification/blob/v1.18.0/docs/spec-v1/index.md#ord-configuration-endpoint) lets clients find ORD documents and choose how to access them. Publish only public, tenant-independent metadata. Host the referenced documents separately and verify their permissions before enabling discovery.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/open-resource-discovery.md) for URL and access strategy rules. Serve the configuration as `application/json; charset=utf-8` with `Cache-Control: no-store`.

Start with `vendor/bin/well-known init --profile=publishing --format=json` or save this as `well-known.json`.

```json
{
  "endpoints": {
    "open-resource-discovery": {
      "enabled": false,
      "mode": "static",
      "openResourceDiscoveryV1": {
        "documents": [
          {"url": "/ord/apis.json", "accessStrategies": [{"type": "open"}]}
        ]
      }
    }
  }
}
```

Set `enabled` to true after review. Use `apache` instead of `nginx` for Apache. Run the final command after deployment.

```sh
vendor/bin/well-known describe open-resource-discovery
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render open-resource-discovery --config=well-known.json
mkdir -p public state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/state"
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only
```
