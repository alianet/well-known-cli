# CalDAV discovery

Help calendar clients locate a CalDAV service at another path. The endpoint redirects discovery requests to the configured service.

Path `/.well-known/caldav`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/caldav.md) for field and protocol requirements.

## Configure the redirect

Start with `vendor/bin/well-known init --profile=redirects` or save this disabled
example as `well-known.json`. Set the location to your service and enable the
entry in a scratch copy to preview the rules for GET, HEAD, OPTIONS and PROPFIND.

```json
{"endpoints":{"caldav":{"enabled":false,"mode":"redirect","location":"/servlet/caldav"}}}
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
Location: /servlet/caldav
Cache-Control: no-cache
```
