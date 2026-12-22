# JournalList publisher affiliations

Publish the associations, accounts and policies your newsroom has reviewed. The document is disabled by default. Replace the sample records before enabling it.

Path `/.well-known/trust.txt`. **Core level L2**.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/trust.txt.md) for all ten variables and the 256 KiB limit. Keep each declaration on one line. Serve UTF-8 plain text and arrange a separate legacy copy at `/trust.txt` for older readers.

Start with `vendor/bin/well-known init --profile=publishing --format=json` or save this as `well-known.json`.

```json
{
  "endpoints": {
    "trust.txt": {
      "enabled": false,
      "mode": "static",
      "records": [
        "belongto=https://press.example.org/",
        "social=https://social.example.org/News",
        "disclosure=/ethics/",
        "datatrainingallowed=no"
      ]
    }
  }
}
```

Set `enabled` to true after review. Use `apache` instead of `nginx` for Apache. Run the final command after deployment.

```sh
vendor/bin/well-known describe trust.txt
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render trust.txt --config=well-known.json
mkdir -p public state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/state"
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only
```
