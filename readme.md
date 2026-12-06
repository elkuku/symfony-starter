# Symfony Starter

[![CI](https://github.com/elkuku/symfony-starter/actions/workflows/ci.yml/badge.svg)](https://github.com/elkuku/symfony-starter/actions/workflows/ci.yml)

Project page: [elkuku.github.io/symfony-starter](https://elkuku.github.io/symfony-starter/), with the [code coverage report](https://elkuku.github.io/symfony-starter/coverage/) of the latest `master`.
It is published by the GitHub Pages workflow after CI passes on `master`.

![Screenshot](assets/docs/screenshot.png)

## What's this??
An opinionated [Symfony](https://symfony.com) starter template with user management and social OAuth login, including:

* Symfony 8.*
* Docker compose file for PostgreSQL
* `dev` login form <br/> `prod` Social login with Google, GitLab, GitHub and [more](https://github.com/knpuniversity/oauth2-client-bundle#step-1-download-the-client-library)
* A user CRUD interface
* Bootstrap

## Installation
Create your own repository with GitHub's [Use this template](https://github.com/elkuku/symfony-starter/generate) button, or clone this one:
```shell
git clone https://github.com/elkuku/symfony-starter.git my-project
cd my-project
```
Then run
```shell
bin/install
```
OR execute the script content manually.

It needs Composer, the [Symfony CLI](https://symfony.com/download) and Docker with Compose v2 (`docker compose`).
On a fresh database it loads two users, `user` and `admin`, that you can log in with using the `dev` login form.

In production, set `APP_SECRET` to a random value of your own (in `.env.prod.local`, the server environment or the [secrets vault](https://symfony.com/doc/current/configuration/secrets.html)). It signs the remember-me cookies, and `.env` deliberately leaves it empty.
   
## Usage
Create and administer user accounts.
```shell
symfony console user-admin
```
Turn maintenance mode on or off, or show its status. While it is on, `public/index.php` answers every request with the static page `templates/maintenance.html` and status 503, except requests from the IP addresses or CIDR ranges given to `on` (e.g. your own, to check the site).
```shell
bin/maintenance on [IP|CIDR ...]
bin/maintenance off
bin/maintenance status
```
Start and stop the environment.
```shell
bin/start
```
```shell
bin/stop
```


## Deploy
Update the code on the server, then run `bin/deploy` in the project folder. It turns maintenance mode on before `composer install` and off after the migrations, but only if `bin/console about` succeeds. If maintenance mode was already on from `bin/maintenance`, it stays on.

If a step fails, the deploy stops and the site stays in maintenance mode. Fix the problem and run `bin/deploy` again.

`bin/deploy`, `bin/maintenance` and `bin/maintenance.php` come from [elkuku/symfony-utils](https://github.com/elkuku/symfony-utils); don't edit them here. `bin/deploy`, `bin/install`, `bin/start` and `bin/stop` run the scripts of that package from `vendor/`, so `composer update elkuku/symfony-utils` updates them (a new deploy script takes effect one deploy later). Only when a release changes the stubs or the maintenance scripts, get them with `composer recipes:install elkuku/symfony-utils --force --reset`.

## Testing

```shell
make tests
```

## Check for updates
Check for outdated PHP deps, recipes and assets.

```shell
composer check
```

## Database

<!-- doctrine-mermaid:start -->
```mermaid
---
title: "Database"
---
erDiagram
    user["User (user)"] {
        integer id PK "generated"
        string identifier UK
        string(50) role "enum UserRole"
        json params "nullable"
        string(100) google_id "nullable"
        integer git_hub_id "nullable"
        integer git_lab_id "nullable"
    }
```
<!-- doctrine-mermaid:end -->

After you change an entity, update the diagram with

```shell
composer db-diagram
```

## Screenshot

Retake the screenshot at the top with

```shell
composer screenshot
```

It logs in as `admin` with headless Google Chrome (via `playwright-core`, installed into `var/screenshot`) and needs Node.js and the fixtures loaded.

## Google login

The template ships two Google logins, "Continue with Google" (OAuth redirect) and "Sign in with Google" (Google's own button). Keep the one you need: see [Google login: pick one](doc/google-login.md).

----

Happy coding `=;)`
