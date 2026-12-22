# EAP authentication over CoAP

```sh
well-known describe coap-eap
well-known describe coap-eap --capability
```

An external CoAP authenticator receives a CoAP POST at `/.well-known/coap-eap`.
The media type describes the CoAP payload. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/coap-eap.md)
for trigger requirements.

This entry is disabled by default and has no CLI publication options.
Omit it from both `endpoints` and the `--services` map. For a host with
only this service, an empty JSON object `{}` is sufficient for the CLI.
`validate` rejects managed publication and HTTP delegation. Neither Apache
nor Nginx needs a rule from `server-config`. The separate `coap` WebSocket
handshake has its own path.

`init` skips the entry, `render` refuses it, and `generate` and `clean`
leave externally owned files alone. Verify authentication on the CoAP
network separately because `inspect` only checks HTTP deployments.
