# Laravel Auth

Minimal Laravel authentication scaffolding for **Blade** and **Inertia Vue** (JavaScript and
TypeScript). Forked from [laravel/breeze](https://github.com/laravel/breeze).

This is Breeze with the React, Livewire and API stacks removed. Two stacks remain, both
complete: controllers, form requests, routes, middleware, views/components and tests.

## Installation

Add Github repository to composer.json

```json
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/estuardoquan/laravel-auth"
        }
    ],
```

```bash
composer require estuardoquan/laravel-auth:dev-main --dev
php artisan laravel-auth:install
```

## Stacks

```bash
php artisan laravel-auth:install blade
php artisan laravel-auth:install vue
php artisan laravel-auth:install vue --typescript --container --https --dark
```

| Stack       | Argument | Published                                                                                                                                                       |
| ----------- | -------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Blade       | `blade`  | Auth controllers, form requests, routes, `app/View/Components`, the full `resources/views` set, Tailwind/Vite config, tests                                     |
| Inertia Vue | `vue`    | Auth controllers, form requests, routes, `HandleInertiaRequests` middleware, `resources/js/{Components,Layouts,Pages}`, entrypoint, Tailwind/Vite config, tests |

### Options

| Option         | Applies to | Effect                                                                    |
| -------------- | ---------- | ------------------------------------------------------------------------- |
| `--dark`       | both       | Keeps Tailwind `dark:` classes in the published views and components      |
| `--typescript` | `vue`      | Publishes the `.ts` entrypoint, `resources/js/types`, and `tsconfig.json` |
| `--ssr`        | `vue`      | Publishes the SSR entrypoint and wires Ziggy and Vite for SSR             |
| `--eslint`     | `vue`      | Publishes `.eslintrc.cjs` and `.prettierrc`, and adds a `lint` script     |
| `--https`      | both       | Adds `vite-plugin-https` and rewrites `vite.config.js` around it          |
| `--container`  | both       | Adds a `server` block to `vite.config.js` for a containerized dev server  |
| `--proxy`      | both       | Everything `--container` does, plus HMR, CORS and `trustProxies` wiring   |
| `--pest`       | both       | Publishes Pest tests instead of PHPUnit tests                             |
| `--composer`   | both       | Absolute path to the Composer binary                                      |

Without `--typescript`, the Vue stack publishes `resources/js/app.js` and the JavaScript
components from `stubs/inertia-vue`. With it, `resources/js/app.ts`, the TypeScript
components from `stubs/inertia-vue-ts`, and `resources/js/types`.

`--https` adds `vite-plugin-https` to `devDependencies` as
`github:estuardoquan/vite-plugin-https` — it is not on npm — imports it in
`vite.config.js`, appends `https({ ... })` to the plugin list, and wraps the config in
`defineConfig(async () => ({ ... }))`, since the plugin reads the cert/key pair
asynchronously. On its own it leaves `path` commented out, so the plugin runs with its
defaults: `site.crt` and `site.key` under `/var/local/ssl`.

`--container` inserts a `server` block above the plugin list, so the dev server binds
outside the container's loopback interface:

```js
    server: {
        host: true,
        port: 5173,
    },
```

`--proxy` is a superset of `--container`: it emits the same `server` block, and adds the
HMR and CORS entries inside it. The relationship is one-way — `--proxy` implies
`--container`, `--container` does not imply `--proxy`. Passing both is redundant and
produces exactly the same output as `--proxy` alone:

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

The `cors` block ships commented out on purpose. `laravel-vite-plugin` derives
`server.cors.origin` from `APP_URL`, and a value written here would take precedence over
it — an empty `origin` array would block every origin rather than fall back to `APP_URL`.
It is there as a starting point for the case where `APP_URL` is not enough.

`--proxy` also patches `bootstrap/app.php`, adding a `$proxy_headers` bitmask and a
`trustProxies` call inside `withMiddleware()`, so the app reads the `X-Forwarded-*`
headers set by whatever proxy fronts it:

```php
    ->withMiddleware(function (Middleware $middleware): void {
        $proxy_headers = Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO
            | Request::HEADER_X_FORWARDED_AWS_ELB;

        $middleware->trustProxies(at: '*', headers: $proxy_headers);
    })
```

`use Illuminate\Http\Request;` is added if it is not already imported. The
`trustProxies` call is anchored on the `//` placeholder Laravel ships in the
`withMiddleware()` body — an app that has already removed it gets `$proxy_headers`
but no `trustProxies` call.

Combined with `--https`, either flag uncomments the plugin's `path` and points it at
`process.env.VCONF_HTTPS_PATH`, since the certificates live outside the container image.
The flags are independent of each other's order.

## Pages published by the Vue stack

```
Pages/Auth/{Login,Register,ForgotPassword,ResetPassword,VerifyEmail,ConfirmPassword}.vue
Pages/Profile/Edit.vue
Pages/Profile/Partials/{UpdateProfileInformationForm,UpdatePasswordForm,DeleteUserForm}.vue
Pages/{Dashboard,Welcome}.vue
```

These names match the `Inertia::render()` calls in the published controllers, so the routes
resolve immediately after `npm run build`.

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
  inertia-vue-ts/   TypeScript components, entrypoint and type declarations
```

Namespace: `EQ\Laravel\Auth\`.

## Requirements

PHP 8.2+, Laravel 12 or 13. The Vue stack installs Inertia 3 (`inertiajs/inertia-laravel`
`^3.0` and `@inertiajs/vue3` `^3.0`).

## Licence

MIT. Copyright Taylor Otwell (original Breeze) and Estuardo Quan (this fork).
