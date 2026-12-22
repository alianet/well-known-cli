# HTTP opportunistic encryption

[RFC 8164 §2.3](https://www.rfc-editor.org/rfc/rfc8164.html#section-2.3) is
[Historic](https://datatracker.ietf.org/doc/status-change-http-experiments-to-historic/).
IANA marks this registration obsoleted. Use it only for legacy deployments.
Validation reports `deprecated_registration` and allows publication.

Path `/.well-known/http-opportunistic`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/http-opportunistic.md) for origin rules and transport requirements.

Save as `well-known.json` or start with `vendor/bin/well-known init --profile=security`.

```json
{
  "endpoints": {
    "http-opportunistic": {
      "enabled": false,
      "mode": "static",
      "origins": ["http://example.com"]
    }
  }
}
```

Replace the example and enable the entry before running these commands.
Keep the state directory outside the web root.

```sh
vendor/bin/well-known describe http-opportunistic
vendor/bin/well-known validate --config=well-known.json --origin=http://example.com
vendor/bin/well-known render http-opportunistic --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=http://example.com \
  --output="$PWD/public" --state-dir="$PWD/well-known-state" --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=http://example.com
```

Remove `--dry-run` to write the array. Use `apache` for Apache.
Validation with `--strict` fails on the withdrawal warning. For local previews,
use `--validation-profile=development` or `testing` with matching HTTP origins.
Configure the authenticated alternative service separately. The HTTPS-only
`inspect` command cannot probe HTTP origins over Alt-Svc. Verify the response
with a client that supports RFC 8164.
