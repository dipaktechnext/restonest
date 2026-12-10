<?php

namespace App\Services\Api\Settings;

use App\Models\Settings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SettingsService
{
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
}
