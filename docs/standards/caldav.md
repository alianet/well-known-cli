# CalDAV discovery

Help calendar clients locate a CalDAV service at another path. The endpoint redirects discovery requests to the configured service.

Path `/.well-known/caldav`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/caldav.md) for field and protocol requirements.

## CLI availability

Use `vendor/bin/well-known describe caldav` to read the offline registry entry. This resource requires an HTTP adapter. For configuration, validation and local preview, follow the [Symfony guide](https://github.com/alianet/well-known-bundle/blob/HEAD/docs/standards/caldav.md) or use Core's HTTP API. The CLI's static document commands apply to the static resources in the [catalog](../../README.md#supported-well-known-uris).

## Example HTTP response

```http
HTTP/1.1 307 Temporary Redirect
Location: /servlet/caldav
Cache-Control: no-cache
```
