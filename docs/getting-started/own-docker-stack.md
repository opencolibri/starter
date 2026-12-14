---
title: Your own Docker stack
description: Run the Colibri Starter tasks on a Docker stack your project already has, without the compose files of castor-php/docker.
sidebar:
  order: 4
---

The skeleton runs Sylius on the stack [castor-php/docker](https://github.com/castor-php/docker) generates. A project
that already has its own stack (other images, MariaDB, a Messenger worker, compose files written by another tool) can
keep it and still run the `sylius:*` tasks: themes, plugins, datasets, Admin menu.

## Keep your compose files

Turn off the compose files of castor-php/docker (0.12 or later) in the context of your `castor.php`, and point it at
your own:

```php
#[AsContext(default: true)]
function default_context(): Context
{
    return new Context([
        'generate_compose_files' => false,
        'compose_file' => 'docker/compose.yaml', // compose.yaml at the root by default
    ]);
}
```

castor-php/docker then writes no `compose.yaml`, `compose.generated.yaml`, `compose.override.yaml` nor bind-mounted
directory, and its `docker compose` commands run on your file. `docker:service:install`, `docker:service:remove` and
`docker:push`, which manage its own stack, stop with an error. See
[Using another Docker stack](https://github.com/castor-php/docker/blob/main/doc/configuration.md#using-another-docker-stack).

## Register the application

The tasks find the Sylius application through its service: register it, with the directory of the application, in a
listener of your `castor.php`:

```php
use Castor\Attribute\AsListener;
use Castor\Docker\Event\RegisterServiceEvent;
use OpenColibri\Starter\Core\Service\SyliusService;

#[AsListener(RegisterServiceEvent::class)]
function register_service(RegisterServiceEvent $event): void
{
    $event->addService((new SyliusService('app'))->withDirectory(__DIR__ . '/app'));
}
```

Its name (`app` here) names its tasks (`app:cache-clear`, `app:db:migrate`…) and the containers the commands run in.

## Where the commands run

The tasks run PHP, Composer and Yarn commands against the application (`bin/console …`, `composer require …`,
`yarn install`). Pick where:

- **In a builder service of your stack** (default): the commands run with `docker compose run` in the `{app}-builder`
  service (`app-builder` here) of your compose file. Give your stack a service with that name, with PHP, Composer and
  Yarn, the application mounted as its working directory, and access to the database.
- **Next to the application** (`COLIBRI_STARTER_RUNNER=local`): the commands run in the application directory, with the
  binaries the environment names. Use it when Castor runs inside your application container, or point the binaries
  at wrappers running the commands in that container:

  ```bash
  #!/bin/sh
  # bin/docker-php: runs PHP in the application container, from the same directory.
  exec docker compose -f docker/compose.yaml exec -T -w /var/www php php "$@"
  ```

  ```bash
  export COLIBRI_STARTER_RUNNER=local
  export COLIBRI_STARTER_PHP_BINARY="$PWD/bin/docker-php"
  export COLIBRI_STARTER_COMPOSER_BINARY="$PWD/bin/docker-composer"
  ```

  Only the `php …`, `bin/console …` and `composer …` commands go through these binaries: put a `yarn` wrapper first in
  your `PATH` too.

| Variable                           | Default    | Description                                                                 |
|------------------------------------|------------|-----------------------------------------------------------------------------|
| `COLIBRI_STARTER_RUNNER`           | `docker`   | `docker` (the `{app}-builder` service) or `local`                           |
| `COLIBRI_STARTER_PHP_BINARY`       | `php`      | PHP binary of the `php …` and `bin/console …` commands, in `local` mode     |
| `COLIBRI_STARTER_COMPOSER_BINARY`  | `composer` | Composer command of the `composer …` commands, in `local` mode              |
| `COLIBRI_STARTER_PHP_MEMORY_LIMIT` | `1G`       | `memory_limit` of the PHP commands, in `local` mode: empty keeps the one of PHP |

In `local` mode, the migrations run without `--all-or-nothing`, which Doctrine refuses on MariaDB.

## What to know

- **Your `src/` layout.** The plugin installers change the entities wherever your `src/` keeps them: they find them by
  the Sylius model they extend. The classes the tasks generate (admin menu listeners, the console command of the
  dev-kit) go next to yours, in the namespace of your `composer.json` autoload.
- **The dev-kit** (`dev-kit:*`) works from the command line: name your channel with `shop.channel` in `starter.yaml`
  when the shop has several, and leave `dataset` out, as the datasets load into the `WEB_STORE` channel of the starter
  fixtures (see [Which channel](../dev-kit/index.md#which-channel)). Its admin is not installed on your stack.
- **Dataset builder.** `starter-dataset-builder` needs the `fileinfo` PHP extension, which the Castor static binary
  lacks: run Castor from its [phar](https://castor.jolicode.com/installation/) to build datasets.
