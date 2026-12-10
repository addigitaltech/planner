<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $t) {
            $t->id(); $t->string('full_name'); $t->string('organisation')->nullable(); $t->string('organisation_type')->nullable();
            $t->string('email')->index(); $t->string('phone', 30); $t->string('whatsapp', 30)->nullable();
            $t->string('city')->nullable(); $t->string('state')->nullable(); $t->string('country')->default('Nigeria');
            $t->string('website_url')->nullable(); $t->timestamp('consented_at')->nullable(); $t->timestamps();
        });
        Schema::create('saved_configurations', function (Blueprint $t) {
            $t->id(); $t->char('resume_token', 64)->unique(); $t->string('email')->nullable();
            $t->json('state'); $t->timestamp('expires_at'); $t->timestamps();
        });
        Schema::create('project_enquiries', function (Blueprint $t) {
            $t->id(); $t->string('reference', 40)->unique(); $t->char('idempotency_key', 64)->unique();
            $t->foreignId('client_id')->constrained('clients');
            $t->string('status')->default('new')->index();
            $t->text('description')->nullable(); $t->string('budget_range')->nullable(); $t->date('preferred_date')->nullable();
            $t->string('timeline')->nullable(); $t->string('design_style')->nullable();
            $t->json('resources')->nullable(); $t->json('hosting')->nullable(); $t->json('answers')->nullable();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->json('price_snapshot'); $t->json('config_snapshot'); $t->unsignedBigInteger('estimated_total');
            $t->timestamp('submitted_at'); $t->timestamps();
        });
        Schema::create('enquiry_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('enquiry_id')->constrained('project_enquiries')->cascadeOnDelete();
            $t->string('item_type'); $t->unsignedBigInteger('item_id'); $t->string('name_snapshot');
            $t->unsignedBigInteger('price_snapshot'); $t->string('origin')->default('selected');
        });
        Schema::create('enquiry_notes', function (Blueprint $t) {
            $t->id(); $t->foreignId('enquiry_id')->constrained('project_enquiries')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained(); $t->text('body'); $t->timestamps();
        });
        Schema::create('quotations', function (Blueprint $t) {
            $t->id(); $t->string('reference', 40)->unique(); $t->foreignId('enquiry_id')->constrained('project_enquiries');
            $t->string('status')->default('draft'); $t->date('valid_until')->nullable(); $t->text('payment_terms')->nullable();
            $t->unsignedBigInteger('subtotal')->default(0); $t->unsignedBigInteger('discount_total')->default(0); $t->unsignedBigInteger('total')->default(0);
            $t->char('public_token', 64)->nullable()->unique(); $t->timestamp('sent_at')->nullable(); $t->timestamp('responded_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        Schema::create('quotation_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('quotation_id')->constrained()->cascadeOnDelete();
            $t->string('description'); $t->unsignedInteger('quantity')->default(1); $t->unsignedBigInteger('unit_price');
            $t->boolean('is_custom')->default(false);
        });
        Schema::create('quotation_adjustments', function (Blueprint $t) {
            $t->id(); $t->foreignId('quotation_id')->constrained()->cascadeOnDelete();
            $t->string('label'); $t->enum('type', ['percent', 'fixed']); $t->unsignedBigInteger('value');
        });
        Schema::create('projects', function (Blueprint $t) {
            $t->id(); $t->foreignId('quotation_id')->unique()->constrained(); $t->string('name');
            $t->string('status')->default('planned'); $t->unsignedBigInteger('contract_value');
            $t->date('starts_on')->nullable(); $t->date('due_on')->nullable(); $t->timestamps();
        });
        Schema::create('project_staff', function (Blueprint $t) {
            $t->foreignId('project_id')->constrained()->cascadeOnDelete(); $t->foreignId('user_id')->constrained();
            $t->primary(['project_id', 'user_id']);
        });
        Schema::create('milestones', function (Blueprint $t) {
            $t->id(); $t->foreignId('project_id')->constrained()->cascadeOnDelete(); $t->string('title');
            $t->date('due_on')->nullable(); $t->timestamp('completed_at')->nullable(); $t->integer('sort_order')->default(0);
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id(); $t->foreignId('project_id')->constrained(); $t->unsignedBigInteger('amount');
            $t->string('method'); $t->string('gateway_reference')->nullable()->unique(); // unique => idempotent webhooks
            $t->string('status')->default('pending')->index(); $t->timestamp('paid_at')->nullable();
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $t->string('action');
            $t->string('subject_type')->nullable(); $t->unsignedBigInteger('subject_id')->nullable();
            $t->json('properties')->nullable(); $t->string('ip', 45)->nullable(); $t->timestamps();
            $t->index(['subject_type', 'subject_id']);
        });
    }
    public function down(): void
    {
        foreach (['activity_logs','payments','milestones','project_staff','projects','quotation_adjustments','quotation_items','quotations','enquiry_notes','enquiry_items','project_enquiries','saved_configurations','clients'] as $x) Schema::dropIfExists($x);
    }
};
