# CoAP over WebSockets

The external handshake at `/.well-known/coap` is disabled by default.
[Core requirements](https://github.com/alianet/well-known/blob/HEAD/docs/standards/coap.md)

For a service-only host, use `{}` in well-known.json and
`{"coap":"http://gateway:8080"}` in a separate trusted services.json.

```sh
well-known describe coap --capability
well-known validate --config=well-known.json --origin=https://example.org --services=services.json
well-known server-config nginx --config=well-known.json --origin=https://example.org --services=services.json
```

Choose `apache` for Apache with mod_proxy_http WebSocket upgrade support.
Configure a matching virtual host with a rejecting default host and a dedicated
upstream per tenant. The upstream must be a separate HTTP(S) origin with no
path or credentials. Configure trusted CA certificates for HTTPS upstreams.
The proxy sends the configured public Host as the default CoAP Uri-Host.
Use WSS publicly. Set connection limits and timeouts at the edge.

Only the HTTP/1.1 GET upgrade on the exact path is delegated. The backend
must validate the handshake and Origin, select `Sec-WebSocket-Protocol: coap`,
and handle all subsequent frames. Resource paths and queries belong inside
CoAP. Native CoAP traffic is outside the proxy. Validation checks configuration
offline. Verify the 101 response and subprotocol separately. Neither `init`
nor `generate` creates a document, `render` refuses it and `inspect` skips it.
