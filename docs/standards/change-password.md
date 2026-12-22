# Change password discovery

Give password managers a predictable URL for starting an account password update. The redirect points to your application’s existing password change page.

Path `/.well-known/change-password`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/change-password.md) for field and protocol requirements.

## Configure the redirect

Start with `vendor/bin/well-known init --profile=redirects` or save this disabled
example as `well-known.json`. Set the location to your service and enable the
entry in a scratch copy to preview the rules for GET and HEAD.

```json
{"endpoints":{"change-password":{"enabled":false,"mode":"redirect","location":"/account/password"}}}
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
HTTP/1.1 302 Found
Location: /account/password
Cache-Control: no-store
```
