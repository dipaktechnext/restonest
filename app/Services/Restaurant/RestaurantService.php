<?php

namespace App\Services\Restaurant;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class RestaurantService
{
    /**
     * @return Collection<int, Tenant>
     */
    public function allForAdmin(): Collection
    {
        return Tenant::query()
            ->with('users:id,name,email,is_master_admin,email_verified_at,created_at')
            ->withCount('users')
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * @return Collection<int, Tenant>
     */
    public function forUser(User $user): Collection
    {
        return $user->tenants()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array{name: string, owner_name: string}  $attributes
     */
    public function updateDetails(Tenant $tenant, array $attributes): void
    {
        $owner = $tenant->users()->firstOrFail();

        $tenant->name = $attributes['name'];
        $tenant->save();

        $owner->name = $attributes['owner_name'];
        $owner->save();

        $tenant->run(function () use ($tenant, $owner): void {
            DB::connection('tenant')
                ->table('users')
                ->where('id', $owner->id)
                ->update([
                    'business_name' => $tenant->name,
                    'updated_at' => now(),
                ]);

            DB::connection('tenant')
                ->table('settings')
                ->update(['business_name' => $tenant->name]);
        });
    }

    public function setActive(Tenant $tenant, bool $isActive): void
    {
        $tenant->is_active = $isActive;
        $tenant->save();
    }

    /**
     * @param  array{name: string, owner_name: string, owner_email: string, owner_password: string, owner_password_confirmation?: string, plan_price_id?: int|string, tenant_id?: string}  $attributes
     */
    public function create(array $attributes): Tenant
    {
        $tenant = new Tenant(['name' => $attributes['name']]);
        $tenant->id = $attributes['tenant_id'] ?? (string) Str::uuid();
        $owner = null;

        try {
            $tenant->save();

            $owner = User::create([
                'name' => $attributes['owner_name'],
                'email' => $attributes['owner_email'],
                'password' => $attributes['owner_password'],
                'tenant_id' => $tenant->id,
                'user_type' => 'main_account',
            ]);

            $tenant->users()->attach($owner);

            $tenant->run(function () use ($owner, $tenant): void {
                DB::connection('tenant')->table('users')->insert([
                    'id' => $owner->id,
                    'business_name' => $tenant->name,
                    'email' => $owner->email,
                    'email_verified_at' => $owner->email_verified_at,
                    'password' => $owner->password,
                    'remember_token' => $owner->remember_token,
                    'user_type' => 'main_account',
                    'created_at' => $owner->created_at,
                    'updated_at' => $owner->updated_at,
                ]);

                DB::connection('tenant')->table('settings')->insert([
                    'business_name' => $tenant->name,
                    'business_email' => $owner->email,
                ]);

                DB::connection('tenant')->table('tables')->insert([
                    'table_number' => 0,
                    'name' => 'Takeaway',
                    'seating_capacity' => 1,
                ]);
            });
        } catch (Throwable $exception) {
            if ($owner?->exists) {
                $owner->delete();
            }

            if ($tenant->exists) {
                $tenant->delete();
            }

            throw $exception;
        }

        return $tenant;
    }
}
