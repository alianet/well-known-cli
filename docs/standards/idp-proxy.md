# WebRTC identity provider proxy

Path `/.well-known/idp-proxy/{protocol}` is disabled by default.
[RFC 8827 §7.5](https://www.rfc-editor.org/rfc/rfc8827.html#section-7.5)
requires HTTPS. HTTP in development and testing is for local checks only.
The RFC specifies no HTTP method list, MIME type or entry document fields.
This profile uses GET and HEAD with `text/javascript`. No files are generated.

Omitting `protocols` selects only `default`. An explicit empty string selects
the trailing slash. Supply 1–64 unique case-sensitive names, each up to 255
ASCII letters, digits or `._~-` characters. A single dot, consecutive dots,
escapes, slashes and backslashes are rejected. This is a restricted subset
of opaque RFC protocols. Queries do not select scripts. Fragments stay local
to the browser. Never interpolate request data into executable code.

Install compatible Core. Use `{}` in documents.json and a separate services.json.

```json
{"idp-proxy":{"upstream":"https://backend.example","protocols":["default","v2"]}}
```

```sh
well-known describe idp-proxy --capability
well-known validate --config=documents.json --origin=https://idp.example --services=services.json
well-known server-config nginx --config=documents.json --origin=https://idp.example --services=services.json
```

Use `apache` for Apache HTTP Server. A string upstream alone enables only
the default protocol. Configure TLS trust on both sides. Use a separate
backend per public origin because the proxy sends the upstream Host.
Only configured paths are proxied. The backend must enforce methods,
reject request bodies, ignore queries, disable caching and serve only
trusted scripts. The CLI cannot verify application behavior.
There is no init template, renderable document, generated file or inspect probe.
See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/idp-proxy.md)
for limits and browser origin checks.
