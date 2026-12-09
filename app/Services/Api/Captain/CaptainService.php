<?php

namespace App\Services\Api\Captain;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CaptainService
{
    public const USER_TYPE = 'captain_account';

    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function list(string $tenantId): LengthAwarePaginator
    {
        return User::query()
            ->where('tenant_id', $tenantId)
            ->where('user_type', self::USER_TYPE)
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();
    }

    public function find(string $tenantId, string $captainId): ?User
    {
        return User::query()
            ->where('tenant_id', $tenantId)
            ->where('user_type', self::USER_TYPE)
            ->find($captainId);
    }

    /**
     * @param  array{name: string, email: string, phone: string, password: string}  $attributes
     */
    public function create(string $tenantId, array $attributes): User
    {
        $tenant = Tenant::query()->findOrFail($tenantId);
        $centralConnection = DB::connection(config('tenancy.database.central_connection'));

        return $centralConnection->transaction(function () use ($tenant, $tenantId, $attributes): User {
            $captain = User::query()->create([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
                'phone' => $attributes['phone'],
                'password' => $attributes['password'],
                'tenant_id' => $tenantId,
                'user_type' => self::USER_TYPE,
            ]);

            $tenant->users()->attach($captain);

            DB::connection('tenant')->table('users')->insert([
                'id' => $captain->getKey(),
                'business_name' => $tenant->name,
                'name' => $captain->name,
                'email' => $captain->email,
                'phone' => $captain->phone,
                'password' => $captain->password,
                'user_type' => self::USER_TYPE,
                'created_at' => $captain->created_at,
                'updated_at' => $captain->updated_at,
            ]);

            return $captain;
        });
    }

    /**
     * @param  array{name?: string, email?: string, phone?: string, password?: string}  $attributes
     */
    public function update(string $tenantId, string $captainId, array $attributes): ?User
    {
        $captain = $this->find($tenantId, $captainId);

        if (! $captain) {
            return null;
        }

        $this->ensureTenantCopyExists($captainId);

        $centralConnection = DB::connection(config('tenancy.database.central_connection'));

        return $centralConnection->transaction(function () use ($captain, $attributes): User {
            $captain->fill($attributes);
            $captain->save();

            $updated = DB::connection('tenant')->table('users')
                ->where('id', $captain->getKey())
                ->where('user_type', self::USER_TYPE)
                ->update([
                    'name' => $captain->name,
                    'email' => $captain->email,
                    'phone' => $captain->phone,
                    'password' => $captain->password,
                    'updated_at' => $captain->updated_at,
                ]);

            if ($updated !== 1) {
                throw new RuntimeException('The captain could not be synchronized to the restaurant database.');
            }

            return $captain->refresh();
        });
    }

    public function delete(string $tenantId, string $captainId): bool
    {
        $captain = $this->find($tenantId, $captainId);

        if (! $captain) {
            return false;
        }

        $this->ensureTenantCopyExists($captainId);

        $tenant = Tenant::query()->findOrFail($tenantId);
        $centralConnection = DB::connection(config('tenancy.database.central_connection'));

        return $centralConnection->transaction(function () use ($captain, $tenant): bool {
            $captain->tokens()->delete();
            $tenant->users()->detach($captain->getKey());
            $deleted = $captain->delete();

            $tenantDeleted = DB::connection('tenant')->table('users')
                ->where('id', $captain->getKey())
                ->where('user_type', self::USER_TYPE)
                ->delete();

            if ($tenantDeleted !== 1) {
                throw new RuntimeException('The captain could not be removed from the restaurant database.');
            }

            return (bool) $deleted;
        });
    }

    private function ensureTenantCopyExists(string $captainId): void
    {
        $exists = DB::connection('tenant')->table('users')
            ->where('id', $captainId)
            ->where('user_type', self::USER_TYPE)
            ->exists();

        if (! $exists) {
            throw new RuntimeException('The captain is missing from the restaurant database.');
        }
    }
}
