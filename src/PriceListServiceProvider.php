<?php

declare(strict_types=1);

namespace Shopper\PriceList;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Shopper\Core\Traits\HasRegisterConfigAndMigrationFiles;
use Shopper\PriceList\Console\InstallCommand;
use Shopper\PriceList\Console\RebuildIndexCommand;
use Shopper\PriceList\Console\RecordPricesCommand;
use Shopper\PriceList\Models\PriceList;
use Shopper\PriceList\Pricing\ActivePriceLists;
use Shopper\PriceList\Pricing\ApplicableLists;
use Shopper\PriceList\Pricing\PriceListLookup;
use Shopper\PriceList\Rules\ApplicabilityRuleManager;
use Shopper\PriceList\Rules\ChannelRule;
use Shopper\PriceList\Rules\CustomerGroupRule;
use Shopper\PriceList\Rules\CustomerRule;
use Shopper\PriceList\Rules\ZoneRule;
use Shopper\Upgrade\Console\ConvertCurrencyMinorUnits;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class PriceListServiceProvider extends PackageServiceProvider
{
    use HasRegisterConfigAndMigrationFiles;

    protected string $root = __DIR__.'/..';

    public function configurePackage(Package $package): void
    {
        $package
            ->name('shopper-pricelist')
            ->hasTranslations()
            ->hasViews()
            ->hasCommands([
                InstallCommand::class,
                RebuildIndexCommand::class,
                RecordPricesCommand::class,
            ]);
    }

    public function packageRegistered(): void
    {
        $this->registerDatabase();

        $this->app->singleton(ApplicabilityRuleManager::class, function (): ApplicabilityRuleManager {
            $rules = new ApplicabilityRuleManager;
            $rules->register(new CustomerRule);
            $rules->register(new ChannelRule);
            $rules->register(new ZoneRule);

            return $rules;
        });

        $this->app->scoped(ActivePriceLists::class);
        $this->app->scoped(ApplicableLists::class);
        $this->app->scoped(PriceListLookup::class);
        $this->app->scoped(CustomerGroupRule::class);
    }

    public function packageBooted(): void
    {
        if (! class_exists(ConvertCurrencyMinorUnits::class)) {
            return;
        }

        $inCurrencies = fn (Builder $query, array $codes): Builder => $query
            ->whereIn('currency_id', DB::table(shopper_table('currencies'))->whereIn('code', $codes)->select('id'));

        ConvertCurrencyMinorUnits::add(shopper_table('price_list_prices'), ['amount', 'compare_amount'], $inCurrencies);
        ConvertCurrencyMinorUnits::add(shopper_table('price_list_product_prices'), ['amount'], $inCurrencies);
        ConvertCurrencyMinorUnits::add(shopper_table('price_list_price_history'), ['amount', 'reference_amount'], $inCurrencies);
        ConvertCurrencyMinorUnits::add(
            shopper_table('price_lists'),
            ['rounding_endings'],
            fn (Builder $query, array $codes): Builder => $query->where(function (Builder $query) use ($codes): void {
                foreach ($codes as $code) {
                    $query->orWhereJsonContainsKey('rounding_endings->'.$code);
                }
            }),
            fn (string $endings, int $factor, array $codes): string => collect(json_decode($endings, true))
                ->map(fn (mixed $ending, string $code): mixed => in_array($code, $codes, true) && PriceList::roundingDigits($ending) !== null
                    ? $ending.str_repeat('0', mb_strlen((string) $factor) - 1)
                    : $ending)
                ->toJson(),
        );

        ConvertCurrencyMinorUnits::add(
            shopper_table('price_lists'),
            ['rounding_steps'],
            fn (Builder $query, array $codes): Builder => $query
                ->whereNotNull('adjustment_type')
                ->whereExists(fn (Builder $query): Builder => $query
                    ->from(shopper_table('prices'))
                    ->whereIn('currency_id', DB::table(shopper_table('currencies'))->whereIn('code', $codes)->select('id'))),
            fn (?string $steps, int $factor, array $codes): string => collect(json_decode((string) $steps, true))
                ->merge(array_fill_keys($codes, $factor))
                ->toJson(),
        );
    }
}
