# Matrix server discovery

Delegate Matrix federation connections to a destination host and optional port. Use it when the public Matrix server name and federation listener differ.

Path `/.well-known/matrix/server`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/matrix-server.md) for field and protocol requirements.

## Configure and validate

Save this as `well-known.json`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```json
{
  "endpoints": {
    "matrix/server": {
      "enabled": false,
      "mode": "static",
      "server": "federation.example.com:8448"
    }
  }
}
```

For the walkthrough, explicitly set `enabled` to `true` in a scratch copy. Pass the public origin separately.

```sh
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render matrix/server --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com \
  --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=matrix/server --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
```

Keep the state directory outside the public root. Remove `--dry-run` to write the file. Use `apache` instead of `nginx` for an Apache snippet. Both snippets apply the 24-hour cache and omit CORS for this server-to-server resource.

## Development preview

Pass `--validation-profile=development` or `--validation-profile=testing` to each Well-Known command above. For commands that accept `--origin`, supply the preview origin.

```sh
vendor/bin/well-known validate --config=well-known.json \
  --origin=http://localhost:8085 --validation-profile=development
```

## Example render output

Served as `application/json`.

```json
{"m.server":"federation.example.com:8448"}
```

The renderer emits this body without a trailing newline.

See the [command reference](../commands.md) for other static publication operations.
