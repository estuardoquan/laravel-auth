# laravel-auth — V1 integration plan and setup

Refs as of 2026-12-01; [`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce) `e85f1ba` 2026-12-04; [`estuardoquan/laravel-geolocation`](https://github.com/estuardoquan/laravel-geolocation) `58c5b9b` 2026-12-05. Package state checked at [`estuardoquan/laravel-auth`](https://github.com/estuardoquan/laravel-auth) `96f5965` on 2026-12-08.

## Context

- An earlier Laravel ecommerce application (VueJS PWA, Laravel API, Passport OAuth with PKCE, checkout) is being split into reusable Laravel packages. Symfony equivalents of the same packages are planned.
- [`estuardoquan/laravel-auth`](https://github.com/estuardoquan/laravel-auth) is the authentication scaffolding of the Laravel application inside the [`estuardoquan/ecommerce-website`](https://github.com/estuardoquan/ecommerce-website) Docker Compose stack, with [`laravel/passport`](https://github.com/laravel/passport) as the OAuth2 server. `laravel-auth:install` installs and configures Passport.

## Repositories

| Repository | Role | Ref |
|---|---|---|
| [`estuardoquan/laravel-auth`](https://github.com/estuardoquan/laravel-auth) | Authentication scaffolding package (Breeze fork), command `laravel-auth:install`; options in `InstallCommand::$signature` (`src/Console/InstallCommand.php`), documented in `README.md` at `a58d9be`; Inertia and Passport controllers and the requests in `src/Http`, routes in `routes/` | `96f5965` |
| [`estuardoquan/ecommerce-website`](https://github.com/estuardoquan/ecommerce-website) | Compose stack and Laravel application (`laravel/`) in which the package is installed (Steps) | `eeaeb2d` |
| [`estuardoquan/vite-plugin-https`](https://github.com/estuardoquan/vite-plugin-https) | Vite HTTPS plugin, added by `laravel-auth:install --https` as `github:estuardoquan/vite-plugin-https` | `d147ca2` |
| [`estuardoquan/projects`](https://github.com/estuardoquan/projects) | V1 reference: `ecomm/api.bak` (backend, Laravel 12), `vue-app/app` (PKCE client). At `556a1c2` (`main`), `vue-app/` is moved to `vue-app.bak/` and a new `vue-app/` is added; `ecomm/` is unchanged | `11dc34d` |
| [`laravel/passport`](https://github.com/laravel/passport) | OAuth2 server; `require` of [`estuardoquan/laravel-auth`](https://github.com/estuardoquan/laravel-auth) (`^13.12`); locked `v13.12.0` in the application at `eeaeb2d` | `12cafd6` (`13.x`) |
| [`laravel/laravel`](https://github.com/laravel/laravel) | Application skeleton; `composer create-project` installs release `v13.11.0` (`06d016a`); `laravel/framework` locked `v13.44.1` | — |
| [`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce) | Package `EQ\Laravel\Ecommerce`, command `ecommerce:init`; install order: Decisions | `e85f1ba` |
| [`estuardoquan/laravel-geolocation`](https://github.com/estuardoquan/laravel-geolocation) | Package `EQ\Laravel\Geolocation`: `AddressStoreRequest`, actions `StoreAddress`, `AttachAddress`, `stubs/addresses/resources/js/`; used by the `settings/Addresses` page (Phase 6b) | `58c5b9b` |

## Steps

Steps 0–2 (reference repository, images, stack repository, compose file links, stack environment, Laravel project, database) are outside the scope of this package. Commands run from the root of the [`estuardoquan/ecommerce-website`](https://github.com/estuardoquan/ecommerce-website) checkout unless the step says otherwise.

### Step 3: laravel-auth repository

```bash
docker compose run --rm --no-deps phpfpm composer config repositories.laravel-auth vcs https://github.com/estuardoquan/laravel-auth
```

### Step 4: laravel-auth package

```bash
docker compose run --rm --no-deps phpfpm composer require estuardoquan/laravel-auth:dev-main
```

*Without `--dev`: the package registers its routes and controllers on every request (Decisions); `composer install --no-dev` does not autoload `require-dev` packages. `laravel/composer.json` at `eeaeb2d`: `estuardoquan/laravel-auth` in `require-dev`; `laravel/composer.lock` locks `39504e5`.*

### Step 5: laravel-auth install

```bash
docker compose run --rm --no-deps phpfpm php artisan laravel-auth:install vue --typescript --https --proxy --uuid
```

*Options: `InstallCommand::$signature` in `src/Console/InstallCommand.php`; documented in `README.md` at `a58d9be`. `--proxy` implies `--container`; both skip `npm install && npm run build` (Known issues 1).*

### Step 6: Node packages

#### a. Dependencies

```bash
docker compose run --rm --no-deps vite npm install --allow-git=root
```

*`--allow-git=root` is required on npm 12 for `vite-plugin-https` (Known issues 2).*

#### b. shadcn-vue components

```bash
docker compose run --rm --no-deps vite npx shadcn-vue@2.9.0 add button card input label field
```

*Writes `resources/js/Components/ui` (27 files: `button`, `card`, `field`, `input`, `label`, `separator`) from `components.json`; `Components/LoginForm.vue` and `Pages/Auth/Authorize.vue` import them. The CLI fetches the components from the live registry at run time.*

### Step 7: Migrations

#### a. Database services

```bash
docker compose up -d mysql redis
```

#### b. MySQL readiness

```bash
docker compose logs mysql
```

*Ready when the log shows `ready for connections` with `port: 3306`. On a new volume MySQL initialises and restarts once. `depends_on` does not wait for readiness.*

#### c. Migrate and seed

```bash
docker compose run --rm phpfpm php artisan migrate:fresh --seed
```

*Recreates all tables. `DatabaseSeeder` creates `test@example.com` with password `password` (`UserFactory`).*

## Decisions

- Passport is installed and configured by `laravel-auth:install`; with `--uuid`, users and Passport user and owner relations use UUIDs.
- Controllers of the Inertia stack (`Auth/AuthenticatedSessionController`, `Auth/ConfirmablePasswordController`, `Auth/EmailVerificationNotificationController`, `Auth/EmailVerificationPromptController`, `Auth/NewPasswordController`, `Auth/PasswordController`, `Auth/PasswordResetLinkController`, `Auth/RegisteredUserController`, `Auth/VerifyEmailController`, `ProfileController`) and of Passport (`Auth/AuthenticatedApiController`, `OAuth/ApproveAuthorizationController`, `OAuth/DenyAuthorizationController`) are package classes in `src/Http/Controllers`, namespace `EQ\Laravel\Auth\Http\Controllers`; not copied to the application. The package routes `routes/auth.php`, `routes/api.php` and `routes/oauth.php` import them.
- Requests `Auth/LoginRequest` and `ProfileUpdateRequest` are package classes in `src/Http/Requests`, namespace `EQ\Laravel\Auth\Http\Requests`; not copied to the application. The package controllers import them.
- The login redirect through `Inertia::location()` applies to the Inertia stack (`AuthenticatedSessionController::store()`, return type `Symfony\Component\HttpFoundation\Response`).
- The package targets the Inertia Vue stack with TypeScript (`laravel-auth:install vue --typescript`). The Blade stack is removed (`src/Console/InstallsBladeStack.php`, `blade` stack argument and prompt choice, Blade stubs of `stubs/default`). The JavaScript Vue stack (without `--typescript`) is kept and not maintained: `stubs/vue` holds `.eslintrc.cjs`, `vite.config.js`, `resources/js/app.js` and `resources/js/ssr.js`, with no `Components`, `Layouts` or `Pages`; [shadcn-vue](https://shadcn-vue.com/docs/javascript) provides JavaScript components (`components.json` `typescript: false`). Set aside: conversion of the JavaScript Vue stack to shadcn-vue.
- Stub trees: `stubs/common` (`.prettierrc`, `jsconfig.json`, `resources/css/app.css`, `resources/views/app.blade.php`, `routes/api.php`, `pest-tests/Feature` and `tests/Feature` (`Auth/PasswordUpdateTest.php`, `ProfileTest.php`)); `stubs/vue` (JavaScript branch; `vite.config.js` copied for both branches); `stubs/vue-ts` (TypeScript branch); `stubs/default` (test stubs copied by `installTests()`).
- The TypeScript Vue stack of [`estuardoquan/laravel-auth`](https://github.com/estuardoquan/laravel-auth) is the shadcn-vue stack; `Auth/Login` and `Auth/Authorize` use shadcn-vue, the remaining pages are Breeze and are to be converted. `Components/ui` is not shipped in `stubs/vue-ts`; the components are generated in the application with the shadcn-vue CLI from `components.json` (Step 6b). Set aside: a separate `--shadcn` option, separate stub trees for shadcn-vue and Passport pages, and `Components/ui` shipped as stubs.
- The authorization page is rendered as `Auth/Authorize`. Set aside: `Auth/OAuth/Authorize`.
- Migrations are rebuilt with `migrate:fresh` after the install (Step 7).
- `typescript` stays below 7 while `vue-tsc` 3 is used (Known issues 3). `src/Console/InstallsInertiaStacks.php` adds `typescript` `^5.6.3` and `vue-tsc` `^3.3.14` under `--typescript`.
- CORS (`config/cors.php` `paths` `api/*`, `oauth/*`) is configured by `laravel-auth:install`; the approve, deny and API logout routes are package routes.
- [`laravel/passport`](https://github.com/laravel/passport) is part of the package: `composer.json` `require` `laravel/passport` `^13.12`. `laravel-auth:install` sets up Passport on every install; no `--passport` option; `install:api` is not called. `configurePassport()`: `vendor:publish` of `passport-config`; `vendor:publish` of `passport-migrations` when no `*_create_oauth_clients_table.php` migration exists; `passport:keys` when `Passport::keyPath('oauth-private.key')` is absent; `User` model, `api` guard, authorization view, CORS; application `routes/api.php` created from `stubs/common/routes/api.php` (routes commented out) when absent, and registered in `bootstrap/app.php` (`api:`).
- `AuthServiceProvider` is loaded on every request: not a `DeferrableProvider`; no `runningInConsole()` return in `boot()`.
- Routes are registered by the package. `AuthServiceProvider::boot()`: `routes/auth.php` under the `web` middleware; `routes/api.php` (`POST /logout`, `api.logout`, `auth:api`) under the `api` middleware and prefix `api`. `Passport::ignoreRoutes()` in `register()`; `routes/oauth.php`, a copy of [`laravel/passport`](https://github.com/laravel/passport) `v13.12.0` `routes/web.php`, in the group of `PassportServiceProvider::registerRoutes()` (`as` `passport.`, `prefix` `config('passport.path', 'oauth')`, `namespace` `Laravel\Passport\Http\Controllers`, `middleware` `config('passport.middleware', [])`). In `routes/oauth.php`, `POST` and `DELETE /authorize` (names `authorizations.approve`, `authorizations.deny`; middleware `web` and `auth` with `config('passport.guard')`) use the package controllers `OAuth/ApproveAuthorizationController` and `OAuth/DenyAuthorizationController`; the approve and deny routes of the copy are commented out. Route files are not copied to the application. Application routes load after package providers and replace package routes with the same method and URI.
- `laravel-auth:install` writes no providers, middleware, routes or trusted proxies. `Vite::prefetch()` is added by hand to the application `AppServiceProvider`. `HandleInertiaRequests`: registered in [`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce) or in the application (not decided). Trusted proxies: configured in [`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce) or in the application (not decided).
- Passport scopes (V1 `Passport::tokensCan()`): set aside; to be provided by another package. API check (`POST /api/check`): set aside.
- Install order: `laravel-auth:install vue --typescript` runs before [`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce) `ecommerce:init` (Inertia, shadcn-vue `components.json`, `Components/ui`). Set aside: install in either order.
- Settings controller stub and `settings/Addresses` page: [`estuardoquan/laravel-auth`](https://github.com/estuardoquan/laravel-auth), using [`estuardoquan/laravel-geolocation`](https://github.com/estuardoquan/laravel-geolocation) `AddressStoreRequest`, `StoreAddress` and `AttachAddress`; no address controller in [`estuardoquan/laravel-geolocation`](https://github.com/estuardoquan/laravel-geolocation).

## Known issues

1. **`phpfpm` has no Node.js.** `estuardoquan/phpfpm:alpine` (`Dockerfiles/main`) installs no Node.js or npm. `laravel-auth:install --proxy` does not run `npm install && npm run build`; `estuardoquan/node:alpine` (service `vite`) has npm and mounts `./laravel` at `/home/node/app`.
2. **npm 12 refuses git dependencies by default.** `allow-git` defaults to `none` as of npm 12 ([`npm/cli`](https://github.com/npm/cli) `@npmcli/config` definitions); values `all`, `none`, `root`. With no `vite-plugin-https` in `node_modules`, `npm install` fails with `EALLOWGIT … Refusing to fetch "vite-plugin-https@github:estuardoquan/vite-plugin-https"`; `--allow-git=root` and `--allow-git=all` install it (npm 12.2.3). Git dependencies already installed are not removed.
3. **TypeScript 7 and Vue tooling.** `vue-tsc` `3.3.14` depends on `@volar/typescript` `2.4.30`, peer `typescript "<7"`. `typescript` `7.0.2` exports only `.` (`./lib/version.cjs`), `./package.json` and `./unstable/*`:
   1. `vue-tsc` fails with `ERR_PACKAGE_PATH_NOT_EXPORTED: Package subpath './lib/tsc' is not defined by "exports"`.
   2. `vite build` fails: `vue/compiler-sfc/register-ts.js` loads `typescript` to resolve imported prop types, and `Components/ui/button/Button.vue`, `label/Label.vue`, `separator/Separator.vue` fail with `Failed to resolve extends base type`.
   3. `ncu -u` sets `typescript` `^7.0.2`.
   4. Builds tested passing: `typescript` `^6.0.3` with `vue-tsc` `^3.3.14`; `typescript` → `npm:@typescript/typescript6@^6.0.2` with `@typescript/native` → `npm:typescript@^7.0.2` ([Announcing TypeScript 7.0](https://devblogs.microsoft.com/typescript/announcing-typescript-7-0/)).
   5. Upstream: TypeScript `7.1.0-beta` adds content mappers; Vue Language Tools v4 replaces `vue-tsc` with `@vue/content-mapper` (`4.0.0-alpha.5`, peer `typescript >=7.1.0-beta`). Tracking: [`vuejs/language-tools#5381`](https://github.com/vuejs/language-tools/issues/5381) ([#6121](https://github.com/vuejs/language-tools/discussions/6121) closed as duplicate).
4. **`vite` service has no `start` script to run.** The image's `CMD` is `npm run start`. `laravel-auth:install` adds no `start` script: it edits `build` (`--typescript`, `--ssr`) and adds `lint` (`--eslint`); after Step 5 the `package.json` scripts are `build` and `dev`. `laravel/package.json` at `b711dad` has `"start": "vite"`.
5. **`vite build` reads the HTTPS certificate.** `vite-plugin-https` reads `site.crt` and `site.key` from `VCONF_HTTPS_PATH` in its `config()` hook, which also runs for `vite build`. Unset variable: `TypeError [ERR_INVALID_ARG_TYPE]`; missing files: `ENOENT`.
6. **Package classes reference application classes and packages outside `require`.** In `src/Http/Controllers`, the controllers other than `OAuth/*` extend `App\Http\Controllers\Controller` (Laravel skeleton). `src/Http/Controllers/Auth/RegisteredUserController.php` and `src/Http/Requests/ProfileUpdateRequest.php` import `App\Models\User`. `composer.json` `require` has no `inertiajs/inertia-laravel`; `laravel-auth:install` requires it in the application. `phpstan.neon.dist` analyses `src` at level 0; not run on `src/Http` (no backing data).
7. **Passport routes copy.** `routes/oauth.php` is `laravel/passport` `v13.12.0` `routes/web.php` with the approve and deny routes replaced by the package controllers; route changes in later Passport versions are not reflected (`require` `^13.12`).
8. **Skeleton `GET /` and the welcome view.** `laravel/laravel` `v13.11.0` `routes/web.php` defines `GET /` returning `view('welcome')`; `laravel-auth:install` deletes `resources/views/welcome.blade.php`; the application `GET /` replaces the package `GET /` (`Welcome`).
9. **No Inertia middleware registered by the install.** `HandleInertiaRequests` and `AddLinkHeadersForPreloadedAssets` are not added to the `web` group. `Welcome.vue`, `Layouts/AuthenticatedLayout.vue` and `Profile/Partials/UpdateProfileInformationForm.vue` read the shared prop `auth.user` of `HandleInertiaRequests::share()`. `--ssr`: the Ziggy shared prop is added only when `app/Http/Middleware/HandleInertiaRequests.php` exists.
10. **Passport setup without `install:api`.** No personal access client is created (`passport:client --personal`); `laravel-auth:install` runs no migrations (Step 7). The package API routes use the prefix `api` and do not follow `withRouting(apiPrefix: …)`.
11. **`--proxy` without trusted proxies.** `laravel-auth:install` does not configure trusted proxies. `--proxy` writes the `server` block with `hmr` in `vite.config.js` (`configureContainer()`), skips `npm install` and `npm run build`, and sets the HTTPS `path` from `VCONF_HTTPS_PATH`.

## V1 integration plan

Source: [`estuardoquan/projects`](https://github.com/estuardoquan/projects) at `11dc34d`. V1 paths are relative to `ecomm/api.bak/` unless prefixed.

### V1 inventory

| Area | V1 | New project |
|---|---|---|
| Scopes | `app/Providers/AppServiceProvider.php` `Passport::tokensCan()`: `user:read`, `orders:create`, `orders:read:status` | absent; set aside (Decisions) |
| Authorization page | `resources/ts/views/auth/AuthorizeView.vue` (shadcn-vue `Card`, `Button`) | JS stack: absent; set aside (Phase 1b) |
| API check | `POST /api/check`; `GET /api/v1/shop/check` | absent; `POST /api/check` set aside (Decisions) |
| Pages | `resources/ts/views/`: `landing/HomeView`, `orders/Orders`, `settings/Addresses`, `settings/Appearance` | absent (Phase 6b) |
| Frontend stack | shadcn-vue (`components.json`: style `new-york`, base colour `neutral`, icons `lucide`); sources in `resources/ts/`; Inertia resolves `./views/**/*.vue`; `lucide-vue-next` | TypeScript stack: Breeze pages not converted (Phase 6a). JS stack: no shadcn-vue; set aside (Decisions) |

### Phase 1: Passport consent flow

Target: [`estuardoquan/laravel-auth`](https://github.com/estuardoquan/laravel-auth), Passport setup of `laravel-auth:install` (`configurePassport()`).

#### b. Authorization page

Status: set aside for the JavaScript Vue stack (Decisions): `stubs/vue` has no `resources/js/Pages`; `configurePassport()` registers `Auth/Authorize` for both Vue stacks.

### Phase 2: API and OAuth endpoints

Target: [`estuardoquan/laravel-auth`](https://github.com/estuardoquan/laravel-auth), Passport setup of `laravel-auth:install` (`configurePassport()`). Depends on: Phase 1.

#### a. Scopes

Status: set aside; to be provided by another package.

`Passport::tokensCan()` with the V1 scopes. Source: V1 `AppServiceProvider::boot()`.

#### c. API check

Status: set aside.

`POST /api/check`. Source: V1 `routes/api.php`.

#### e. PKCE client

Status: pending (deferred).

```bash
docker compose run --rm phpfpm php artisan passport:client --public --name=<name> --redirect_uri=<app origin>/auth/callback
```

*Requires the Passport migrations to have run (Step 7). Options from `laravel/passport` `v13.12.0` `src/Console/ClientCommand.php`; without a grant option it creates an authorization code client, and `--public` creates it without a secret.*

### Phase 6: Pages

Target: [`estuardoquan/laravel-auth`](https://github.com/estuardoquan/laravel-auth) TypeScript stack and the application.

#### a. shadcn-vue stack

Status: pending for the Breeze pages in `stubs/vue-ts/resources/js/Pages`: `Auth/ConfirmPassword`, `Auth/ForgotPassword`, `Auth/Register`, `Auth/ResetPassword`, `Auth/VerifyEmail`, `Dashboard`, `Profile/Edit` (partials `DeleteUserForm`, `UpdatePasswordForm`, `UpdateProfileInformationForm`), `Welcome`. Source: V1 `components.json`, `resources/ts/components/ui/`.

#### b. Remaining pages

Status: pending. `landing/HomeView`, `orders/Orders`, `settings/Addresses`, `settings/Appearance`. Source: V1 `resources/ts/views/`.

`settings/Addresses`: settings controller stub and page, using [`estuardoquan/laravel-geolocation`](https://github.com/estuardoquan/laravel-geolocation) `AddressStoreRequest`, `StoreAddress`, `AttachAddress` and `stubs/addresses/resources/js/` (Decisions).

### Next steps

#### a. Deferred

Phase 2e, Phase 6. V1 settings controllers and requests removed from [`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce) at `631b29e` (`Settings/AddressController`, `Settings/PasswordController`, `Settings/ProfileController`, `Settings/AddressStoreRequest`, `Settings/ProfileUpdateRequest`).
