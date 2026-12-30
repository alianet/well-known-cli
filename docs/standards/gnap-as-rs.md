# GNAP authorization server discovery for resource servers

Path `/.well-known/gnap-as-rs`. Resource servers use this document to discover the authorization server's GNAP endpoints and capabilities.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/gnap-as-rs.md) for validation rules and limitations.
Set the grant request URL to the one used by clients on the discovery origin.
Use HTTPS URLs without fragments. Omit unsupported features and empty lists.
Serve the document as `application/json` with `Cache-Control: no-store`.

Run `vendor/bin/well-known init --profile=api` for a disabled template. Save as `well-known.json`.

```json
{
  "endpoints": {
    "gnap-as-rs": {
      "enabled": false,
      "grant_request_endpoint": "https://example.com/grant",
      "introspection_endpoint": "https://example.com/introspect",
      "resource_registration_endpoint": "https://example.com/register",
      "token_formats_supported": ["jwt-signed"],
      "key_proofs_supported": ["httpsig"]
    }
  }
}
```

Enable the endpoint in your deployment copy.

```sh
vendor/bin/well-known describe gnap-as-rs --capability
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render gnap-as-rs --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=gnap-as-rs --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
```

Remove `--dry-run` to write the file. Serve it with the generated headers.
After deployment, run `vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only` against your own site.
