# Domain control proofs for certificate authorities

Path `/.well-known/pki-validation/{filename}` serves a CA file for domain validation.
The service is disabled by default and creates no static file.

With compatible Core, use an empty document map `{}` in documents.json
and a separate services.json for a dedicated trusted application.

```json
{"pki-validation":"https://validation.example"}
```

```sh
well-known describe pki-validation --capability
well-known validate --config=documents.json --origin=https://example.org --services=services.json
well-known server-config nginx --config=documents.json --origin=https://example.org --services=services.json
```

Use apache for Apache HTTP Server. Install the snippet only in the named
virtual host, reject unrecognized hosts and configure upstream TLS trust.
The proxy sets the configured public Host. Bind the backend to that public
origin including scheme and isolate tenants. Only one canonical filename
is forwarded. Keep other files outside the served tree. The application
handles GET, HEAD, method errors, text/plain proofs, expiry and redirects.

Strict public origins use qualified DNS names and HTTP on 80 or HTTPS on
443. Development and testing allow local ports. Validation checks the map
offline. init, generate and inspect skip this resource. render rejects it.
Omit the service entry when another server owns the directory.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/pki-validation.md) for proof binding and CA requirements.
