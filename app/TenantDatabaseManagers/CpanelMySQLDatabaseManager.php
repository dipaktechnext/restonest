<?php

declare(strict_types=1);

namespace App\TenantDatabaseManagers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\TenantDatabaseManagers\MySQLDatabaseManager;
use Throwable;

class CpanelMySQLDatabaseManager extends MySQLDatabaseManager
{
    public function createDatabase(TenantWithDatabase $tenant): bool
    {
        $databaseName = $tenant->database()->getName();
        $databasePrefix = config('services.cpanel.database_prefix');
        $databaseUser = config("database.connections.{$this->connection}.username");

        if (! is_string($databasePrefix) || $databasePrefix === '' || ! str_starts_with($databaseName, $databasePrefix.'_')) {
            throw new RuntimeException('The tenant database name must start with the configured cPanel database prefix.');
        }

        if (! is_string($databaseUser) || $databaseUser === '') {
            throw new RuntimeException('The application database username is required to grant cPanel tenant database privileges.');
        }

        if (! str_starts_with($databaseUser, $databasePrefix.'_')) {
            $databaseUser = $databasePrefix.'_'.$databaseUser;
        }

        $tenant->setInternal('cpanel_database_created', false);
        $tenant->save();

        $this->callUapi('create_database', [
            'name' => $databaseName,
        ]);

        $tenant->setInternal('cpanel_database_created', true);
        $tenant->save();

        try {
            $this->callUapi('set_privileges_on_database', [
                'user' => $databaseUser,
                'database' => $databaseName,
                'privileges' => 'ALL PRIVILEGES',
            ]);
        } catch (Throwable $exception) {
            $tenant->setInternal('cpanel_database_created', false);
            $tenant->save();

            try {
                $this->callUapi('delete_database', [
                    'name' => $databaseName,
                ]);
            } catch (Throwable $cleanupException) {
                Log::error('Failed to clean up a tenant database after cPanel provisioning failed.', [
                    'tenant_id' => $tenant->getTenantKey(),
                    'database' => $databaseName,
                    'exception' => $cleanupException->getMessage(),
                ]);
            }

            throw $exception;
        }

        return true;
    }

    public function deleteDatabase(TenantWithDatabase $tenant): bool
    {
        if ($tenant->getInternal('cpanel_database_created') === false) {
            return true;
        }

        $this->callUapi('delete_database', [
            'name' => $tenant->database()->getName(),
        ]);

        return true;
    }

    private function callUapi(string $function, array $parameters): void
    {
        $domain = config('services.cpanel.domain');
        $username = config('services.cpanel.username');
        $apiToken = config('services.cpanel.api_token');

        if (! is_string($domain) || $domain === '' || ! is_string($username) || $username === '' || ! is_string($apiToken) || $apiToken === '') {
            throw new RuntimeException('cPanel UAPI is not configured. Set CPANEL_DOMAIN, CPANEL_USERNAME, and CPANEL_API_TOKEN.');
        }

        $response = Http::acceptJson()
            ->withHeaders([
                'Authorization' => "cpanel {$username}:{$apiToken}",
            ])
            ->connectTimeout(5)
            ->timeout(20)
            ->get("https://{$domain}:2083/execute/Mysql/{$function}", $parameters)
            ->throw();

        $payload = $response->json();
        $result = is_array($payload['result'] ?? null) ? $payload['result'] : [];
        $status = $result['status'] ?? $payload['status'] ?? null;

        if ((int) $status !== 1) {
            $errorDetails = [];

            foreach (['errors', 'messages'] as $key) {
                $values = $result[$key] ?? $payload[$key] ?? [];
                $values = is_array($values) ? $values : [$values];

                foreach ($values as $value) {
                    if (is_string($value) && $value !== '') {
                        $errorDetails[] = $value;
                    }
                }
            }

            $errorMessage = $errorDetails !== []
                ? implode('; ', array_unique($errorDetails))
                : "cPanel returned status {$status} without error details. Confirm MySQL/MariaDB is enabled and the account has database quota.";

            Log::error('cPanel UAPI database operation failed.', [
                'operation' => "Mysql/{$function}",
                'http_status' => $response->status(),
                'parameters' => $parameters,
                'response' => $payload ?? mb_substr($response->body(), 0, 1000),
            ]);

            throw new RuntimeException("cPanel UAPI Mysql/{$function} failed: {$errorMessage}");
        }
    }
}
