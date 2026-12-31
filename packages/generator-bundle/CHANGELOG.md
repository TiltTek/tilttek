# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/generator-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.3.1-alpha.

### Added

- The catalog is read, checked and compiled when the cache is warmed up, by `cache:clear` or `cache:warmup`: the first
  draw after a deployment no longer pays for it.

### Changed

- **Performance:** a draw reads and compiles only the generator it names and what that one calls, directly or not. Each
  request read, checked and compiled the whole catalog: with 577 files, more than a second of processor time by page.
  The catalog is now checked whole once, when its cache is written.
- A catalog that is not valid stops the warm-up of the cache, with every problem listed, instead of failing at the first
  draw.
- The cache of the catalog is `tilttek_generator/catalog.data`, data and no longer PHP. It is written again when the
  container is built again: a change of the limits or of the languages checks the catalog again.
- Requires `tilttek/generator` 0.3.1-alpha.

### Fixed

- `limits.milliseconds` and `limits.draw_milliseconds` count processor time, no longer the time on the clock: a page
  answered 500 when a busy server made an ordinary draw wait. On FrankenPHP or another thread-safe PHP, the clock is
  read as before.

## 0.3.0-alpha - 2026-12-26

### Security

- Requires `tilttek/dice` 0.4.0-alpha, its latest security release; earlier versions are no longer accepted.
- Requires `tilttek/generator` 0.3.0-alpha, its latest security release; earlier versions are no longer accepted.
- The files of the catalog are read within `tilttek_generator.limits`: their number, their bytes and the values they
  hold.

### Added

- The limits `draw_megabytes`, `files`, `file_bytes`, `load_bytes`, `values`, `templates`, `template_bytes`,
  `catalog_bytes` and `letters` of `tilttek/generator` in `tilttek_generator.limits`.
- `Application\Exception\StateNotKept`, thrown by a `StateStore` that could not keep or forget a state.

### Changed

- A catalog or a draw past the new limits, accepted before, is refused; raise them in `tilttek_generator.limits`.
- **Breaking:** an application that wrote only some keys of `limits`, or wrote them in another order than the
  documentation, now runs with the limits it names; see [Upgrading](doc/upgrading.md#from-02-to-03).

### Fixed

- `CacheStateStore` throws `StateNotKept` when the cache pool does not save or delete a state, instead of passing over
  it: the next draw went on from the state before. `tilttek:generator:draw` says so and fails.
- Each key of `limits` reaches the limit it names, whatever the order in which the application writes them: they were
  passed by position, so that `limits: { letters: 500 }` alone set the limit of depth to 500.

## 0.2.7-alpha - 2026-12-22

### Security

- Refuses `twig/twig` before 3.32.1 when installed: the security release of Twig of 2026-12-21 fixes the advisories on
  the earlier versions, which are no longer accepted. The advisories fixed: `CVE-2026-156287` (high), `CVE-2026-156288`,
  `CVE-2026-156285` and `CVE-2026-156286`.
- Requires `tilttek/generator` 0.2.6-alpha, its latest security release; earlier versions are no longer accepted.

## 0.2.6-alpha - 2026-12-18

### Security

- Refuses `symfony/http-foundation` and `symfony/routing` before 8.2.2 when installed: the package runs them when the
  application has them, and the security releases of Symfony of 2026-12-16 fix the advisories on the earlier versions,
  which are no longer accepted. The advisories fixed: `symfony/http-foundation` `CVE-2026-149603` (high),
  `CVE-2026-149628` (high), `CVE-2026-151726` (high), `CVE-2026-149601`, `CVE-2026-149602`, `CVE-2026-149622`,
  `CVE-2026-151222` and `CVE-2026-150267`; `symfony/routing` `CVE-2026-149619`, `CVE-2026-149620` and `CVE-2026-149621`.

## 0.2.5-alpha - 2026-12-01

### Security

- Requires `tilttek/generator` 0.2.4-alpha, which requires `twig/twig` 3.31.1 or later, whose sandbox checks the policy
  in more places; earlier versions are no longer accepted.

## 0.2.4-alpha - 2026-11-25

### Security

- `twig/twig` 3.31.1 or later required, for the fixes of its sandbox in 3.31.1; the templates of the generators render
  in a `Twig\Sandbox\Sandbox` of `tilttek/generator`.

## 0.2.3-alpha - 2026-11-24

### Changed

- The documentation in French: the lines of its API page fit in 120 columns.
- `tilttek/dice` 0.3 required: 0.2 is no longer accepted.

### Security

- `twig/twig` 3.31 or later required, for the fixes of its sandbox in 3.29; the templates of the generators render
  in a `Twig\Sandbox\Sandbox` of `tilttek/generator`.

## 0.2.2-alpha - 2026-11-20

### Changed

- `tilttek/dice` 0.2 or 0.3 required: 0.1 is no longer accepted.

## 0.2.1-alpha - 2026-11-17

### Changed

- `tilttek/dice` 0.3 accepted as well as 0.1 and 0.2.

## 0.2.0-alpha - 2026-11-14

### Added

- The limits `steps`, `bytes` and `megabytes` of `tilttek/generator` in `tilttek_generator.limits`.
- The attributions of the results in the template `@TilttekGenerator/draw.html.twig`, in a paragraph of class
  `tilttek-generator-attribution`, and in the Stimulus controller's `attribution` target, refreshed with each draw;
  the API answers them under `attributions`.
- A test that every template of the generators is loaded from a compiled file of the cache directory, never by
  `eval()`.

### Changed

- `tilttek_generator.cache` is the directory of Twig's compiled templates, `%kernel.cache_dir%/tilttek_generator/twig`
  by default, `true` naming the default; `false` and an empty text are refused, so that templates are never loaded by
  `eval()`.
- `tilttek/generator: ^0.2@dev`, for its new limits and attributions.
- `tilttek/dice` 0.2 accepted as well as 0.1.

## 0.1.0-alpha - 2026-11-12

### Added

- `CachedCatalog`: the lists and generators of the files and directories, or of `config/generators` of the project, kept
  in a PHP file of the cache and written again in debug when a file changes, even in the second the cache was written,
  `FileChanges` asking the files each time; `GeneratorFactory`, which builds the public `Generator` with the configured
  limits, language and grammars, and the dice of `tilttek/dice-bundle` when it is installed.
- The configuration `tilttek_generator`: paths, default language, aspirated words of the French grammar, words with a
  stressed a of the Spanish grammar, limits, Twig's cache, the library's random tables (`tables`) and their language
  (`tables_locale`, English or French), the store of the states, its pool and its lock (`state`), and the draw API with
  its public generators, clients, tokens and rate limiters; the public draws limited by address by default, sixty a
  minute (`api.public_limit`), on the rate limiter builder of `symfony/rate-limiter`, and the container refused by
  `PublicRateLimiterPass` when that builder is missing.
- The Twig function `tilttek_draw`, the template `@TilttekGenerator/draw.html.twig`, and the Stimulus controller that
  draws again in place, writing results as text, with its status and `aria-busy`, mapped for AssetMapper.
- The commands `tilttek:generator:validate`, which lists every problem, `tilttek:generator:create`, which writes a text,
  structured, map or memory generator, or copies a random table of the library under a new name (`--from`), in English
  or in French (`--locale`), and `tilttek:generator:draw`, which draws from the state kept under `--key`, forgotten
  first by `--reset`, and writes the state it leaves.
- The tables with a memory: `MemoryTables`, public, which draws from the state kept by generator and key and keeps the
  new one, and reads, sets and forgets a state, refusing an empty key or one of more than 200 characters
  (`InvalidStateKey`); the `StateStore` port, public, on a PSR-6 cache pool without expiry under hashed keys
  (`CacheStateStore`, keys hashed by SHA-256), in memory reset with the kernel (`InMemoryStateStore`), or the
  application's own service; the `StateLock` port, off by default, on Symfony's lock factory that `state.lock` names
  (`SymfonyStateLock`, a lock by a SHA-256 hash of the generator and the key, waited for and kept 30 seconds at most),
  which holds a draw from the load of its state to the save of the new one, and a setting or a forgetting, so that two
  draws on the same state do not lose an update; `symfony/lock` suggested.
- The draw API: `ApiAccess`, `Client` and `Grant`, off by default, public generators counted by address and clients by
  token compared in constant time; `DrawRequest`, which reads the state a table with a memory sent back
  (`state[name]=value`) and answers the new one, and refuses with a 400 a name, a seed or a state that is not UTF-8;
  `DrawController` and its route, answering JSON with `no-store`, and problem details for 400, 401, 403, 404, 422 and
  429 with `Retry-After`, the cause of a failed draw told to a client and not to the public; the `DrawRateLimiter` port
  on Symfony's rate limiters.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
