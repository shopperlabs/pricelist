<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Shopper\Core\Helpers\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(shopper_table('price_lists'), function (Blueprint $table): void {
            $table->json('rounding_steps')->nullable()->after('rounding_endings');
        });
    }

    public function down(): void
    {
        Schema::table(shopper_table('price_lists'), function (Blueprint $table): void {
            $table->dropColumn('rounding_steps');
        });
    }
};
