# Device bootstrapping with BRSKI

Path `/.well-known/brski/{operation}` routes device onboarding requests to an application that makes voucher decisions.

Use Core with BRSKI support. Start with `{}` in config.json and save
`{"brski":"https://registrar.internal"}` in services.json.

```sh
well-known describe brski --capability
well-known validate --config=config.json --services=services.json --origin=https://join.example
well-known server-config nginx --config=config.json --services=services.json --origin=https://join.example
```

Choose apache for Apache. Strict requires separate HTTPS origins. Configure
trusted upstream CAs and a default 404 on the matching virtual host. Only
the twelve registered paths are proxied. The backend receives its own Host.
Isolate tenants, authenticate both hops and bind client identity securely.
A proxy cannot transparently preserve a TLS peer certificate. Terminate
BRSKI at the application when end-to-end TLS identity is required.

The upstream checks methods, content types, the 1 MiB limit and vouchers.
Set edge limits too. Development and testing allow local HTTP.
Disabled by default. init and generate omit the service, render has no
document and inspect does not send onboarding requests.

[Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/brski.md)
