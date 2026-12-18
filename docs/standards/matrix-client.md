# Matrix client discovery

Point Matrix clients toward the client API and optionally an identity server. Use discovery when those services run at a different origin from the Matrix server name.

Path `/.well-known/matrix/client`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/matrix-client.md) for field and protocol requirements.

## Configure and validate

Save this as `well-known.json`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```json
{
  "endpoints": {
    "matrix/client": {
      "enabled": false,
      "mode": "static",
      "homeserver": "https://matrix.example.com:8448/client/",
      "identity_server": "https://identity.example.com"
    }
  }
}
```

For the walkthrough, explicitly set `enabled` to `true` in a scratch copy. Pass the public origin separately.

```sh
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render matrix/client --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com \
  --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=matrix/client --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
```

Keep the state directory outside the public root. Remove `--dry-run` to write the file. Use `apache` instead of `nginx` for an Apache snippet.
Both snippets set CORS, the 300-second cache and the route-specific 204 response to OPTIONS. See the [Core Matrix client guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/matrix-client.md).

## Development preview

Pass `--validation-profile=development` or `--validation-profile=testing` to each Well-Known command above. For commands that accept `--origin`, supply the preview origin. HTTP base URLs are also accepted with warnings in these profiles.

```sh
vendor/bin/well-known validate --config=well-known.json \
  --origin=http://localhost:8085 --validation-profile=development
```

## Example render output

Served as `application/json`.

```json
{"m.homeserver":{"base_url":"https://matrix.example.com:8448/client/"},"m.identity_server":{"base_url":"https://identity.example.com"}}
```

The renderer emits this body without a trailing newline.

See the [command reference](../commands.md) for other static publication operations.
