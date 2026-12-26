# dump-loader-bundle

Load a SQL dump into your Symfony app's database from a web page, and watch it run step by step.

> [!WARNING]
> Drops every table of the target database. Dev and staging only, behind an authenticated route.

![Picking a dump, ticking an option, confirming, then following the load live until every step is done](doc/images/web.gif)

## Why

Refreshing a staging database from a production dump means SSH access, a `zcat | mysql` you
retype every time, then migrations, cache clear and an admin password to put back. Whoever is not
comfortable with a terminal waits for whoever is, and nobody sees how far the restore has got.

dump-loader turns that into a page: pick the dump, tick the steps, confirm. The load runs in a
detached process, so closing the tab does not stop it, and the page follows it live.

| step | what it does |
|---|---|
| **Empty the database** | drops every table and view of the target database |
| **Restore the database** | streams the dump (`.sql`, `.sql.gz`) into the `mysql` client, memory stays flat |
| **Run migrations** | `doctrine:migrations:migrate`, optional |
| **Clear caches** | `cache:clear`, optional |
| **your own** | any console command declared in YAML, or a PHP class |

## Follow a load

![A load in progress: the restore step running, its last log lines, the full log open below](doc/images/monitor-running.png)

- Each step shows its status, its duration and, while it runs, its last log lines. The full log
  opens below.
- **Abort this load** stops the running step and the job. Every job is kept in history, with who
  asked for it.
- The monitor runs on its own kernel, mounted before your app's. It keeps answering while the
  `DROP TABLE` leaves your app unable to boot.

![A completed load: every step ticked with its duration](doc/images/monitor-completed.png)

## From the terminal

![dump-loader:load in a terminal: pick a dump, tick an option, confirm, follow the progress bar, then the final report](doc/images/cli.gif)

The same flow, the same rules and the same history as the web page. Interactive by default, fully
scripted with `-n`, exit code `0` only when the load completed:

```bash
bin/console dump-loader:load
bin/console dump-loader:load prod.sql.gz --option=run_migrations --force -n
```

With [`symfony/tui`](https://symfony.com/doc/current/tui.html) installed you get the rich terminal
UI above, otherwise plain console output.

## Requirements

- PHP 8.4+ with `zlib`, `pdo_mysql` and, for `dump-loader:load`, `pcntl`
- Symfony 6.4, 7.4 or 8.1+
- MySQL or MariaDB, and the `mysql` client in the PHP image
- `clear_env = no` in the php-fpm pool
- `var/dump-loader` writable, `bin/console` executable by php-fpm
- Linux or macOS

## Install

```bash
composer require gilles-g/dump-loader-bundle
```

Register `DumpLoader\DumpLoaderBundle::class => ['all' => true]` in `config/bundles.php`.

`config/packages/dump_loader.yaml`

```yaml
dump_loader:
    source:
        directory: '%kernel.project_dir%/var/dumps'
    target_database:
        dsn: '%env(DATABASE_URL)%'
```

`config/routes/dump_loader.yaml`

```yaml
dump_loader:
    resource: '@DumpLoaderBundle/Resources/config/routes.php'
    prefix: /dump-loader
```

`config/packages/security.yaml`

```yaml
security:
    access_control:
        - { path: ^/dump-loader, roles: ROLE_ADMIN }
```

`public/index.php`: mount the monitor before the app kernel, so it survives the `DROP TABLE`.

```php
return function (array $context) {
    $uri = $_SERVER['REQUEST_URI'] ?? '';

    if (str_starts_with($uri, '/dump-loader/monitor') && \in_array($context['APP_ENV'], ['dev', 'staging'], true)) {
        return new DumpLoader\Monitor\MonitorKernel(
            $context['APP_ENV'],
            (bool) $context['APP_DEBUG'],
            dirname(__DIR__),
            '/dump-loader/monitor',
        );
    }

    return new App\Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
```

Keep the `APP_ENV` guard: without it, the monitor answers in production.

Then check the host, drop a dump in `var/dumps` and open `/dump-loader`:

```bash
bin/console dump-loader:check
```

![The dashboard: available dumps, the load form with its options, the history](doc/images/dashboard.png)

## Run a command after the load

```yaml
dump_loader:
    after_load:
        reset_admin_password:
            label: 'Reset the admin password'
            command: ['dbal:run-sql', 'UPDATE admin_user SET password = "%env(ADMIN_PASSWORD)%" WHERE id = 1']
```

It shows up as a checkbox in the page and as an `--option` on the command line. Need PHP? Implement
`DumpLoader\Step\OptionalStep`, see [custom steps](doc/steps.md).

## Try it

The repository ships a small demo app: the real bundle, three generated dumps, and a stand-in for
the `mysql` client that swallows the SQL at a steady pace, so no database server is needed.

```bash
make install
make demo        # http://127.0.0.1:8099/dump-loader/
```

A step can ask for inputs when the load is requested, typed in the UI or given on the command line:

```yaml
dump_loader:
    after_load:
        assign_user:
            command: ['app:assign-user', '--user={user_id}']
            inputs:
                user_id: { label: 'User id', type: int }
```

```bash
bin/console dump-loader:load dumps/prod.sql.gz --option=assign_user --input=assign_user.user_id=42 --force -n
```

The inputs are checked before anything is dropped. A `sensitive` input is never shown, logged nor
stored in the job history. See [step inputs](doc/steps.md#inputs).

## Documentation

- [Configuration](doc/configuration.md)
- [Custom steps](doc/steps.md)
- [Command line](doc/cli.md)
- [How it works](doc/how-it-works.md)
- [Troubleshooting](doc/troubleshooting.md)
- [Upgrading](UPGRADE.md)

## Contributing

Run `make quality` before opening a pull request. `make help` lists every target.

The animations and screenshots of this page are recorded from the demo app: `make demo-record`
rewrites `doc/images/` (needs Docker, Playwright with Chromium, `vhs` and `ffmpeg`).

## License

MIT, see [LICENSE](LICENSE).
