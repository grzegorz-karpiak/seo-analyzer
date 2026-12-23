# Security Policy

## Supported versions

Security fixes are provided for the latest 1.x release and, from 2.0.0 on, for
the latest 2.x release.

| Version | Supported |
|---------|-----------|
| 2.x     | yes, from 2.0.0 |
| 1.x     | yes (latest release) |
| < 1.0   | no |

## URL fetching security model

When the analyzer fetches a remote page it:

- only allows `http`/`https` and rejects URLs with embedded credentials;
- resolves and validates the destination at connection time, rejecting
  loopback, private, link-local, multicast, reserved, unspecified and
  documentation addresses (IPv4 and IPv6, including IPv4-mapped IPv6) and cloud
  metadata endpoints, then pins the validated address so DNS rebinding cannot
  redirect the connection; a handler that cannot pin the address fails closed
  (`http.destination_denied`) instead of connecting unvalidated;
- follows at most 5 redirects, re-validating every hop and not forwarding
  `Authorization`/`Cookie` headers across origins;
- enforces 5 s connect and 10 s total timeouts and a 2 MiB streamed body limit
  (counted after decompression);
- only accepts `text/html` and `application/xhtml+xml` for page fetches
  (`robots.txt`/`sitemap.xml` use a relaxed plain-text/XML profile).

The defaults live in `SeoAnalyzer\HttpClient\FetchPolicy`. Limits and error
codes are documented in [README.md](README.md), migration notes in
[UPGRADE-2.0.md](UPGRADE-2.0.md). Requests to private addresses are denied by
default; `FetchPolicy::$allowedPrivateHosts` exists for tests only and must not
be used in production. Ambient proxy environment settings are ignored so the
connection cannot be re-routed through a proxy that resolves the destination
itself.

## Reporting a vulnerability

Please do **not** open a public issue for security problems.

Report them privately to **grzegorz@karpiak.pl** with:

- a description of the issue and its impact,
- steps to reproduce (or a proof of concept),
- the affected version.

You can expect an initial response within a few days. Once the issue is
confirmed, a fix and a new release will be prepared, and the issue will be
disclosed publicly after the release.
