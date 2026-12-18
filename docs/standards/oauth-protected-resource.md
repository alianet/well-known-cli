# OAuth protected resource metadata

Advertise metadata for an OAuth-protected API or service. Clients can discover its identifier, authorization servers and supported access options.

Path `/.well-known/oauth-protected-resource`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/oauth-protected-resource.md) for field and protocol requirements.

Static publication uses a root resource identifier.

## Configure and validate

Save this as `well-known.json`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```json
{
  "endpoints": {
    "oauth-protected-resource": {
      "enabled": false,
      "mode": "static",
      "resource": "https://api.example.com",
      "resource_name": "Example API",
      "authorization_servers": [
        "https://auth.example.com"
      ],
      "scopes_supported": [
        "books:read"
      ],
      "bearer_methods_supported": [
        "header"
      ]
    }
  }
}
```

For the walkthrough, explicitly set `enabled` to `true` in a scratch copy. Pass the public origin separately.

```sh
vendor/bin/well-known validate --config=well-known.json --origin=https://api.example.com
vendor/bin/well-known render oauth-protected-resource --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://api.example.com \
  --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=oauth-protected-resource --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://api.example.com
```

Keep the state directory outside the public root. Remove `--dry-run` to write the file. Use `apache` instead of `nginx` for an Apache snippet.

## Development preview

Pass `--validation-profile=development` or `--validation-profile=testing` to each Well-Known command above. For commands that accept `--origin`, supply the preview origin. Set `resource` to `http://localhost:8085` and keep the HTTPS service references in this example.

```sh
vendor/bin/well-known validate --config=well-known.json \
  --origin=http://localhost:8085 --validation-profile=development
```

## Example render output

Served as `application/json`.

```json
{"resource":"https://api.example.com","resource_name":"Example API","authorization_servers":["https://auth.example.com"],"scopes_supported":["books:read"],"bearer_methods_supported":["header"]}
```

See the [command reference](../commands.md) for other static publication operations.
