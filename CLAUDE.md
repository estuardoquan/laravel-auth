# Repository context

`estuardoquan/laravel-auth` — a fork of [laravel/breeze](https://github.com/laravel/breeze)
at `727b746`, reduced to two stacks.

## Identifiers

|           |                                                |
| --------- | ---------------------------------------------- |
| Package   | `estuardoquan/laravel-auth`                    |
| Namespace | `EQ\Laravel\Auth\`, `EQ\Laravel\Auth\Console\` |
| Provider  | `EQ\Laravel\Auth\AuthServiceProvider`          |
| Command   | `laravel-auth:install`                         |

`laravel-auth:` rather than `auth:` because Laravel core owns the `auth:` namespace via
`auth:clear-resets`.

`AuthServiceProvider` collides by short name with Laravel's own
`App\Providers\AuthServiceProvider`. Different namespace, so nothing breaks, but any file
importing both needs an alias.

## What was removed from upstream Breeze

Stacks: React, Livewire (both APIs), and API-only. That means `stubs/{api,livewire,
livewire-common,livewire-functional,inertia-react,inertia-react-ts}`,
`src/Console/InstallsApiStack.php`, `src/Console/InstallsLivewireStack.php`, and the
React methods inside `InstallsInertiaStacks`.

Also dropped: `art/`, `.github/`, `CHANGELOG.md`, `UPGRADE.md` — Breeze release history
and CI pinned to `laravel/.github` reusable workflows.

## Layout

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

`stubs/inertia-vue-ts` is byte-identical to upstream Breeze. `stubs/inertia-vue` is too
except for `vite.config.js`, which carries the Tailwind v4 plugin (upstream is still on
v3) and an array-form `input:` for the Laravel plugin (upstream passes a bare string).
Any other change to either is a deliberate divergence, not a sync gap.

## Invariants to preserve

Breaking any of these breaks `laravel-auth:install` silently — the installer succeeds and
the app fails later.

- Every `Inertia::render('X')` call in `stubs/inertia-common` must have a matching
  `stubs/inertia-vue*/resources/js/Pages/X.vue`. Currently 9 names, all covered.
  Path case matters on Linux: `Auth/Login`, not `auth/login`.
- Every `__DIR__ . '/../../stubs/...'` path in `src/` must resolve. Currently 40.
- `resources/js/{Components,Layouts,Pages}` and, under `--typescript`, `types` are
  published by `installInertiaVueStack()`. `app.js` resolves pages via
  `import.meta.glob('./Pages/**/*.vue')`, and `app.blade.php` references
  `resources/js/Pages/{$page['component']}.vue` in its `@vite` directive — so removing
  those directories leaves an app that cannot build.
- `configureZiggyForSsr()` patches `resources/js/types/index.d.ts` under `--typescript`.
  That file must keep shipping or `--ssr --typescript` fatals on a missing path.
- `removeDarkClasses()` runs a `Finder` over `resource_path('js')` for `*.vue`. It is only
  safe because the stub components are copied there first. If they ever stop being copied,
  this strips `dark:` classes out of the consumer's own components.

## Style

`InstallCommand.php` and `InstallsInertiaStacks.php` have been through a formatter that
differs from upstream Breeze: spaces around `.` concatenation and `fn(` with no space.
Match the file being edited, not upstream.

## Verification

There is no test suite for the package itself; upstream Breeze has none either. What the
`--pest` / PHPUnit stubs test is the _installed application_, not this code.

Before claiming a change is safe, check the invariants above and run `php -l` on anything
touched in `src/`.

## Consuming app

Not on Packagist. The app requires it through a VCS repository:

```json
"repositories": [
    {
        "type": "vcs",
        "url": "https://github.com/estuardoquan/laravel-auth"
    }
]
```

```bash
composer require estuardoquan/laravel-auth:dev-main --dev
```

`dev-main` because the repo has no tags. Composer caches VCS metadata by commit, so after
a package rename or force-push, `composer clearcache` is required or it resolves to the
old name.
