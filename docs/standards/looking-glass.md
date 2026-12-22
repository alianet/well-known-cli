# Looking Glass v1

Path `/.well-known/looking-glass/v1/{command}` is disabled by default.
[RFC 8522 §§2–3, 6](https://www.rfc-editor.org/rfc/rfc8522.html#section-2)
defines stateless HTTPS GET calls. There is no index or static document.

Install Core with Looking Glass support. The service is disabled by default.
Use an empty object in documents.json and a separate services.json.

```json
{"looking-glass":"https://diagnostics.example"}
```

```sh
well-known describe looking-glass --capability
well-known validate --config=documents.json --origin=https://lg.example --services=services.json
well-known server-config nginx --config=documents.json --origin=https://lg.example --services=services.json
```

Use `apache` for Apache HTTP Server. Only v1 command patterns are delegated.
Configure TLS trust and a dedicated upstream per public origin. The proxy uses
the upstream Host. Both origins require HTTPS in strict mode. Local HTTP
requires development or testing. Disable caching and protect query logs.

The [Core handler](https://github.com/alianet/well-known/blob/HEAD/docs/standards/looking-glass.md)
on the backend must validate arguments and methods (GET and HEAD), authorize
targets, limit requests and return application/json JSend. A proxy rule alone
cannot enforce those checks. No shell commands, init template, renderable file,
generated document or inspect probe are provided.
