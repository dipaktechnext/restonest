<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('tenant_id')->nullable()->index();
            $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
        });

        $tenantAssignments = DB::table('tenant_user')
            ->select('user_id')
            ->selectRaw('MIN(tenant_id) as tenant_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) = 1')
            ->get();

        foreach ($tenantAssignments as $tenantAssignment) {
            DB::table('users')
                ->where('id', $tenantAssignment->user_id)
                ->update(['tenant_id' => $tenantAssignment->tenant_id]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropIndex(['tenant_id']);
            $table->dropColumn('tenant_id');
        });
    }
};
