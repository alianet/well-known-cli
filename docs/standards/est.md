# Enrollment over Secure Transport

Path `/.well-known/est/{operation}` handles certificate enrollment over HTTPS.
An optional CA label precedes the operation. Disabled by default. No static file is generated.

With a compatible Core, save a separate services.json file such as

```json
{"est":{"upstream":"https://ca.example","labels":["devices"]}}
```

Use an empty JSON object in documents.json for a service-only host.

```sh
well-known describe est --capability
well-known validate --config=documents.json --origin=https://example.org --services=services.json
well-known server-config nginx --config=documents.json --origin=https://example.org --services=services.json
```

Use apache for Apache HTTP Server. A string upstream alone enables only
unlabeled operations. Both origins require HTTPS in strict mode. Install the
snippet only in the intended virtual host, configure upstream CA trust and
limit request bodies before PHP. Preserve Authorization over the trusted hop.
Disable credential and body logging. A terminating proxy can break client
certificate authentication and TLS channel binding. Use a dedicated EST
server when end-to-end TLS is required.

Only exact cacerts and csrattrs (GET/HEAD) and simpleenroll and simplereenroll
(POST application/pkcs10) paths under /.well-known/est/ are delegated, with
and without each configured CA label. Operation names are reserved.
The backend enforces methods, size, authentication and payload validation.
[EST](https://www.rfc-editor.org/rfc/rfc7030.html) is disabled by default.
CoAP is external. There is no init template, renderable document, generated
file or inspection probe.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/est.md) for wire formats, limits and security requirements.
