# apple-app-site-association

Associate an Apple app with website content and other supported domain services. Universal Links use these rules to decide which URLs to open in the app.

Path `/.well-known/apple-app-site-association`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/apple-app-site-association.md) for field and protocol requirements.

## Configure and validate

Save this as `well-known.json`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```json
{
  "endpoints": {
    "apple-app-site-association": {
      "enabled": false,
      "mode": "static",
      "applinks": {
        "details": [
          {
            "appIDs": [
              "ABCDE12345.com.example.app"
            ],
            "components": [
              {
                "/": "/help/website/*",
                "exclude": true
              },
              {
                "/": "/help/*",
                "?": {
                  "article": "?*"
                }
              }
            ]
          }
        ]
      }
    }
  }
}
```

For the walkthrough, explicitly set `enabled` to `true` in a scratch copy. Pass the public origin separately.

```sh
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render apple-app-site-association --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com \
  --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=apple-app-site-association --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
```

Keep the state directory outside the public root. Remove `--dry-run` to write the file. Use `apache` instead of `nginx` for an Apache snippet.

## Development preview

Pass `--validation-profile=development` or `--validation-profile=testing` to each Well-Known command above. For commands that accept `--origin`, supply the preview origin.

```sh
vendor/bin/well-known validate --config=well-known.json \
  --origin=http://localhost:8085 --validation-profile=development
```

## Example render output

Served as `application/json`.

```json
{"applinks":{"details":[{"appIDs":["ABCDE12345.com.example.app"],"components":[{"/":"/help/website/*","exclude":true},{"/":"/help/*","?":{"article":"?*"}}]}]}}
```

See the [command reference](../commands.md) for other static publication operations.
