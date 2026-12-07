<?php

namespace App\Services\Api\Settings;

use App\Models\Settings;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class SettingsService
{
    public function __construct(private SubscriptionService $subscriptions) {}

    /**
     * Get settings list.
     *
     * @return Collection<int, Settings>
     */
    public function list(?string $type = null): Collection
    {
        return Settings::query()
            ->orderBy('id')
            ->get();
    }

    /**
     * Find settings.
     */
    public function find(string $settingsId): ?Settings
    {
        return Settings::query()->find($settingsId);
    }

    /**
     * Create settings if not exists, otherwise update.
     *
     * Only one settings record will be maintained.
     */
    public function create(array $attributes): Settings
    {
        $this->ensureTaxFeature($attributes);

        return DB::transaction(function () use ($attributes) {

            $settings = Settings::query()
                ->lockForUpdate()
                ->first();

            if (
                isset($attributes['business_logo']) &&
                $attributes['business_logo'] instanceof UploadedFile
            ) {
                $oldLogo = $settings?->business_logo;

                $attributes['business_logo'] = $this->storeImage(
                    $attributes['business_logo']
                );

                if ($oldLogo) {
                    Storage::disk('public')->delete($oldLogo);
                }
            }

            if ($settings) {
                $settings->fill($attributes);
                $settings->save();

                return $settings->refresh();
            }

            return Settings::query()
                ->create($attributes)
                ->refresh();
        });
    }

    /**
     * Update existing settings.
     */
    public function update(string $settingsId, array $attributes): ?Settings
    {
        $this->ensureTaxFeature($attributes);

        $settings = $this->find($settingsId);

        if (! $settings) {
            // Single settings record update fallback
            $settings = Settings::query()->first();
        }

        if (! $settings) {
            return null;
        }

        if (
            isset($attributes['business_logo']) &&
            $attributes['business_logo'] instanceof UploadedFile
        ) {
            $oldLogo = $settings->business_logo;

            $attributes['business_logo'] = $this->storeImage(
                $attributes['business_logo']
            );

            if ($oldLogo) {
                Storage::disk('public')->delete($oldLogo);
            }
        }

        $settings->fill($attributes);
        $settings->save();

        return $settings->refresh();
    }

    /**
     * Delete settings.
     */
    public function delete(string $settingsId): bool
    {
        $settings = $this->find($settingsId);

        if (! $settings) {
            return false;
        }

        if ($settings->business_logo) {
            Storage::disk('public')->delete($settings->business_logo);
        }

        return (bool) $settings->delete();
    }

    /**
     * Store logo image.
     */
    private function storeImage(UploadedFile $image): string
    {
        $path = $image->store('logo', 'public');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException(
                'Unable to store logo image.'
            );
        }

        return $path;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function ensureTaxFeature(array $attributes): void
    {
        $taxConfigured = filled($attributes['business_gst'] ?? null)
            || filled($attributes['business_hsn_code'] ?? null)
            || ($attributes['show_business_gst'] ?? false) === true
            || ($attributes['show_business_hsn_code'] ?? false) === true
            || in_array($attributes['show_business_gst'] ?? null, [1, '1'], true)
            || in_array($attributes['show_business_hsn_code'] ?? null, [1, '1'], true);

        if (! $taxConfigured) {
            return;
        }

        $tenantId = tenant()?->getTenantKey();
        if (! $tenantId || ! $this->subscriptions->tenantHasFeature((string) $tenantId, 'tax.vat_management')) {
            throw ValidationException::withMessages([
                'business_gst' => 'The active subscription does not include VAT and tax management.',
            ]);
        }
    }
}
