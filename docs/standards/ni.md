# Named information

Path `/.well-known/ni/{algorithm}/{digest}` retrieves a public object by its digest.
The service is disabled by default and creates no static file.

With Core supporting [RFC 6920](https://www.rfc-editor.org/rfc/rfc6920.html#section-4),
delegate `/.well-known/ni/{algorithm}/{digest}` to a trusted application.
Put `{}` in documents.json and use services.json for the upstream.

```json
{"ni":"https://objects.example"}
```

```sh
well-known describe ni --capability
well-known validate --config=documents.json --origin=https://data.example --services=services.json
well-known server-config nginx --config=documents.json --origin=https://data.example --services=services.json
```

Use apache for Apache HTTP Server. Only canonical algorithm and base64url
digest pairs are proxied. Use separate upstream origins per tenant and
configure TLS trust. HTTP is allowed in every profile. Prefer HTTPS.
Validation checks configuration only. The backend must enforce GET/HEAD,
parse ct, check the raw object digest within size limits or redirect safely.
See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/ni.md).
Init, generate and inspect skip this service. Render has no document to emit.
