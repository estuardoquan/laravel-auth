# Laravel Auth

Laravel authentication scaffolding for **Blade** and **Inertia Vue** (JavaScript and TypeScript), with optional [Laravel Passport](https://github.com/laravel/passport) setup and UUID primary keys. Forked from [laravel/breeze](https://github.com/laravel/breeze).

This is Breeze with the React, Livewire and API stacks removed. Two stacks remain, both complete: controllers, form requests, routes, middleware, views/components and tests.

The TypeScript Vue stack is being moved to [shadcn-vue](https://github.com/unovue/shadcn-vue). At present `Auth/Login` and `Auth/Authorize` use shadcn-vue components; the other pages use the Breeze components.

## Requirements

- PHP 8.2+, Laravel 12 or 13.
- Vue stack: Inertia 3 (`inertiajs/inertia-laravel` `^3.0`, `@inertiajs/vue3` `^3.0`).
- `--passport`: `laravel/passport` `^13.0`, installed through `php artisan install:api --passport` when missing.
- `--typescript`: `typescript` below 7 (see [Known limitations](#known-limitations)).

## Installation

Add the repository:

```bash
composer config repositories.laravel-auth vcs https://github.com/estuardoquan/laravel-auth
```

Require the package:

```bash
composer require estuardoquan/laravel-auth:dev-main --dev
```

Run the installer:

```bash
php artisan laravel-auth:install
```

*Without arguments the installer prompts for the stack and its options.*

## Stacks

```bash
php artisan laravel-auth:install blade
```

```bash
php artisan laravel-auth:install vue
```

```bash
php artisan laravel-auth:install vue --typescript --proxy --https --passport --uuid
```

| Stack       | Argument | Published                                                                                                                                                       |
| ----------- | -------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Blade       | `blade`  | Auth controllers, form requests, routes, `app/View/Components`, the full `resources/views` set, Tailwind/Vite config, tests                                     |
| Inertia Vue | `vue`    | Auth controllers, form requests, routes, `HandleInertiaRequests` middleware, `resources/js/{Components,Layouts,Pages}`, entrypoint, Tailwind/Vite config, tests |

### Options

| Option         | Applies to | Effect                                                                                       |
| -------------- | ---------- | -------------------------------------------------------------------------------------------- |
| `--no-dark`    | both       | Strips Tailwind `dark:` classes from the published views and components                     |
| `--typescript` | `vue`      | TypeScript entrypoint, components and types; shadcn-vue components, theme and `components.json` |
| `--ssr`        | `vue`      | Publishes the SSR entrypoint and wires Ziggy and Vite for SSR                                |
| `--eslint`     | `vue`      | Publishes `.eslintrc.cjs` and `.prettierrc`, and adds a `lint` script                        |
| `--https`      | both       | Adds `vite-plugin-https` and rewrites `vite.config.js` around it                             |
| `--container`  | both       | Adds a `server` block to `vite.config.js` for a containerized dev server; skips Node steps   |
| `--proxy`      | both       | Everything `--container` does, plus HMR, CORS and `trustProxies` wiring                      |
| `--passport`   | `vue`      | Installs Laravel Passport if missing and configures the app for it                           |
| `--uuid`       | both       | UUID primary key for `User`; with `--passport`, UUID user and owner columns in Passport tables |
| `--pest`       | both       | Publishes Pest tests instead of PHPUnit tests                                                |
| `--composer`   | both       | Absolute path to the Composer binary                                                         |

### `--typescript`

Without `--typescript`, the Vue stack publishes `resources/js/app.js` and the JavaScript components from `stubs/inertia-vue`. With it:

- `resources/js/app.ts`, `resources/js/types`, `tsconfig.json`, and the components, layouts and pages from `stubs/inertia-vue-ts`.
- shadcn-vue `new-york-v4` components in `resources/js/Components/ui` (`button`, `card`, `field`, `input`, `label`, `separator`), taken from the [shadcn-vue](https://github.com/unovue/shadcn-vue) registry at `v2.9.0`.
- `resources/js/lib/utils.ts` (`export { cn } from "cn"`).
- `components.json`: style `new-york`, base colour `neutral`, icon library `lucide`, aliases `@/Components`, `@/Components/ui`, `@/lib`, `@/lib/utils`, `@/composables`. shadcn-vue files share Breeze's `Components/` directory.
- `resources/css/app.css` with `@import "tw-animate-css"`, `@custom-variant dark` and the shadcn-vue neutral theme.
- `devDependencies`: `typescript`, `vue-tsc`, `@lucide/vue`, `@vueuse/core`, `class-variance-authority`, `cn`, `reka-ui`, `tw-animate-css`; `build` becomes `vue-tsc && vite build`.

### `--https`

`--https` adds `vite-plugin-https` to `devDependencies` as `github:estuardoquan/vite-plugin-https` ([`estuardoquan/vite-plugin-https`](https://github.com/estuardoquan/vite-plugin-https); not on npm), imports it in `vite.config.js`, appends `https({ ... })` to the plugin list, and wraps the config in `defineConfig(async () => ({ ... }))`, since the plugin reads the cert/key pair asynchronously. On its own it leaves `path` commented out, so the plugin runs with its defaults: `site.crt` and `site.key` under `/var/local/ssl`.

The plugin reads the certificate files in its `config()` hook, which also runs for `vite build`.

### `--container` and `--proxy`

`--container` inserts a `server` block above the plugin list, so the dev server binds outside the container's loopback interface:

```js
    server: {
        host: true,
        port: 5173,
    },
```

`--proxy` is a superset of `--container`: it emits the same `server` block, and adds the HMR and CORS entries inside it. `--proxy` implies `--container`; `--container` does not imply `--proxy`. Passing both produces the same output as `--proxy` alone:

```js
    server: {
        host: true,
        port: 5173,
        hmr: {
            host: process.env.VCONF_HMR_HOST,
            clientPort: process.env.VCONF_HMR_CLIENTPORT,
        },
        // No need to set up CORS if APP_URL is set in .env
        // cors: {
        //     origin: [],
        // },
    },
```

The `cors` block ships commented out. `laravel-vite-plugin` derives `server.cors.origin` from `APP_URL`, and a value written here takes precedence over it; an empty `origin` array blocks every origin instead of falling back to `APP_URL`.

`--proxy` also patches `bootstrap/app.php`, adding a `$proxy_headers` bitmask and a `trustProxies` call inside `withMiddleware()`, so the app reads the `X-Forwarded-*` headers set by the proxy in front of it:

```php
    ->withMiddleware(function (Middleware $middleware): void {
        $proxy_headers = Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO
            | Request::HEADER_X_FORWARDED_PREFIX;

        $middleware->trustProxies(at: '*', headers: $proxy_headers);

        //
    })
```

`use Illuminate\Http\Request;` is added if it is not already imported. The `trustProxies` call is anchored on the `//` placeholder Laravel ships in the `withMiddleware()` body; an app that has already removed it gets `$proxy_headers` but no `trustProxies` call.

Combined with `--https`, either flag uncomments the plugin's `path` and points it at `process.env.VCONF_HTTPS_PATH`. The flags are independent of each other's order.

With `--container` or `--proxy`, the installer does not run `npm install && npm run build`; run them where Node is available.

### `--uuid`

- `app/Models/User.php`: `use Illuminate\Database\Eloquent\Concerns\HasUuids;` and the `HasUuids` trait.
- `database/migrations/0001_01_01_000000_create_users_table.php`: `$table->id()` → `$table->uuid('id')->primary()`; `sessions.user_id` `foreignId` → `foreignUuid`.

With `--passport`, the published Passport migrations change as well: `user_id` `foreignId` → `foreignUuid` in `oauth_auth_codes`, `oauth_access_tokens` and `oauth_device_codes`, and `owner` `nullableMorphs` → `nullableUuidMorphs` in `oauth_clients`. Passport 13 has no `--uuids` option of its own; client IDs are UUIDs by default.

### `--passport`

When `laravel/passport` is not in `composer.json`, or no `*_create_oauth_clients_table.php` migration is published, the installer runs `php artisan install:api --passport` (passing `--composer`) before publishing anything. `install:api` requires `laravel/passport:^13.0`, writes `routes/api.php` with `auth:api`, adds `api:` to `withRouting`, and runs `passport:install`. If Passport is still not detected afterwards, the installer stops with exit code 1.

After publishing, `--passport` edits:

- `app/Models/User.php`: `implements OAuthenticatable`, `use HasApiTokens`.
- `config/auth.php`: an `api` guard with driver `passport` and provider `users`.
- `app/Providers/AppServiceProvider.php`: the Passport authorization view, rendered with Inertia:

```php
        Passport::authorizationView(
            fn ($parameters) => Inertia::render('Auth/Authorize', [
                'client' => $parameters['client']->only(['id', 'name']),
                'scopes' => $parameters['scopes'],
                'authToken' => $parameters['authToken'],
            ])
        );
```

- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`: `store()` returns `Inertia::location(redirect()->intended(route('dashboard', absolute: false)))`, so a login whose intended URL is `/oauth/authorize` can follow Passport's redirect to an external `redirect_uri`. Every login from the Inertia form ends in a full-page visit.

Each of these edits is skipped when the file already contains it.

## Pages published by the Vue stack

```
Pages/Auth/{Login,Register,ForgotPassword,ResetPassword,VerifyEmail,ConfirmPassword}.vue
Pages/Profile/Edit.vue
Pages/Profile/Partials/{UpdateProfileInformationForm,UpdatePasswordForm,DeleteUserForm}.vue
Pages/{Dashboard,Welcome}.vue
```

With `--typescript`, also `Pages/Auth/Authorize.vue`, and `Pages/Auth/Login.vue` is the shadcn-vue login page (with `Components/LoginForm.vue` and `Components/TextLink.vue`).

These names match the `Inertia::render()` calls in the published controllers, so the routes resolve after `npm run build`.

## Known limitations

- **TypeScript stack:** only `Auth/Login` and `Auth/Authorize` use shadcn-vue.
- **Login page (`--typescript`):** validation errors are not displayed; "Forgot your password?" links to `#`; the page hard-codes the name "Grupo Recsa" and an image from `recsacorp.com`.
- **`--passport`:**
  - Approving or denying on `Auth/Authorize` makes Passport redirect to the client's external `redirect_uri`; an Inertia request does not follow a cross-origin redirect.
  - The JavaScript stack has no `Pages/Auth/Authorize.vue`.
  - The Blade stack ignores `--passport`.
  - `Auth/Authorize` does not display the client name or the scopes.
- **`--passport --uuid`:** `install:api --passport` runs `migrate` without prompting when the database is reachable, before `--uuid` edits the migrations. Run `php artisan migrate:fresh` after installing.
- **TypeScript 7:** `vue-tsc` 3 supports `typescript` below 7, and `@vue/compiler-sfc` needs the TypeScript 6 API to resolve imported prop types in the shadcn-vue components. With `typescript` 7.0, `npm run build` fails.
- **npm 12:** `vite-plugin-https` is a git dependency; npm 12 refuses git dependencies by default. Install with `npm install --allow-git=root`.

## Package layout

```
src/
  AuthServiceProvider.php
  Console/InstallCommand.php
  Console/InstallsBladeStack.php
  Console/InstallsInertiaStacks.php
stubs/
  default/          Blade stack, and the shared form requests and tests
  inertia-common/   Controllers, middleware, routes and providers shared by both Vue variants
  inertia-vue/      JavaScript components and entrypoint
  inertia-vue-ts/   TypeScript components (Breeze and shadcn-vue), entrypoint, type declarations, components.json and app.css
```

Namespace: `EQ\Laravel\Auth\`.

## Licence

MIT. Copyright Taylor Otwell (original Breeze) and Estuardo Quan (this fork).
