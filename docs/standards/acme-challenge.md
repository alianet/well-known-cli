# ACME HTTP-01

Path `/.well-known/acme-challenge/{token}` serves a short-lived key authorization supplied by the ACME client.

Use Core with HTTP-01 support. Keep the document configuration empty
(`{}` in config.json) for a service-only host. Create services.json with
`{"acme-challenge":"http://backend:8080"}` and use a dedicated upstream
origin per tenant. The proxy uses the upstream Host. The upstream must
enforce methods and look up only active authorizations for that tenant.

```sh
well-known describe acme-challenge --capability
well-known validate --config=config.json --origin=http://example.org --services=services.json
well-known server-config nginx --config=config.json --origin=http://example.org --services=services.json
```

Use apache for Apache. Install on port 80 in the named virtual host only.
Exclude this path from access and debug logs on both sides. Validation checks
configuration only. No token belongs in configuration or command arguments.
Without --services the external handler retains ownership. init, render,
generate and inspect have no HTTP-01 document or live token to process.

[Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/acme-challenge.md)
