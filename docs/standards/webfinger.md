# WebFinger

Resolve a public resource URI to a JSON Resource Descriptor. A tenant-specific provider can expose account or service links with optional relation filtering.

Path `/.well-known/webfinger`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/webfinger.md) for field and protocol requirements.

## CLI availability

Use `vendor/bin/well-known describe webfinger` to read the offline registry entry. This resource requires an HTTP adapter. For configuration, validation and local preview, follow the [Symfony guide](https://github.com/alianet/well-known-bundle/blob/HEAD/docs/standards/webfinger.md) or use Core's HTTP API. The CLI's static document commands apply to the static resources in the [catalog](../../README.md#supported-well-known-uris).

## Example HTTP response

```http
HTTP/1.1 200 OK
Content-Type: application/jrd+json
Cache-Control: no-store
Access-Control-Allow-Origin: *

{"subject":"acct:alice@example.com","links":[{"rel":"https://webfinger.net/rel/profile-page","href":"https://example.com/alice"}]}
```
