# MASQUE proxy

Disabled by default. Put `{}` in well-known.json for a service-only host.
Set `{"masque":"https://gateway.example:8443"}` in a trusted services.json.

```sh
well-known describe masque --capability
well-known validate --config=well-known.json --origin=https://example.org --services=services.json
well-known server-config nginx --config=well-known.json --origin=https://example.org --services=services.json
```

Use `apache` for Apache with mod_proxy_http upgrade support. Configure
trusted CA certificates, a rejecting default host and an isolated upstream
per tenant. Strict requires distinct HTTPS origins. HTTP is for local
development and testing. Validation runs offline. The CLI never contacts
the gateway or the requested destination.

The snippets delegate HTTP/1.1 GET with `Connection: Upgrade` and the matching
`Upgrade` token. Use origin-form request targets with no query.

- `connect-udp` uses `/.well-known/masque/udp/{target_host}/{target_port}/`.
- `connect-ip` uses `/.well-known/masque/ip/{target}/{ipproto}/`.
  Encode wildcards as `%2A`. For prefixes containing `%2F`, Apache requires
  `AllowEncodedSlashes NoDecode` on a dedicated, reviewed virtual host.

Preserve raw paths, including encoded IPv6 colons and the final slash.
Terminate HTTP/2 and HTTP/3 extended CONNECT at a capable MASQUE server.
The gateway owns authentication, scope validation, destination controls,
capsules and datagrams. Test the 101 handshake before use. See the
[Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/masque.md).
`init`, `generate` and `inspect` skip MASQUE. `render` rejects it.
