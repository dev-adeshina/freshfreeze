<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 32)->nullable()->unique()->after('id');
            $table->string('account_type', 20)->default('customer')->index()->after('phone');
            $table->boolean('is_active')->default(true)->index()->after('remember_token');
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
            $table->string('name')->nullable()->change();
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['phone']);
            $table->dropIndex(['account_type']);
            $table->dropIndex(['is_active']);
            $table->dropColumn(['phone', 'account_type', 'is_active', 'phone_verified_at']);
            $table->string('name')->nullable(false)->change();
            $table->string('email')->nullable(false)->change();
            $table->string('password')->nullable(false)->change();
        });
    }
};
