# CardDAV discovery

Help contacts clients locate an existing CardDAV service. The endpoint redirects discovery requests to the configured address book service.

Path `/.well-known/carddav`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/carddav.md) for field and protocol requirements.

## CLI availability

Use `vendor/bin/well-known describe carddav` to read the offline registry entry. This resource requires an HTTP adapter. For configuration, validation and local preview, follow the [Symfony guide](https://github.com/alianet/well-known-bundle/blob/HEAD/docs/standards/carddav.md) or use Core's HTTP API. The CLI's static document commands apply to the static resources in the [catalog](../../README.md#supported-well-known-uris).

## Example HTTP response

```http
HTTP/1.1 307 Temporary Redirect
Location: /servlet/carddav
Cache-Control: no-cache
```
