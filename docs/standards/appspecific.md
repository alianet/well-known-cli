# Application-specific files

Path `/.well-known/appspecific/{name}` serves a file for one explicitly configured reverse DNS name.

Use a Core version with appspecific support. Put `{}` in config.json for a
service-only host and save the following as services.json.

```json
{"appspecific":{"com.example.info.json":"http://backend:8080"}}
```

```sh
well-known describe appspecific --capability
well-known validate --config=config.json --services=services.json --origin=https://client.example
well-known server-config nginx --config=config.json --services=services.json --origin=https://client.example
```

Choose apache for Apache. The proxy matches only the named path. Install it
in the matching virtual host with a default 404 for unhandled paths. Disable
script execution and directory listing. Keep the upstream private and tenant
specific since the proxy uses the upstream Host. The upstream enforces GET,
HEAD, response limits and file policy. Use HTTPS for the public origin in
strict mode. Local development and testing also accept HTTP. No service is
enabled by default. A single namespace-wide upstream is rejected.

init and generate create no application files. render has no static document
and inspect does not probe application names. Test the exact deployment URL
and an unconfigured sibling separately.

[Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/appspecific.md)
