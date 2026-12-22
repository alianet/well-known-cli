# STUN key delivery

Path `/.well-known/stun-key` delivers STUN keys over mutually authenticated HTTPS. Disabled by default in every profile.

Use a dedicated upstream per tenant. Put `{}` in documents.json and this map in services.json.

```json
{"stun-key":"https://keys.example"}
```

```sh
well-known describe stun-key --capability
well-known validate --config=documents.json --origin=https://as.example --services=services.json
well-known server-config nginx --config=documents.json --origin=https://as.example --services=services.json
```

Use apache for Apache HTTP Server. Both origins require HTTPS in all
profiles. Configure client certificate verification on the TLS virtual
host and mutual TLS with trusted CAs on the upstream connection. Configure
a trusted channel for the original verified peer identity separately.
The snippets check client verification but do not convey that identity.
Reject direct upstream access and spoofed headers. The application must
deny requests without an authorized peer. Disable logs, traces, buffering,
caching (including Apache quick handler caches) and retries throughout.
Validation checks configuration only.

The proxy preserves the public Host for tenant isolation. For Apache with
ProxyPreserveHost, include the public name and upstream DNS name in the
backend certificate and test peer verification before deployment.

[RFC 7635 §4.1.1](https://www.rfc-editor.org/rfc/rfc7635.html#section-4.1.1)
uses GET with service and name. The application returns application/json
with no-store. HEAD checks permission only. Never put keys in configuration.
Init, generate and inspect skip this service. Render has no static output.
See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/stun-key.md).
