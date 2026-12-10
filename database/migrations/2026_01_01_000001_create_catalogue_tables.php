<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->boolean('is_active')->default(true));
        Schema::create('project_categories', function (Blueprint $t) {
            $t->id(); $t->string('slug')->unique(); $t->string('name'); $t->text('description')->nullable();
            $t->string('icon')->nullable(); $t->string('image_path')->nullable();
            $t->integer('sort_order')->default(0); $t->boolean('is_active')->default(true);
            $t->json('seo')->nullable(); $t->softDeletes(); $t->timestamps();
        });
        Schema::create('feature_categories', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->integer('sort_order')->default(0);
        });
        Schema::create('features', function (Blueprint $t) {
            $t->id(); $t->foreignId('feature_category_id')->constrained('feature_categories');
            $t->string('slug')->unique(); $t->string('name'); $t->string('short_description')->nullable();
            $t->text('detailed_explanation')->nullable(); $t->json('benefits')->nullable(); $t->text('how_it_works')->nullable();
            $t->json('included_functions')->nullable(); $t->text('requirements')->nullable();
            $t->string('icon')->nullable(); $t->string('image_path')->nullable();
            $t->boolean('is_active')->default(true); $t->integer('sort_order')->default(0); $t->softDeletes(); $t->timestamps();
        });
        Schema::create('website_pages', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('purpose')->nullable(); $t->text('explanation')->nullable();
            $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('category_pages', function (Blueprint $t) {
            $t->foreignId('category_id')->constrained('project_categories')->cascadeOnDelete();
            $t->foreignId('page_id')->constrained('website_pages')->cascadeOnDelete();
            $t->boolean('is_required')->default(false); $t->integer('sort_order')->default(0);
            $t->primary(['category_id', 'page_id']);
        });
        Schema::create('category_features', function (Blueprint $t) {
            $t->foreignId('category_id')->constrained('project_categories')->cascadeOnDelete();
            $t->foreignId('feature_id')->constrained('features')->cascadeOnDelete();
            $t->primary(['category_id', 'feature_id']);
        });
        Schema::create('feature_dependencies', function (Blueprint $t) {
            $t->id();
            $t->enum('parent_type', ['category', 'page', 'feature']); $t->unsignedBigInteger('parent_id');
            $t->enum('child_type', ['page', 'feature']); $t->unsignedBigInteger('child_id');
            $t->enum('rule', ['auto_select', 'mandatory', 'recommend', 'optional', 'alternative', 'exclusive']);
            $t->enum('on_parent_removed', ['cascade', 'keep', 'ask'])->default('ask');
            $t->string('reason')->nullable(); $t->boolean('is_active')->default(true);
            $t->unique(['parent_type', 'parent_id', 'child_type', 'child_id'], 'uq_dep_rule');
            $t->index(['parent_type', 'parent_id']);
        });
        Schema::create('questions', function (Blueprint $t) {
            $t->id(); $t->foreignId('category_id')->nullable()->constrained('project_categories')->cascadeOnDelete();
            $t->string('label'); $t->string('type'); $t->json('options')->nullable();
            $t->boolean('is_required')->default(false); $t->json('show_if')->nullable(); $t->integer('sort_order')->default(0);
        });
        Schema::create('hosting_options', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->text('description')->nullable(); $t->boolean('is_active')->default(true);
        });
        Schema::create('faqs', function (Blueprint $t) {
            $t->id(); $t->string('question'); $t->text('answer'); $t->integer('sort_order')->default(0); $t->boolean('is_active')->default(true);
        });
        Schema::create('testimonials', function (Blueprint $t) {
            $t->id(); $t->string('author'); $t->text('body'); $t->boolean('is_active')->default(true);
        });
    }
    public function down(): void
    {
        foreach (['testimonials','faqs','hosting_options','questions','feature_dependencies','category_features','category_pages','website_pages','features','feature_categories','project_categories'] as $x) Schema::dropIfExists($x);
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_active'));
    }
};
