# Mercure hub

Disabled by default. For a service-only host use `{}` in well-known.json.
In a trusted services.json set `{"mercure":"https://hub.example:8443"}`.

```sh
well-known describe mercure --capability
well-known validate --config=well-known.json --origin=https://example.org --services=services.json
well-known server-config nginx --config=well-known.json --origin=https://example.org --services=services.json
```

Use `apache` for Apache with mod_proxy_http, mod_headers, mod_rewrite,
mod_log_config and mod_ssl. Strict requires distinct HTTPS origins.
Development and testing allow local HTTP. Configure CA trust and isolate
each tenant in its own virtual host with a rejecting default host.
Validation is offline. `init`, `generate` and `inspect` skip the hub.
`render` rejects it.

Only `/.well-known/mercure` goes to the hub. Preserve repeated GET matchers,
POST forms, authorization, cookies, replay headers and preflights. The hub
owns CORS and method validation. Disable compression, caches and buffering
at every hop. Keep the heartbeat interval below the idle timeout.

Never send tokens in URLs. Nginx disables access and error logging for
this location, so monitor hub health separately. Apache emits a query-free
virtual host access log to stdout. It replaces inherited access logging.
Remove other request logs that include query strings, headers or cookies,
including global and upstream logs. Check error logs and tracing separately.
See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/mercure.md).
