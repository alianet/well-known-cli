# API catalog

Publish machine-readable links to your API resources. Clients can follow the catalog’s Linkset to discover information about available APIs.

Path `/.well-known/api-catalog`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/api-catalog.md) for field and protocol requirements.

## Configure and validate

Save this as `well-known.json`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```json
{
  "endpoints": {
    "api-catalog": {
      "enabled": false,
      "mode": "static",
      "anchor": "https://example.com/.well-known/api-catalog",
      "urls": [
        "https://developer.example.com/orders",
        "https://partner.example.net/shipments"
      ]
    }
  }
}
```

For the walkthrough, explicitly set `enabled` to `true` in a scratch copy. Pass the public origin separately.

```sh
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render api-catalog --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com \
  --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=api-catalog --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
```

Keep the state directory outside the public root. Remove `--dry-run` to write the file. Use `apache` instead of `nginx` for an Apache snippet.
Both generated snippets set the Link header from the exact configured anchor for GET and HEAD. Apply the snippet to your HTTPS virtual host and verify both methods. See the [Core static hosting section](https://github.com/alianet/well-known/blob/HEAD/docs/standards/api-catalog.md#static-hosting).

## Development preview

Pass `--validation-profile=development` or `--validation-profile=testing` to each Well-Known command above. For commands that accept `--origin`, supply the preview origin. Set `anchor` to `http://localhost:8085/.well-known/api-catalog` and keep the catalog item URLs HTTPS.

```sh
vendor/bin/well-known validate --config=well-known.json \
  --origin=http://localhost:8085 --validation-profile=development
```

## Example render output

Served as `application/linkset+json; profile="https://www.rfc-editor.org/info/rfc9727"`.

```json
{"linkset":[{"anchor":"https://example.com/.well-known/api-catalog","item":[{"href":"https://developer.example.com/orders"},{"href":"https://partner.example.net/shipments"}]}]}
```

See the [command reference](../commands.md) for other static publication operations.
