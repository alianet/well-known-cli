# Thread

Run `well-known describe thread --capability` for the
[Core requirements](https://github.com/alianet/well-known/blob/HEAD/docs/standards/thread.md).
The format is not validated. For CoAP, use the description only and configure
the external service separately.

Delegation is disabled by default. Only if your operator confirms an HTTP
binding at exactly `/.well-known/thread`, use an empty `well-known.json`
(`{}`) and a trusted `services.json` such as `{"thread":"https://backend.example.org"}`.

```sh
well-known validate --config=well-known.json --origin=https://example.org --services=services.json
well-known server-config nginx --config=well-known.json --origin=https://example.org --services=services.json
```

Use `apache` for Apache. Install the snippet in the matching virtual host
with a dedicated upstream per tenant and a default 404. Only the exact path
is forwarded. Replace any previous generic Thread prefix rule and review
child paths separately. Use an HTTP(S) origin without credentials or paths.
The backend controls methods, authentication, limits and payloads.
`init` and `inspect` skip Thread, `render` rejects it and `generate` writes no file.
