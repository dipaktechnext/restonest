<?php
namespace App\Services\Api\Customer;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Collection;
use RuntimeException;

class CustomerService
{
    /**
     * @return Collection<int, Customer>
     */
   public function list(?string $type = null): Collection
{
    $query = Customer::query()->orderBy('id');
    return $query->get();
}

   public function find(string $customerId): ?Customer
    {
        return Customer::query()->where('phone','like', "%{$customerId}%")->first();
    }

    /**
     * @param  array{name: string, type?: string|null, image?: UploadedFile|null, is_active?: bool|int|string}  $attributes
     */
    public function create(array $attributes): Customer
    {
       
        $customer = Customer::query()->create($attributes);

        return $customer->refresh();
    }

    /**
     * @param  array{name?: string, type?: string|null, image?: UploadedFile|null, is_active?: bool|int|string}  $attributes
     */
    public function update(string $customerId, array $attributes): ?Customer
    {
        $customer = $this->find($customerId);

        if (! $customer) {
            return null;
        }

        if (($attributes['image'] ?? null) instanceof UploadedFile) {
            $attributes['image'] = $this->storeImage($attributes['image']);
        }

        $customer->fill($attributes);
        $customer->save();

        return $customer->refresh();
    }

    public function delete(string $customerId): bool
    {
        $customer = $this->find($customerId);

        if (! $customer) {
            return false;
        }

        $customer->delete();

        return true;
    }

    
}
