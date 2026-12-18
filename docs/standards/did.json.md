# did:web domain document

Publish the domain-level document for a did:web identifier. Resolvers can read its identifier and any published verification methods.

Path `/.well-known/did.json`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/did.json.md) for field and protocol requirements.

## Configure and validate

Save this as `well-known.json`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```json
{
  "endpoints": {
    "did.json": {
      "enabled": false,
      "mode": "static",
      "id": "did:web:id.example.com"
    }
  }
}
```

For the walkthrough, explicitly set `enabled` to `true` in a scratch copy. Pass the public origin separately.

```sh
vendor/bin/well-known validate --config=well-known.json --origin=https://id.example.com
vendor/bin/well-known render did.json --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://id.example.com \
  --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=did.json --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://id.example.com
```

Keep the state directory outside the public root. Remove `--dry-run` to write the file. Use `apache` instead of `nginx` for an Apache snippet.

## Development preview

Pass `--validation-profile=development` or `--validation-profile=testing` to each Well-Known command above. For commands that accept `--origin`, supply the preview origin. Use a DNS hostname such as `localhost` and set `id` to `did:web:localhost%3A8085`. IP literals remain invalid.

```sh
vendor/bin/well-known validate --config=well-known.json \
  --origin=http://localhost:8085 --validation-profile=development
```

## Example render output

Served as `application/json`.

```json
{"id":"did:web:id.example.com"}
```

See the [command reference](../commands.md) for other static publication operations.
