# A2A Agent Card

Advertise an Agent-to-Agent service’s interfaces, capabilities and basic skills. Clients can use the card to locate a compatible JSON-RPC interface.

Path `/.well-known/agent-card.json`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/agent-card.json.md) for field and protocol requirements.

## Configure and validate

Save this as `well-known.json`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```json
{
  "endpoints": {
    "agent-card.json": {
      "enabled": false,
      "mode": "static",
      "name": "Echo service",
      "description": "Echoes text input.",
      "version": "1.0.0",
      "supportedInterfaces": [
        {
          "url": "https://agent.example.com/rpc",
          "protocolBinding": "JSONRPC",
          "protocolVersion": "1.0"
        }
      ],
      "defaultInputModes": [
        "text/plain"
      ],
      "defaultOutputModes": [
        "text/plain"
      ],
      "skills": [
        {
          "id": "echo",
          "name": "Echo",
          "description": "Echoes supplied text.",
          "tags": [
            "echo"
          ]
        }
      ]
    }
  }
}
```

For the walkthrough, explicitly set `enabled` to `true` in a scratch copy. Pass the public origin separately.

```sh
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render agent-card.json --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com \
  --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=agent-card.json --dry-run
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
{"name":"Echo service","description":"Echoes text input.","version":"1.0.0","supportedInterfaces":[{"url":"https://agent.example.com/rpc","protocolBinding":"JSONRPC","protocolVersion":"1.0"}],"capabilities":{},"defaultInputModes":["text/plain"],"defaultOutputModes":["text/plain"],"skills":[{"id":"echo","name":"Echo","description":"Echoes supplied text.","tags":["echo"]}]}
```

See the [command reference](../commands.md) for other static publication operations.
