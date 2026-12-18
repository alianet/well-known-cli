# security.txt

Give security researchers a predictable place to find your vulnerability reporting contacts. Include disclosure policy links and keep the expiry current.

Path `/.well-known/security.txt`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/security.txt.md) for field and protocol requirements.

## Configure and validate

Save this as `well-known.json`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```json
{
  "endpoints": {
    "security.txt": {
      "enabled": false,
      "mode": "static",
      "contact": [
        "mailto:security@example.com"
      ],
      "expires": "2027-06-01T00:00:00Z",
      "canonical": [
        "https://example.com/.well-known/security.txt"
      ]
    }
  }
}
```

For the walkthrough, explicitly set `enabled` to `true` in a scratch copy. Pass the public origin separately.

```sh
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render security.txt --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com \
  --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=security.txt --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
```

Keep the state directory outside the public root. Remove `--dry-run` to write the file. Use `apache` instead of `nginx` for an Apache snippet.
Choose a future `expires` value, preferably less than a year ahead. For a legacy root redirect, see the [CLI server configuration guide](../../README.md#apache-and-nginx-configuration).

## Rotate a static deployment

Set a reminder based on the Expires line in the deployed file. Check the
local managed file, for example with
`sed -n '/^Expires: /p' public/.well-known/security.txt`, and compare that
timestamp to the deployment clock. Rotate before the deadline. The web
server can continue serving a stale file until you replace or withdraw it.

Run `doctor --config=well-known.json --origin=https://example.com` or
`validate` to catch expired **configuration**. After editing the expiry,
use the same origin, output and state arguments from the walkthrough with
`status` or `generate --check`. The latter exits nonzero while changes
are pending. These commands compare the validated plan to manifest and
local file hashes, so a valid configuration with stale deployed bytes
still needs attention. Preview the update with `generate --dry-run` and
regenerate only after resolving any ownership conflict. Confirm the
deployed Expires line and keep the configured cache policy.

## Development preview

Pass `--validation-profile=development` or `--validation-profile=testing` to each Well-Known command above. For commands that accept `--origin`, supply the preview origin. If you include `canonical`, set it to the exact preview URL `http://localhost:8085/.well-known/security.txt`. Use a future expiry.

```sh
vendor/bin/well-known validate --config=well-known.json \
  --origin=http://localhost:8085 --validation-profile=development
```

## Example render output

Served as `text/plain; charset=utf-8`.

```text
Contact: mailto:security@example.com
Expires: 2027-06-01T00:00:00Z
Canonical: https://example.com/.well-known/security.txt
```

See the [command reference](../commands.md) for other static publication operations.
