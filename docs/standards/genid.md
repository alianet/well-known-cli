# RDF Skolem IRIs

Path `/.well-known/genid/{id}` resolves a public identifier minted for an RDF blank node.
The service is disabled by default and creates no static file.

With Core supporting genid, put `{}` in documents.json and configure a
trusted backend in a separate services.json file.

```json
{"genid":"https://rdf.example"}
```

```sh
well-known describe genid --capability
well-known validate --config=documents.json --origin=https://data.example --services=services.json
well-known server-config nginx --config=documents.json --origin=https://data.example --services=services.json
```

Use `apache` for Apache HTTP Server. Only a single canonical ID segment
is delegated. Install the snippet in the correct virtual host, isolate
upstreams by tenant and configure TLS trust. The backend enforces GET/HEAD,
response limits, redirect safety and 404 for unknown IDs. HTTP and HTTPS
are supported in every profile. Prefer HTTPS for public deployments.
There is no init template, renderable document, generated file or inspect probe.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/genid.md) for identifier syntax and RDF response policy.
