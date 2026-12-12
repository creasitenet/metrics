# Metrics

A small, self-hosted Docker monitor for one host. A collector reads `docker.sock` every 30 seconds and writes CPU/RAM history to SQLite. The web UI reads that database and shows the last hour of charts plus a recent log tail.

![Metrics dashboard](docs/screenshots/dashboard.png)

This is a personal project, not a product. If you need live logs, use [Dozzle](https://dozzle.dev/). If you need alerts or several hosts, use [Beszel](https://beszel.dev/). Metrics exists because I wanted a real Symfony/Doctrine/HTMX app to work on, and because one SQLite file is enough for a single VPS. It is MIT-licensed and maintained on a best-effort basis.

## What it does

- Samples the host and its containers every `COLLECTOR_INTERVAL` seconds.
- Keeps one hour of 30s buckets in SQLite, plus the latest log tail per container.
- One page: sidebar grouped by Compose project (or `dev.dozzle.group`), CPU/RAM charts, log tail.
- Updates with HTMX. No SPA, no websocket.
- No login. Put it behind a reverse proxy or an SSH tunnel.

## Run it

```bash
cp .env.dist .env
# set APP_SECRET, then:
docker compose up -d --build
```

The dashboard listens on `http://127.0.0.1:8080` by default. Change `METRICS_PORT` if that port is taken. The collector is the only service with `docker.sock`; the web container only reads SQLite.

For a reverse proxy, comment out `ports:` and uncomment the `proxy-tier` network in `compose.yaml`. The service is then reachable as `http://metrics:80` on that network. See the comments in the file.

Without Docker:

```bash
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:collector:loop   # terminal 1
symfony server:start                # terminal 2
```

## Configuration

Copy `.env.dist` to `.env` and change what you need. The useful knobs:

| Variable | Default | What it does |
|---|---|---|
| `COLLECTOR_INTERVAL` | `30` | Sample period and dashboard refresh, in seconds |
| `METRICS_PORT` | `8080` | Host port |
| `METRICS_BIND` | `127.0.0.1` | Set to `0.0.0.0` only behind an authenticating proxy |
| `METRICS_RAW_HOURS` | `2` | How long to keep raw buckets |
| `METRICS_LOG_TAIL` | `500` | Log lines stored per container |
| `METRICS_LOG_RETENTION_DAYS` | `7` | Log retention |

See `.env.dist` for the rest.

## Operations

- Health: `curl -fsS http://localhost:8080/healthz`
- Force a collection: `docker compose exec collector php bin/console app:collector:run -v`
- Retention: runs on the collector's first cycle of the day. It prunes old buckets, legacy sample tables, old logs, and containers that are no longer in `docker ps -a`.
- Backup: stop both containers, copy `./var/data/metrics.sqlite*`, start again.
- Upgrade: `docker compose up -d --build`. Migrations run when the web container starts.
- Reclaim disk after a big prune: `docker compose exec metrics php bin/console app:sqlite:vacuum` (stop the collector first on a busy host).

## Development

```bash
composer test        # PHPUnit
composer analyse     # PHPStan + container lint
composer cs-check    # php-cs-fixer
```

The code is split by job: `src/Collector/Docker` talks to the Engine API, `src/Metrics` writes data, `src/Controller` and `templates/dashboard` render it. Tests live in `tests/`. See [CONTRIBUTING.md](CONTRIBUTING.md).

HTMX, Idiomorph and Chart.js are vendored in `public/assets/vendor/`. The Idiomorph build is patched so OOB swaps with `innerHTML`/`none` do not throw; re-apply that guard when upgrading.

## Data model

| Table | Contents |
|---|---|
| `container` | Name, image, Compose labels, health, last CPU/RAM |
| `host_state` | One row with the latest host snapshot |
| `metric_bucket` | 30s CPU/RAM buckets for the host and each container |
| `container_log` | Recent stdout/stderr lines |
| `container_sample` / `host_sample` | Old per-sample tables, only read for cleanup |

CPU is on the `docker stats` scale: 100% means one full core. Host CPU can exceed 100%.

The host uptime in the header comes from `/proc/uptime`, so it is empty on Docker Desktop for macOS. Container uptime comes from Docker's `Status` string.

## Security

Mounting `docker.sock` is effectively root on the host. Only the collector mounts it, read-only. The dashboard has no authentication: use a proxy, a VPN, or an SSH tunnel. See [SECURITY.md](SECURITY.md).

## License

MIT.
