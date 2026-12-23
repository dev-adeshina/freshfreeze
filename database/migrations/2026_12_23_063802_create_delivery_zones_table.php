<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_zones', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('slug', 80)->unique();
            $table->unsignedInteger('fee_kobo');
            $table->json('delivery_windows')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        $windows = json_encode(['ASAP', 'Evening', 'Tomorrow Morning']);
        $zones = [
            ['name' => 'Bodija', 'fee_kobo' => 150000, 'sort_order' => 1],
            ['name' => 'Mokola', 'fee_kobo' => 150000, 'sort_order' => 2],
            ['name' => 'Ring Road', 'fee_kobo' => 180000, 'sort_order' => 3],
            ['name' => 'Challenge', 'fee_kobo' => 180000, 'sort_order' => 4],
            ['name' => 'Oluyole', 'fee_kobo' => 200000, 'sort_order' => 5],
            ['name' => 'Akobo', 'fee_kobo' => 200000, 'sort_order' => 6],
            ['name' => 'Moniya', 'fee_kobo' => 250000, 'sort_order' => 7],
            ['name' => 'Ojoo', 'fee_kobo' => 220000, 'sort_order' => 8],
        ];

        DB::table('delivery_zones')->insert(array_map(fn (array $zone): array => [
            'name' => $zone['name'],
            'slug' => Str::slug($zone['name']),
            'fee_kobo' => $zone['fee_kobo'],
            'delivery_windows' => $windows,
            'is_active' => true,
            'sort_order' => $zone['sort_order'],
            'created_at' => $now,
            'updated_at' => $now,
        ], $zones));
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_zones');
    }
};
