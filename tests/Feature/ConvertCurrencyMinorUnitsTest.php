<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Shopper\Core\Models\Product;
use Shopper\PriceList\Models\PriceHistory;
use Shopper\PriceList\Models\PriceList;

beforeEach(function (): void {
    config(['app.maintenance.driver' => 'cache', 'app.maintenance.store' => 'array']);
    $this->app->maintenanceMode()->activate([]);
});

it('converts every price list amount with `shopper:upgrade:convert-currency-minor-units`', function (): void {
    Model::withoutEvents(function (): void {
        $product = Product::factory()->create();
        $list = PriceList::factory()->create(['rounding_endings' => ['KWD' => 99, 'HTG' => 0, 'USD' => 99]]);

        foreach (['KWD', 'USD'] as $code) {
            listPrice($list, $product, 525, ['compare_amount' => 600], $code);
            PriceHistory::factory()->for($product, 'priceable')->create(['currency_id' => currency($code)->id, 'amount' => 525, 'reference_amount' => 600]);
            DB::table(shopper_table('price_list_product_prices'))->insert([
                'price_list_id' => $list->id,
                'product_id' => $product->id,
                'item_id' => $product->id,
                'currency_id' => currency($code)->id,
                'amount' => 525,
            ]);
        }
    });

    $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertSuccessful();

    expect(collect(json_decode((string) DB::table(shopper_table('price_lists'))->value('rounding_endings'), true))->sortKeys()->all())
        ->toBe(['HTG' => '000', 'KWD' => '990', 'USD' => 99]);

    $amounts = [
        'price_list_prices' => ['amount' => 525, 'compare_amount' => 600],
        'price_list_product_prices' => ['amount' => 525],
        'price_list_price_history' => ['amount' => 525, 'reference_amount' => 600],
    ];

    foreach ($amounts as $table => $columns) {
        foreach (['KWD' => 10, 'USD' => 1] as $code => $factor) {
            expect((array) DB::table(shopper_table($table))->where('currency_id', currency($code)->id)->first(array_keys($columns)))
                ->toEqual(array_map(fn (int $amount): int => $amount * $factor, $columns));
        }
    }

    $schema = collect(Schema::getTables(Schema::getCurrentSchemaName()))
        ->pluck('name')
        ->filter(fn (string $table): bool => str_starts_with($table, shopper_table('price_list')))
        ->flatMap(fn (string $table): array => collect(Schema::getColumns($table))
            ->filter(fn (array $column): bool => str_contains($column['type_name'], 'int') && preg_match('/(amount|price|balance|value)$/', $column['name']) === 1)
            ->map(fn (array $column): string => $table.'.'.$column['name'])
            ->all())
        // Basis points of the adjustment, not an amount.
        ->reject(fn (string $column): bool => $column === shopper_table('price_lists').'.adjustment_value');

    expect($schema->sort()->values()->all())->toBe(collect($amounts)
        ->flatMap(fn (array $columns, string $table): array => array_map(fn (string $column): string => shopper_table($table).'.'.$column, array_keys($columns)))
        ->sort()
        ->values()
        ->all());
});

it('keeps every price an adjusted list computes', function (string $currency, int $catalog, int $decrease, ?array $endings): void {
    $factor = $currency === 'HTG' ? 100 : 10;
    $product = withCatalogPrice(Product::factory()->create(['created_at' => now()]), $catalog, $currency);
    $this->travel(40)->days();
    PriceList::factory()->decrease($decrease)->create(['rounding_endings' => $endings]);
    $before = priceOf($product, ['currencyCode' => $currency]);

    $this->artisan('shopper:upgrade:convert-currency-minor-units', ['--force' => true])->assertSuccessful();
    app()->forgetScopedInstances();

    expect(priceOf($product->refresh(), ['currencyCode' => $currency]))
        ->amount->toBe($before->amount * $factor)
        ->compareAmount->toBe($before->compareAmount * $factor)
        ->and(DB::table(shopper_table('price_list_product_prices'))->where('currency_id', currency($currency)->id)->value('amount'))->toBe($before->amount * $factor);
})->with([
    'half a unit away from the finer price' => ['HTG', 1371, 1000, null],
    'an ending the finer price would miss' => ['HTG', 1332, 1000, ['HTG' => 99]],
    'an ending the finer price would refuse' => ['HTG', 2551, 100, ['HTG' => 99]],
    'a three-decimal currency' => ['KWD', 4725, 1000, ['KWD' => 9]],
]);
