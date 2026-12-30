# DID Configuration

Path `/.well-known/did-configuration.json`. A domain publishes signed credentials linking its origin to one or more decentralized identifiers.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/did-configuration.json.md) for validation rules and limitations.
The example signature is fictional. Replace the entire credential with a signed credential for your exact origin before enabling publication. Keep private keys offline. Core checks structure and dates only. Verify signatures independently and rotate credentials before expiry.

Run `vendor/bin/well-known init --profile=identity` for a disabled template. Save the example as `well-known.json`.

```json
{
  "endpoints": {
    "did-configuration.json": {
      "enabled": false,
      "@context": "https://identity.foundation/.well-known/did-configuration/v1",
      "linked_dids": [
        {
          "@context": [
            "https://www.w3.org/2018/credentials/v1",
            "https://identity.foundation/.well-known/did-configuration/v1"
          ],
          "type": [
            "VerifiableCredential",
            "DomainLinkageCredential"
          ],
          "issuer": "did:example:alice",
          "issuanceDate": "2025-01-01T00:00:00Z",
          "expirationDate": "2099-01-01T00:00:00Z",
          "credentialSubject": {
            "id": "did:example:alice",
            "origin": "https://example.com"
          },
          "proof": {
            "type": "Ed25519Signature2020",
            "created": "2025-01-01T00:00:00Z",
            "verificationMethod": "did:example:alice#key-1",
            "proofPurpose": "assertionMethod",
            "proofValue": "zExampleOnly"
          }
        }
      ]
    }
  }
}
```

Set `enabled` to `true` in your deployment copy. Validate each credential against the public origin.

```sh
vendor/bin/well-known describe did-configuration.json --capability
vendor/bin/well-known validate --config=well-known.json --origin=https://example.com
vendor/bin/well-known render did-configuration.json --config=well-known.json
mkdir -p public well-known-state
vendor/bin/well-known generate --config=well-known.json --origin=https://example.com --output="$PWD/public" --state-dir="$PWD/well-known-state" --only=did-configuration.json --dry-run
vendor/bin/well-known server-config nginx --config=well-known.json --origin=https://example.com
```

Remove `--dry-run` to write the file. Serve it as `application/json` with the generated headers.
After deployment, run `vendor/bin/well-known inspect https://example.com --config=well-known.json --configured-only` against your own site.
