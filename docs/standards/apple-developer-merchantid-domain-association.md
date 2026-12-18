# Apple Pay Web Merchant Registration domain verification

Publish the public proof issued for Apple Pay Web Merchant Registration API domain verification. Apple retrieves the extensionless file during merchant registration.

Path `/.well-known/apple-developer-merchantid-domain-association`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/apple-developer-merchantid-domain-association.md) for field and protocol requirements.

## Configure and validate

Save this as `well-known.json`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment. Replace the synthetic `content` with the original issued public proof.

```json
{
  "endpoints": {
    "apple-developer-merchantid-domain-association": {
      "enabled": false,
      "mode": "static",
      "content": "00112233\n"
    }
  }
}
```

For the walkthrough, explicitly set `enabled` to `true` in a scratch copy. Pass the public origin separately.

```sh
vendor/bin/well-known validate --config=well-known.json --origin=https://store.example.com
vendor/bin/well-known render apple-developer-merchantid-domain-association --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://store.example.com \
  --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=apple-developer-merchantid-domain-association --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://store.example.com
```

Keep the state directory outside the public root. Remove `--dry-run` to write the file. Use `apache` instead of `nginx` for an Apache snippet.

## Development preview

Pass `--validation-profile=development` or `--validation-profile=testing` to each Well-Known command above. For commands that accept `--origin`, supply the preview origin.

```sh
vendor/bin/well-known validate --config=well-known.json \
  --origin=http://localhost:8085 --validation-profile=development
```

## Example render output

Served as `text/plain`.

```text
00112233
```

See the [command reference](../commands.md) for other static publication operations.
