# Traffic advice for prefetch proxies

Path `/.well-known/traffic-advice`. **Core level L2**. Disabled by default.

[Traffic Advice](https://buettner.github.io/private-prefetch-proxy/traffic-advice.html) is a provisional proposal dated 12 May 2022. This example asks prefetch proxies to send half their traffic and asks a specific agent to stop. Agents decide whether to comply. Serve the UTF-8 array directly with `application/trafficadvice+json` and no redirect.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/traffic-advice.md) for selector precedence and validation rules.

Start with `vendor/bin/well-known init --profile=publishing --format=json` or save this as `well-known.json`.

```json
{
  "endpoints": {
    "traffic-advice": {
      "enabled": false,
      "mode": "static",
      "entries": [
        {"user_agent": "prefetch-proxy", "fraction": 0.5},
        {"user_agent": "ExampleProxy", "disallow": true}
      ]
    }
  }
}
```

Set `enabled` to true after review. Use `apache` instead of `nginx` for Apache. Run the final command after deployment.

```sh
vendor/bin/well-known describe traffic-advice
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render traffic-advice --config=well-known.json
mkdir -p public state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/state"
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only
```
