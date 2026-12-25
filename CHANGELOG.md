# Changelog

All notable changes to `shopper/pricelist` will be documented in this file.

## v1.1.2 - 2026-12-25

> Built for Shopper 3.0 (RC), PHP 8.3+, Laravel 12.x / 13.x.
>
### Changed

- The `illuminate/*` packages are now required at `^12.77|^13.46` (was `^12.71|^13.40`). The previous constraint allowed Laravel releases covered by advisories published between 2026-10-20 and 2026-12-09, the last of them GHSA-4829-mfp9-g3rr. Laravel 12.77.0 and 13.46.0 are the first releases without a known advisory, and the next Shopper release requires the same versions.

Nothing changes in the add-on's own code.

### Upgrading

```bash
composer update "shopper/*" -W
```
`-W` lets Composer move `laravel/framework` to 12.77 or 13.46: without it, Composer keeps the locked Laravel and stays on pricelist 1.1.1 without an error.

The previous release notes left `-W` out because every OpenSpout 4.x release was covered by GHSA-84qc-g7hh-cwgg. OpenSpout 4.33.1 fixes it inside Filament's constraint, so `-W` now moves OpenSpout to a patched version. It also brings `kirschbaum-development/eloquent-power-joins` 4.4.1, required by Filament, which fixes an SQL injection (PKSA-tkkk-wfhx-zrgy), and `spomky-labs/pki-framework` 1.6.5 or later, used by Laravel Passkeys (PKSA-5fcg-ymjr-sx1z).

If the add-on stays on its previous version, `composer why-not shopper/pricelist 1.1.2` names the locked package that holds it back: add that package to the update command.

## v1.1.1 - 2026-12-24

> Built for Shopper 3.0 (RC), PHP 8.3+, Laravel 12.x / 13.x.
>
### Changed

- `shopper/framework` is now required at `^3.0.0-rc.15` (was `^3.0.0-rc.14`), the release the add-on is tested against.
- `livewire/livewire` is now required at `^4.4.9` (was `^4.4.8`). The previous constraint allowed Livewire 4.4.8, covered by GHSA-vw9g-2c4c-g767 (a changed Host header can bypass Livewire persistent middleware). Shopper 3.0.0-rc.15 already installs 4.4.9 or later through Filament 5.12.
- `laravel/pint` is now required at `^1.32.2` (was `^1.29`). The previous constraint allowed Pint versions covered by GHSA-x3fj-vxgr-g763 (arbitrary file write outside the project). Pint is a development dependency of the add-on: it is not installed in your application.

Nothing changes in the add-on's own code.

### Upgrading

```bash
composer update "shopper/*"
```
This release requires Shopper 3.0.0-rc.15, so every `shopper/*` package moves together. Leave out `-W`: Filament still requires OpenSpout 4.x, every version of which is covered by GHSA-84qc-g7hh-cwgg, and Composer 2.9 or later refuses them once `-W` lets it update `openspout/openspout`. Without `-W` the locked OpenSpout stays. The advisory covers the OpenSpout readers; Filament only uses its XLSX writer.

If the add-on stays on its previous version, `composer why-not shopper/pricelist 1.1.1` names the locked package that holds it back: add that package to the update command.

## v1.1.0 - 2026-12-15

> Built for Shopper 3.0 (RC), PHP 8.3+, Laravel 12.x / 13.x.
>
### Fixed

- `shopper:upgrade:convert-currency-minor-units` now converts price lists: list and compare-at prices, the product price index and the price history are multiplied by 100 for HTG and by 10 for BHD, JOD, KWD, LYD, OMR and TND. Adjusted lists keep every price they computed: their rounding endings are converted, and the new `rounding_steps` column keeps the unit each list rounded to until its adjustment or the rounding of that currency changes.
- The price grid enters and shows amounts in the minor unit of each currency, so a KWD price of 12.345 is accepted and a stored 12345 no longer shows as 123.45.
- Rounding endings keep their leading zeros: `"00"` rounds to whole units, where it was saved as `0`.
- Saving a price list keeps the rounding endings of the currencies its form does not show.

### Changed

- `shopper/framework` is now required at `^3.0.0-rc.14` (was `^3.0.0-rc.9`), and the add-on conflicts with `shopper/upgrade` older than rc.14.

### Upgrading

```bash
composer update shopper/pricelist shopper/framework shopper/upgrade -W
php artisan migrate
```
The migration adds a nullable `rounding_steps` column to `price_lists`. Stores that sell in HTG or a three-decimal currency install this release before they run the conversion, as the Shopper upgrade guide describes.

## v1.0.2 - 2026-12-01

> Built for Shopper 3.0 (RC), PHP 8.3+, Laravel 12.x / 13.x.
>
### Changed

- `filament/filament` is now required at `^5.12.1` (was `^5.8`). The previous constraint allowed Filament versions covered by 20 security advisories, among them a mounted action authorization bypass, stored XSS and private attachment exposure in the RichEditor, a multi-factor authentication bypass in multi-panel apps, and bundled Livewire requests mixing panel tenancy context.
- `livewire/livewire` is now required at `^4.4.8` (was `^4.1`). The previous constraint allowed Livewire versions covered by two security advisories: an authorization bypass in `#[Authorize]` and a DOM-based XSS (CVE-2026-81887).
- `illuminate/*` packages are now required at `^12.71|^13.40` (was `^12.68|^13.27`). This leaves out the Laravel versions affected by CVE-2026-128083 (task output injection in the concurrency process driver) and CVE-2026-102279 (XSS in the debug page).
- `shopper/framework` is now required at `^3.0.0-rc.9` (was `^3.0.0-rc.3`), the release the add-on is tested against.

Nothing changes in the add-on's own code.

### Upgrading

```bash
composer update shopper/pricelist shopper/framework filament/filament livewire/livewire laravel/framework -W

```
Filament 5.12 requires Livewire 4.4.9 or later. Livewire asks to refresh pages already open in the browser after deploying that update: their next Livewire request fails until the page is reloaded.

## v1.0.1 - 2026-10-20

### Chores

* chore(deps): require `shopper/framework` only, which already pulls `shopper/core`, `shopper/sidebar`, `shopper/cart`, `shopper/payment` and `shopper/shipping` at the same version, so installed versions do not change by @mckenziearts in [#1](https://github.com/shopperlabs/pricelist/pull/1)

**Full Changelog**: https://github.com/shopperlabs/pricelist/compare/v1.0.0...v1.0.1

## v1.0.0 - 2026-10-05

> \[!IMPORTANT\]
> First release of Price Lists, a free add-on for Shopper 3. Sale and negotiated prices targeted by customer, customer group, channel or zone, with time windows, quantity tiers, percentage adjustments and quantity rules.
>
### Installation

Shopper 3 is still a release candidate, so your application needs:

```json
"minimum-stability": "RC",
"prefer-stable": true



```
```bash
composer require shopper/pricelist
php artisan shopper:pricelist:install



```
The install command runs the migrations, indexes and records the current public prices, then registers the add-on in `AppServiceProvider`. To register it by hand:

```php
use Shopper\Facades\Shopper;
use Shopper\PriceList\PriceListAddon;

Shopper::addons([
    new PriceListAddon,
]);



```
The add-on schedules `shopper:pricelist:record-prices` every minute and syncs prices through queued jobs: keep the scheduler and a queue worker running.

### New Features

- feat(pricing): `sale` and `override` price lists with a status, a priority and an optional window from `starts_at` to `ends_at`
- feat(pricing): fixed prices per product or variant and per currency, with quantity tiers read on the cart line or on the whole product
- feat(pricing): percentage adjustments of the catalog price, with rounding per currency
- feat(pricing): compare-at modes `keep`, `base`, `lowest_30_days` and `none`, backed by a price history for the lowest price of the last 30 days (EU Omnibus directive)
- feat(pricing): quantity rules (minimum, maximum, increment) per product or variant
- feat(rules): target a list at customers, customer groups (with `shopper/customer-groups`), channels or zones, and register your own rules through `ApplicabilityRule`
- feat(core): the add-on decorates Shopper's `PriceResolver`, `QuantityRuleResolver` and `ProductPriceIndex`, so cart lines, the Store API (`calculated_price`, `quantity_rule`) and product listings use list prices
- feat(admin): price list index, form, price editor and price simulator under Catalog, Products, reusing the product permissions
- feat(events): `PriceListSaved`, `PriceListPricesSaved` and `PriceListDeleted` for an audit log, with the acting user and the changed values
- feat(console): `shopper:pricelist:rebuild-index` to rebuild the price index after imports that fire no model events
- Translations in English, French and Spanish

### Requirements

- PHP `8.3+`
- Laravel `12.x` or `13.x`
- Shopper `^3.0.0-rc.3`, which also matches `3.0.0` stable
- A running scheduler and queue worker
- A cache store shared by every server (Redis, Memcached, database) when the application runs on more than one server

### Contributors

@mckenziearts

**Full Changelog**: https://github.com/shopperlabs/pricelist/commits/v1.0.0
