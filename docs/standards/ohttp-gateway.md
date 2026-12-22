# Oblivious HTTP gateway

Path `/.well-known/ohttp-gateway` is disabled by default. No static file is created.
Use HTTPS on the target host. Development and testing allow local HTTP.

With a compatible Core, put `{}` in documents.json and this map in services.json.

```json
{"ohttp-gateway":"https://gateway.example"}
```

```sh
well-known describe ohttp-gateway --capability
well-known validate --config=documents.json --origin=https://target.example --services=services.json
well-known server-config nginx --config=documents.json --origin=https://target.example --services=services.json
```

Use apache for Apache HTTP Server. Assign a separate upstream per tenant and
configure certificate trust. Strict requires HTTPS on both sides. Development
and testing permit HTTP. Only the exact path is delegated. Disable caching,
request logging and automatic retries at the proxy. Reject Expect before
automatic 100 Continue handling. Enforce a 1 MiB limit at the edge.

The application handles GET/HEAD with Accept application/ohttp-keys and POST
message/ohttp-req returning message/ohttp-res, encryption and no-store.
See [RFC 9540 §§5–6](https://www.rfc-editor.org/rfc/rfc9540.html#section-5)
and [RFC 9458 §5](https://www.rfc-editor.org/rfc/rfc9458.html#section-5).
Keep private keys out of both files. Validation checks configuration only.
Init, generate and inspect skip the service. Render has no static output.
See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/ohttp-gateway.md).
