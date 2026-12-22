# EFF Do Not Track policy

Publishing this file commits the domain to the [EFF Do Not Track policy](https://www.eff.org/dnt-policy). Confirm compliance before enabling it.

Path `/.well-known/dnt-policy.txt`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/dnt-policy.txt.md).

Supply the [original EFF 1.0 file](https://raw.githubusercontent.com/EFForg/dnt-policy/master/dnt-policy-1.0.txt) as the **value** of `content`. Preserve spaces, LF line endings and the example domain. A filename or URL will fail validation. Core checks SHA-256 against the [EFF list](https://github.com/EFForg/dnt-policy/blob/master/dnt-policies.json) and rejects unlisted edits, unknown versions and private keys. It accepts the original 1.0 file (10,551 bytes), its three listed variants (CRLF, no final newline or no trailing spaces), and the historical preliminary, 0.1 and 0.2 files. Each match is exact. Use the original 1.0 file for new deployments. The local input limit is 64 KiB.

Serve over HTTPS with `text/plain`. Development and testing allow HTTP previews with a warning and apply the same byte checks. Leave the endpoint disabled until ready.

Start with `vendor/bin/well-known init --profile=website --format=json` or save this as `well-known.json`.

```json
{
  "endpoints": {
    "dnt-policy.txt": {
      "enabled": false,
      "mode": "static",
      "content": ""
    }
  }
}
```

Use `jq --rawfile policy dnt-policy-1.0.txt '.endpoints["dnt-policy.txt"].content = $policy' well-known.json > reviewed.json` to import the reviewed file. Enable the endpoint explicitly in reviewed.json when ready.

```sh
vendor/bin/well-known describe dnt-policy.txt
vendor/bin/well-known validate --config=reviewed.json --origin=https://example.com
vendor/bin/well-known render dnt-policy.txt --config=reviewed.json
mkdir -p public state
vendor/bin/well-known generate --config=reviewed.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/state"
vendor/bin/well-known server-config nginx --config=reviewed.json --origin=https://example.com
vendor/bin/well-known inspect https://example.com --config=reviewed.json --configured-only
```

Use `apache` for Apache. Run inspection after deployment to check the served bytes and headers.
