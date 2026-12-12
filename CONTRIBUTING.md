# Contributing

Issues and PRs are welcome when they fit the scope: one host, SQLite, no auth, no extra services.

## Local setup

```bash
cp .env.dist .env
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:collector:loop   # terminal 1
symfony server:start                # terminal 2
```

## Checks

```bash
composer test
composer analyse
composer cs-check
```

Keep changes small and focused. If you want to add a database, an auth layer, alerts or multi-host support, open an issue first. Those are deliberate non-goals for this project.
