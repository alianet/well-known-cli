# CoRE Resource Directory simple registration

```sh
well-known describe rd
well-known describe rd --capability
```

The CLI describes the empty CoAP POST to `/.well-known/rd`. Leave `rd`
out of both `endpoints` and `--services` in all profiles. The resource is
disabled by default. Use `{}` as the CLI configuration if this is your only
service. [RFC 9176 §4](https://www.rfc-editor.org/rfc/rfc9176.html#section-4)
excludes simple registration from HTTP, even when the directory supports
HTTP for ordinary registration.

`validate` rejects managed publication and HTTP delegation. An `rd` upstream
makes `server-config` exit with code 2 before emitting Apache or Nginx rules.
`init` skips the resource and `render` rejects it. Generation and cleanup
preserve external files. HTTP inspection cannot check registration.
Use the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/rd.md)
to verify the exchange on the external CoAP service.
