# Tor relay ownership proofs

Path `/.well-known/tor-relay/rsa-fingerprint.txt` for RSA. Path `/.well-known/tor-relay/ed25519-master-pubkey.txt` for Ed25519. **Core level L2**. Both files are disabled by default.

[Tor proposal 326](https://spec.torproject.org/proposals/326-tor-relay-well-known-uri-rfc8615.html) uses these files to link a domain to its relays. Replace the examples with public identifiers from relays you operate. Enable each file independently. Never list bridges, hashed bridge fingerprints, private keys or seeds. There is no endpoint at `/.well-known/tor-relay`.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/tor-relay.md) for field and transport requirements. Use HTTPS with a trusted certificate and allow automated retrieval.

Start with `vendor/bin/well-known init --profile=security --format=json` or save this as `well-known.json`.

```json
{
  "endpoints": {
    "tor-relay/rsa-fingerprint.txt": {
      "enabled": false,
      "mode": "static",
      "fingerprints": ["A234567890123456789012345678901234567ABC"]
    },
    "tor-relay/ed25519-master-pubkey.txt": {
      "enabled": false,
      "mode": "static",
      "publicKeys": ["yp0fwtp4aa/VMyZJGz8vN7Km3zYet1YBZwqZEk1CwHI"]
    }
  }
}
```

Enable the selected entries after review. The CLI limits configuration files and inspected bodies to 256 KiB each. Use `apache` instead of `nginx` for Apache. Run inspection after deployment.

```sh
vendor/bin/well-known describe tor-relay
vendor/bin/well-known describe tor-relay/rsa-fingerprint.txt --capability
vendor/bin/well-known describe tor-relay/ed25519-master-pubkey.txt --capability
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render tor-relay/rsa-fingerprint.txt --config=well-known.json
vendor/bin/well-known render tor-relay/ed25519-master-pubkey.txt --config=well-known.json
mkdir -p public state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/state"
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only
```
