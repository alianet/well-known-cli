# CardDAV discovery

Help contacts clients locate an existing CardDAV service. The endpoint redirects discovery requests to the configured address book service.

Path `/.well-known/carddav`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/carddav.md) for field and protocol requirements.

## Configure the redirect

Start with `vendor/bin/well-known init --profile=redirects` or save this disabled
example as `well-known.json`. Set the location to your service and enable the
entry in a scratch copy to preview the rules for GET, HEAD, OPTIONS and PROPFIND.

```json
{"endpoints":{"carddav":{"enabled":false,"mode":"redirect","location":"/servlet/carddav"}}}
```

```sh
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known server-config apache --config=well-known.json --origin=https://example.com
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
```

See [discovery redirects](../../README.md#discovery-redirects) for Core requirements
and target restrictions. After deployment, `inspect` checks the redirect without
visiting the target.

## Example HTTP response

```http
HTTP/1.1 307 Temporary Redirect
Location: /servlet/carddav
Cache-Control: no-cache
```
