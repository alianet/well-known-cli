# Change password discovery

Give password managers a predictable URL for starting an account password update. The redirect points to your application’s existing password change page.

Path `/.well-known/change-password`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/change-password.md) for field and protocol requirements.

## CLI availability

Use `vendor/bin/well-known describe change-password` to read the offline registry entry. This resource requires an HTTP adapter. For configuration, validation and local preview, follow the [Symfony guide](https://github.com/alianet/well-known-bundle/blob/HEAD/docs/standards/change-password.md) or use Core's HTTP API. The CLI's static document commands apply to the static resources in the [catalog](../../README.md#supported-well-known-uris).

## Example HTTP response

```http
HTTP/1.1 302 Found
Location: /account/password
Cache-Control: no-store
```
