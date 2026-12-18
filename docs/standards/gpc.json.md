# gpc.json

Publish an origin-wide Global Privacy Control declaration. Clients can discover the declaration and the date it was last updated.

Path `/.well-known/gpc.json`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/gpc.json.md) for field and protocol requirements.

## Configure and validate

Save this as `well-known.json`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```json
{
  "endpoints": {
    "gpc.json": {
      "enabled": false,
      "mode": "static",
      "gpc": false,
      "lastUpdate": "2026-12-01"
    }
  }
}
```

For the walkthrough, explicitly set `enabled` to `true` in a scratch copy. Pass the public origin separately.

```sh
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render gpc.json --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com \
  --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=gpc.json --dry-run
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
{"gpc":false,"lastUpdate":"2026-12-01"}
```

See the [command reference](../commands.md) for other static publication operations.
