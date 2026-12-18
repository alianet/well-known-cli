# mta-sts.txt

Advertise an SMTP transport security policy for a mail domain. Sending systems use the policy to identify acceptable mail exchangers and TLS handling.

Path `/.well-known/mta-sts.txt`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/mta-sts.txt.md) for field and protocol requirements.

## Configure and validate

Save this as `well-known.json`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```json
{
  "endpoints": {
    "mta-sts.txt": {
      "enabled": false,
      "mode": "static",
      "policy_mode": "testing",
      "max_age": 86400,
      "mx": [
        "mx1.example.com",
        "*.mx.example.com"
      ]
    }
  }
}
```

For the walkthrough, explicitly set `enabled` to `true` in a scratch copy. Pass the public origin separately.

```sh
vendor/bin/well-known validate --config=well-known.json --origin=https://mta-sts.example.com
vendor/bin/well-known render mta-sts.txt --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://mta-sts.example.com \
  --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=mta-sts.txt --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://mta-sts.example.com
```

Keep the state directory outside the public root. Remove `--dry-run` to write the file. Use `apache` instead of `nginx` for an Apache snippet.

## Development preview

Pass `--validation-profile=development` or `--validation-profile=testing` to each Well-Known command above. For commands that accept `--origin`, supply the preview origin.

```sh
vendor/bin/well-known validate --config=well-known.json \
  --origin=http://localhost:8085 --validation-profile=development
```

## Example render output

Served as `text/plain; charset=us-ascii`. The rendered file uses CRLF line endings.

```text
version: STSv1
mode: testing
mx: mx1.example.com
mx: *.mx.example.com
max_age: 86400
```

See the [command reference](../commands.md) for other static publication operations.
