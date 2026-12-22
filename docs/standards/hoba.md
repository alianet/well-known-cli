# HTTP Origin-Bound Authentication (HOBA)

Path `/.well-known/hoba/{operation}` is disabled by default. [RFC 7486 §6](https://www.rfc-editor.org/rfc/rfc7486.html#section-6)
defines three HOBA-http POST operations. Strict requires HTTPS. Local HTTP
in development and testing does not satisfy the RFC. No files are generated.

Install Core with HOBA support. Put `{}` in documents.json and use a
separate services.json for a trusted application backend.

```json
{"hoba":"https://auth-backend.example"}
```

```sh
well-known describe hoba --capability
well-known validate --config=documents.json --origin=https://auth.example --services=services.json
well-known server-config nginx --config=documents.json --origin=https://auth.example --services=services.json
```

Use `apache` for Apache HTTP Server. Only register, logout and getchal
are proxied. Strict requires HTTPS on both sides. Local HTTP requires
development or testing. Configure TLS trust, disable proxy caching and
isolate each upstream by public origin. The snippet uses the upstream Host.
Configure the backend with the trusted public origin for signature checks.

The backend must enforce POST, limit bodies, verify authentication and
send no-store responses. Avoid logging credentials or forms. There is
no init template, renderable document, generated file or inspect probe.
See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/hoba.md)
and [RFC 7486 §6](https://www.rfc-editor.org/rfc/rfc7486.html#section-6).
