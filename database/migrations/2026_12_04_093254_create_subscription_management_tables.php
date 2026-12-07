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
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 120);
            $table->boolean('is_selectable')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->timestamps();
        });

        Schema::create('subscription_plan_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->boolean('is_current')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['subscription_plan_id', 'version']);
        });

        Schema::create('subscription_features', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->string('name', 160);
            $table->string('category', 80);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subscription_plan_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_plan_version_id')->constrained()->cascadeOnDelete();
            $table->string('billing_cycle', 16);
            $table->unsignedInteger('amount_paise');
            $table->char('currency', 3)->default('INR');
            $table->string('tax_mode', 16)->default('exclusive');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(
                ['subscription_plan_version_id', 'billing_cycle'],
                'plan_price_version_cycle_unique',
            );
        });

        Schema::create('subscription_plan_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_plan_price_id')
                ->constrained(indexName: 'plan_entitlements_price_fk')
                ->cascadeOnDelete();
            $table->foreignId('subscription_feature_id')->constrained()->cascadeOnDelete();
            $table->json('value_json');
            $table->timestamps();
            $table->unique(['subscription_plan_price_id', 'subscription_feature_id'], 'plan_price_feature_unique');
        });

        Schema::create('tenant_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreignId('subscription_plan_price_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('plan_name_snapshot', 120);
            $table->string('billing_cycle_snapshot', 16);
            $table->unsignedInteger('amount_paise_snapshot');
            $table->char('currency', 3)->default('INR');
            $table->string('tax_mode_snapshot', 16)->default('exclusive');
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique('tenant_id');
            $table->index(['status', 'ends_at']);
        });

        Schema::create('tenant_feature_overrides', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreignId('subscription_feature_id')->constrained()->cascadeOnDelete();
            $table->json('value_json');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('reason')->nullable();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['tenant_id', 'subscription_feature_id'], 'tenant_feature_override_unique');
            $table->index(['tenant_id', 'starts_at', 'ends_at']);
        });

        Schema::create('subscription_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_subscription_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 40);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('previous_state')->nullable();
            $table->json('new_state')->nullable();
            $table->timestamp('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_events');
        Schema::dropIfExists('tenant_feature_overrides');
        Schema::dropIfExists('tenant_subscriptions');
        Schema::dropIfExists('subscription_plan_entitlements');
        Schema::dropIfExists('subscription_plan_prices');
        Schema::dropIfExists('subscription_features');
        Schema::dropIfExists('subscription_plan_versions');
        Schema::dropIfExists('subscription_plans');
    }
};
