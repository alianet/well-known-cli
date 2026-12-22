# BACnet/WS discovery

Path `/.well-known/ashrae` identifies an external BACnet/WS discovery service. The response format is not validated.

[Core requirements](https://github.com/alianet/well-known/blob/HEAD/docs/standards/ashrae.md)

Disabled by default. Keep `well-known.json` as `{}` for a service-only site.
To opt in, create a separate trusted `services.json` with
`{"ashrae":"http://bacnet:8080"}` and run

```sh
well-known describe ashrae --capability
well-known validate --config=well-known.json --origin=https://example.org --services=services.json
well-known server-config nginx --config=well-known.json --origin=https://example.org --services=services.json
```

Use `apache` for Apache. Install the snippet in the matching virtual host
with a dedicated upstream per tenant and a default 404. The proxy uses the
upstream Host. Subpaths are excluded. The public origin must use HTTP on 80
or HTTPS on 443 in strict mode. Development and testing warn on other ports.
Use a separate fixed HTTP(S) origin without credentials or paths for the backend.

The backend owns GET, method restrictions, response limits and the public
`text/plain` links. Verify these separately. `inspect` does no BACnet checks.
`init` omits this service, `render` rejects it and `generate` writes no discovery file.
