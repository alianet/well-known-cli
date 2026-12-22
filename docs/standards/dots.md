# DOTS signal channel

```sh
well-known describe dots
well-known describe dots --capability
```

The external CoAP server owns `/.well-known/dots/{operation}` and the
operation-specific path parameters. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/dots.md)
for mitigation, configuration and heartbeat requirements.

Leave `dots` out of both `endpoints` and the `--services` map. If DOTS is
the only service, use `{}` as the CLI configuration. Publication is disabled
by default. `validate` rejects managed publication and HTTP delegation.
`server-config` refuses DOTS proxy mappings for both Apache and Nginx.

`init` skips DOTS and `render` has no document to return. `generate` and
`clean` preserve external files. Test the CoAP channel separately because
`inspect` checks HTTP deployments only.
