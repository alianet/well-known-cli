# Nostr DNS-based identifiers

Map local Nostr names to public keys under a domain. Relay hints can help clients reach the corresponding profiles.

Path `/.well-known/nostr.json`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/nostr.json.md) for field and protocol requirements.

## Configure and validate

Save this as `well-known.json`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```json
{
  "endpoints": {
    "nostr.json": {
      "enabled": false,
      "mode": "static",
      "names": {
        "alice": "b0635d6a9851d3aed0cd6c495b282167acf761729078d975fc341b22650b07b9"
      },
      "relays": {
        "b0635d6a9851d3aed0cd6c495b282167acf761729078d975fc341b22650b07b9": [
          "wss://relay.example.com"
        ]
      }
    }
  }
}
```

For the walkthrough, explicitly set `enabled` to `true` in a scratch copy. Pass the public origin separately.

```sh
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render nostr.json --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com \
  --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=nostr.json --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
```

Keep the state directory outside the public root. Remove `--dry-run` to write the file. Use `apache` instead of `nginx` for an Apache snippet. Both snippets set wildcard CORS and `Cache-Control: no-store` on this route.

## Development preview

Pass `--validation-profile=development` or `--validation-profile=testing` to each Well-Known command above. For commands that accept `--origin`, supply the preview origin.

```sh
vendor/bin/well-known validate --config=well-known.json \
  --origin=http://localhost:8085 --validation-profile=development
```

## Example render output

Served as `application/json`.

```json
{"names":{"alice":"b0635d6a9851d3aed0cd6c495b282167acf761729078d975fc341b22650b07b9"},"relays":{"b0635d6a9851d3aed0cd6c495b282167acf761729078d975fc341b22650b07b9":["wss://relay.example.com"]}}
```

See the [command reference](../commands.md) for other static publication operations.
