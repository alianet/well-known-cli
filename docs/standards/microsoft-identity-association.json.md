# Microsoft Entra publisher domain association

Associate Entra application client IDs with a publisher domain. The Microsoft verification workflow fetches this document from the configured domain.

Path `/.well-known/microsoft-identity-association.json`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/microsoft-identity-association.json.md) for field and protocol requirements.

## Configure and validate

Save this as `well-known.json`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```json
{
  "endpoints": {
    "microsoft-identity-association.json": {
      "enabled": false,
      "mode": "static",
      "associatedApplications": [
        {
          "applicationId": "00000000-0000-4000-8000-000000000001"
        }
      ]
    }
  }
}
```

For the walkthrough, explicitly set `enabled` to `true` in a scratch copy. Pass the public origin separately.

```sh
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render microsoft-identity-association.json --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com \
  --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=microsoft-identity-association.json --dry-run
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
{"associatedApplications":[{"applicationId":"00000000-0000-4000-8000-000000000001"}]}
```

See the [command reference](../commands.md) for other static publication operations.
