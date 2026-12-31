# Security policy

## Reporting a vulnerability

Please don't open a public issue. Use
[GitHub's private reporting form](https://github.com/freepeace13/equalsite/security/advisories/new)
and include the steps to reproduce and the impact you expect.

If the problem is with one particular instance rather than the software, contact
whoever runs it. The address is in its `/.well-known/security.txt`.

## Supported versions

Fixes go into the latest version on `main`.

## Known limitation: scans can reach private networks

The crawler loads the URLs that users submit and does not block private or
link-local addresses. Anyone with an account can therefore make the server request
internal services. Turn off sign-up, or restrict the crawler's outbound traffic, as
described in [docs/self-hosting.md](docs/self-hosting.md#lock-it-down).
