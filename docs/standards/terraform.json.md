# Terraform remote service discovery

Path `/.well-known/terraform.json`. **Core level L2**. Disabled by default.

[Terraform discovery](https://developer.hashicorp.com/terraform/internals/remote-service-discovery) maps versioned service IDs to base URLs. Terraform resolves relative URLs against the final discovery URL after redirects. Only advertise trusted endpoints. Terraform may send credentials to them. The [login protocol](https://developer.hashicorp.com/terraform/internals/login-protocol) uses a public client ID and OAuth endpoint URLs. Never put secrets in this file.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/terraform.json.md) for validation and transport limits.

Start with `vendor/bin/well-known init --profile=publishing --format=json` or save this as `well-known.json`.

```json
{
  "endpoints": {
    "terraform.json": {
      "enabled": false,
      "mode": "static",
      "services": {
        "modules.v1": "../modules/v1/",
        "providers.v1": "https://registry.example.com/v1/",
        "login.v1": {
          "client": "terraform-cli",
          "authz": "/oauth/authorize",
          "token": "/oauth/token",
          "ports": [10000, 10010]
        }
      }
    }
  }
}
```

Set `enabled` to true after review. Use `apache` instead of `nginx` for Apache. Run the final command after deployment.

```sh
vendor/bin/well-known describe terraform.json
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render terraform.json --config=well-known.json
mkdir -p public state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/state"
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only
```
