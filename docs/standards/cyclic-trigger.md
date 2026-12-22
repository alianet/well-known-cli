# Cyclic trigger

Path `/.well-known/cyclic-trigger/go` accepts POST with exactly `{}` as
`application/json`. Disabled by default. No static file is generated.

Use Core with [cyclic trigger](https://github.com/SmartStandards/.well-known.cyclic-trigger)
support. Save `{}` as config.json and
the following map as services.json.

```json
{"cyclic-trigger":"https://worker.internal"}
```

```sh
well-known describe cyclic-trigger --capability
well-known validate --config=config.json --services=services.json --origin=https://jobs.example
well-known server-config nginx --config=config.json --services=services.json --origin=https://jobs.example
```

Choose nginx or apache. The proxy forwards only the exact path
`/.well-known/cyclic-trigger/go`. Use a dedicated backend that authenticates
callers, limits requests and accepts only POST with application/json and
exactly `{}` without a query. Check for a JSON `fault` even on HTTP 200.
Validation checks the mapping offline. No file is initialized, rendered or
generated and inspection never activates jobs.

[Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/cyclic-trigger.md)
