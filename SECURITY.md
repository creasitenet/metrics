# Security

Metrics is meant for a trusted host. It has no authentication, and the collector can control Docker.

## Docker socket

The collector mounts `docker.sock` read-only. That is still root-equivalent: anyone who can reach the socket can control containers on the host. Only the collector should mount it, and it should not be exposed to an untrusted network.

## Dashboard

There is no login, no accounts and no rate limiting. Run it on loopback, behind a reverse proxy with authentication (Basic auth, OAuth2 proxy, VPN), or reach it through an SSH tunnel. `METRICS_BIND=0.0.0.0` exposes it on every interface; only do that behind an authenticating proxy.

## Data

SQLite lives in `./var/data` by default. Treat it like any other operational data: filesystem permissions, backups, and disk encryption if your policy requires it.

## Reporting a vulnerability

Do not open a public issue. Use GitHub's private security advisory for this repository, or the maintainer email on the GitHub profile. Include a short description, reproduction steps, and the commit you tested.
