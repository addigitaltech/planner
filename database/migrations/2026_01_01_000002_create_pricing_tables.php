<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// All money is stored as integer kobo (1 NGN = 100 kobo).
return new class extends Migration {
    public function up(): void
    {
        Schema::create('price_versions', function (Blueprint $t) {
            $t->id();
            $t->enum('item_type', ['category', 'page', 'feature', 'hosting']); $t->unsignedBigInteger('item_id');
            $t->enum('method', ['fixed', 'starting', 'range', 'custom', 'free', 'per_unit']);
            $t->unsignedBigInteger('amount')->default(0); $t->unsignedBigInteger('amount_max')->nullable();
            $t->string('unit_label', 40)->nullable(); $t->boolean('is_recurring')->default(false);
            $t->char('currency', 3)->default('NGN');
            $t->timestamp('effective_from')->useCurrent(); $t->timestamp('effective_to')->nullable();
            $t->index(['item_type', 'item_id', 'effective_from']);
        });
        // Separate table so client-facing queries can never select internal costs.
        Schema::create('price_internal', function (Blueprint $t) {
            $t->unsignedBigInteger('price_version_id')->primary();
            $t->unsignedBigInteger('internal_cost')->default(0); $t->unsignedBigInteger('floor_price')->nullable();
            $t->foreign('price_version_id')->references('id')->on('price_versions')->cascadeOnDelete();
        });
        Schema::create('packages', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->unsignedBigInteger('price'); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('package_items', function (Blueprint $t) {
            $t->foreignId('package_id')->constrained()->cascadeOnDelete();
            $t->enum('item_type', ['page', 'feature']); $t->unsignedBigInteger('item_id');
            $t->primary(['package_id', 'item_type', 'item_id']);
        });
        Schema::create('discounts', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->enum('type', ['percent', 'fixed']); $t->unsignedBigInteger('value');
            $t->unsignedInteger('min_items')->nullable(); $t->timestamp('starts_at')->nullable(); $t->timestamp('ends_at')->nullable();
            $t->boolean('is_active')->default(true);
        });
    }
    public function down(): void
    {
        foreach (['discounts','package_items','packages','price_internal','price_versions'] as $x) Schema::dropIfExists($x);
    }
};
