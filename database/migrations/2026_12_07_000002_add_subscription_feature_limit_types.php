<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = config('tenancy.database.central_connection');

        Schema::connection($connection)->table('subscription_features', function (Blueprint $table): void {
            $table->string('entitlement_type', 20)->default('boolean');
        });

        DB::connection($connection)
            ->table('subscription_features')
            ->whereIn('code', [
                'tables.multiple',
                'staff.multiple_captains',
                'users.multiple_login',
            ])
            ->update(['entitlement_type' => 'limit']);
    }

    public function down(): void
    {
        Schema::connection(config('tenancy.database.central_connection'))
            ->table('subscription_features', function (Blueprint $table): void {
                $table->dropColumn('entitlement_type');
            });
    }
};
