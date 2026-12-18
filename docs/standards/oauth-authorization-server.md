# OAuth authorization server metadata

Advertise OAuth authorization server metadata. Clients use it to discover service URLs and choose supported authorization and authentication options.

Path `/.well-known/oauth-authorization-server`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/oauth-authorization-server.md) for field and protocol requirements.

Static publication uses a root issuer.

## Configure and validate

Save this as `well-known.json`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```json
{
  "endpoints": {
    "oauth-authorization-server": {
      "enabled": false,
      "mode": "static",
      "issuer": "https://auth.example.com",
      "authorization_endpoint": "https://auth.example.com/authorize",
      "token_endpoint": "https://auth.example.com/token",
      "response_types_supported": [
        "code"
      ],
      "grant_types_supported": [
        "authorization_code"
      ],
      "code_challenge_methods_supported": [
        "S256"
      ]
    }
  }
}
```

For the walkthrough, explicitly set `enabled` to `true` in a scratch copy. Pass the public origin separately.

```sh
vendor/bin/well-known validate --config=well-known.json --origin=https://auth.example.com
vendor/bin/well-known render oauth-authorization-server --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://auth.example.com \
  --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=oauth-authorization-server --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://auth.example.com
```

Keep the state directory outside the public root. Remove `--dry-run` to write the file. Use `apache` instead of `nginx` for an Apache snippet.

## Development preview

Pass `--validation-profile=development` or `--validation-profile=testing` to each Well-Known command above. For commands that accept `--origin`, supply the preview origin. Set `issuer` to `http://localhost:8085` and keep the advertised service URLs HTTPS.

```sh
vendor/bin/well-known validate --config=well-known.json \
  --origin=http://localhost:8085 --validation-profile=development
```

## Example render output

Served as `application/json`.

```json
{"issuer":"https://auth.example.com","authorization_endpoint":"https://auth.example.com/authorize","token_endpoint":"https://auth.example.com/token","response_types_supported":["code"],"grant_types_supported":["authorization_code"],"code_challenge_methods_supported":["S256"]}
```

See the [command reference](../commands.md) for other static publication operations.
