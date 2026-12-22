# EDHOC key exchange

```sh
well-known describe edhoc
well-known describe edhoc --capability
```

An external CoAP service handles POST at `/.well-known/edhoc`. The
[Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/edhoc.md)
explains the two CBOR sequence formats and the forward and reverse flows.

Leave this disabled-by-default resource out of `endpoints` and the
`--services` map. If EDHOC is your only service, use `{}` as the CLI config.
`validate` rejects managed publication and HTTP delegation. An EDHOC
upstream makes `server-config` exit with code 2 before writing Apache
or Nginx rules.

`init` skips EDHOC and `render` refuses it. `generate` and `clean` leave
external files alone. Test the exchange on the CoAP network separately.
HTTP `inspect` cannot verify it.
