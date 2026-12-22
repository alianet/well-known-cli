# Certificate management over HTTP

Path `/.well-known/cmp` accepts POST with one DER PKIMessage as
`application/pkixcmp`. Disabled by default. No static file is generated.

Install Core with CMP support.
Use `{}` in config.json and the following services.json for a dedicated backend.

```json
{"cmp":{"upstream":"https://ca.internal","profiles":["devices"]}}
```

```sh
well-known describe cmp --capability
well-known validate --config=config.json --services=services.json --origin=https://ca.example
well-known server-config nginx --config=config.json --services=services.json --origin=https://ca.example
```

Choose apache for Apache. A plain upstream string enables only the base
and registered HTTP operations. Each listed profile adds the same paths
under `/.well-known/cmp/p/{name}`. Use a separate upstream per tenant,
configure TLS trust and a default 404. The upstream receives its own Host.
Enforce limits at the edge and preserve binary error bodies. The backend
checks POST, application/pkixcmp, 1 MiB limits and PKI authorization.
HTTP is allowed in all profiles. Prefer authenticated HTTPS on both hops.

init, generate and inspect skip this service. render has no document.
See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/cmp.md)
and [RFC 9811](https://www.rfc-editor.org/rfc/rfc9811.html#section-3).
