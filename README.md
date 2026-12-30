# Zion Light core

The shared core of [Zion Light Web](https://github.com/VilsHub/zionlight-web) and [Zion Light API Server](https://github.com/VilsHub/zionlight-api-server): requests, routes, pages, database, validation, mail, queues, the schedule and the `php zlight` commands.

You do not install it by itself. Start a project from one of the two, and it comes along:

```bash
composer create-project vilshub/zionlight-web my-site
```

## Update a project

```bash
composer update vilshub/zionlight-core
```

Read the [changelog](changelog.md) first when the major version changes.

## Folders

| Folder | Holds |
|---|---|
| `src/boot/` | What runs for a web request (`site.php`) and for a command (`cli.php`) |
| `src/core/`, `src/helpers/`, `src/traits/`, `src/functions/` | The framework |
| `src/testing/` | The tools for the tests of a project |
| `templates/` | What the `create:` commands write. `api/` holds the versions for a project without pages |
| `misc/` | PHP settings for each environment, and the database certificate |

A project with `pagesFile` in its `config/app.php` is a site. Without it, it is an API and answers in JSON.

## Documentation

[Zion Light Web](https://docs.vilshub.net/zlw/) and [Zion Light API Server](https://docs.vilshub.net/zlas/)
