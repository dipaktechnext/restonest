<?php

use App\Models\Tenant;
use App\TenantDatabaseManagers\CpanelMySQLDatabaseManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Stancl\Tenancy\TenantDatabaseManagers\MySQLDatabaseManager;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config([
        'services.cpanel.domain' => 'cpanel.example.test',
        'services.cpanel.username' => 'account',
        'services.cpanel.api_token' => 'test-api-token',
        'services.cpanel.database_prefix' => 'account',
        'database.connections.sqlite.username' => 'app_user',
    ]);
});

it('selects the MySQL tenant database manager for the configured mode', function () {
    $expectedManager = config('tenancy.database.manager') === 'cpanel'
        ? CpanelMySQLDatabaseManager::class
        : MySQLDatabaseManager::class;

    expect(config('tenancy.database.managers.mysql'))->toBe($expectedManager)
        ->and(config('tenancy.database.managers.mariadb'))->toBe($expectedManager);
});

it('creates a tenant database and grants access to the configured application database user', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://cpanel.example.test:2083/execute/Mysql/*' => Http::response([
            'result' => ['status' => 1, 'errors' => null],
        ]),
    ]);

    $tenant = Tenant::create(['name' => 'Harbor Restaurant']);
    $databaseName = $tenant->database()->getName();
    $manager = new CpanelMySQLDatabaseManager;
    $manager->setConnection('sqlite');

    expect(str_starts_with($databaseName, 'account_harborrestaurant_'))->toBeTrue()
        ->and(strlen($databaseName))->toBeLessThanOrEqual(63)
        ->and(strlen($databaseName) + substr_count($databaseName, '_'))->toBeLessThanOrEqual(63)
        ->and(preg_match('/\A[a-zA-Z0-9_]+\z/', $databaseName))->toBe(1);

    expect($manager->createDatabase($tenant))->toBeTrue()
        ->and($tenant->getInternal('cpanel_database_created'))->toBeTrue();

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => parse_url($request->url(), PHP_URL_PATH) === '/execute/Mysql/create_database'
        && $request->hasHeader('Authorization', 'cpanel account:test-api-token')
        && $request['name'] === $databaseName
        && str_starts_with($request['name'], 'account_')
        && ! str_contains($request->url(), 'test-api-token'));
    Http::assertSent(fn (Request $request): bool => parse_url($request->url(), PHP_URL_PATH) === '/execute/Mysql/set_privileges_on_database'
        && $request['user'] === 'account_app_user'
        && $request['database'] === $databaseName
        && $request['privileges'] === 'ALL PRIVILEGES');
});

it('does not delete a database when cPanel reports that creation failed', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://cpanel.example.test:2083/execute/Mysql/*' => Http::response([
            'result' => ['status' => 0, 'errors' => ['Database could not be created.']],
        ]),
    ]);

    $tenant = Tenant::create(['name' => 'Harbor Restaurant']);
    $manager = new CpanelMySQLDatabaseManager;
    $manager->setConnection('sqlite');

    expect(fn () => $manager->createDatabase($tenant))
        ->toThrow(RuntimeException::class, 'Database could not be created.');

    expect($tenant->getInternal('cpanel_database_created'))->toBeFalse();
    expect($manager->deleteDatabase($tenant))->toBeTrue();
    Http::assertSentCount(1);
});

it('explains cPanel failures that omit error details', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://cpanel.example.test:2083/execute/Mysql/create_database*' => Http::response([
            'result' => ['status' => 0, 'errors' => null, 'messages' => null],
        ]),
    ]);

    $tenant = Tenant::create(['name' => 'Harbor Restaurant']);
    $manager = new CpanelMySQLDatabaseManager;
    $manager->setConnection('sqlite');

    expect(fn () => $manager->createDatabase($tenant))
        ->toThrow(RuntimeException::class, 'Confirm MySQL/MariaDB is enabled and the account has database quota.');

    Http::assertSentCount(1);
});

it('cleans up a created database when cPanel cannot grant its privileges', function () {
    Http::preventStrayRequests();
    Http::fakeSequence('https://cpanel.example.test:2083/execute/Mysql/*')
        ->push(['result' => ['status' => 1, 'errors' => null]])
        ->push(['result' => ['status' => 0, 'errors' => ['Privilege grant failed.']]])
        ->push(['result' => ['status' => 1, 'errors' => null]]);

    $tenant = Tenant::create(['name' => 'Harbor Restaurant']);
    $manager = new CpanelMySQLDatabaseManager;
    $manager->setConnection('sqlite');

    expect(fn () => $manager->createDatabase($tenant))
        ->toThrow(RuntimeException::class, 'Privilege grant failed.');

    expect($tenant->getInternal('cpanel_database_created'))->toBeFalse();
    Http::assertSentCount(3);
    Http::assertSent(fn (Request $request): bool => parse_url($request->url(), PHP_URL_PATH) === '/execute/Mysql/delete_database');
});

it('deletes an existing tenant database through cPanel UAPI', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://cpanel.example.test:2083/execute/Mysql/delete_database*' => Http::response([
            'result' => ['status' => 1, 'errors' => null],
        ]),
    ]);

    $tenant = Tenant::withoutEvents(function (): Tenant {
        $tenant = new Tenant(['name' => 'Harbor Restaurant']);
        $tenant->id = (string) Str::uuid();
        $tenant->save();

        return $tenant;
    });
    $manager = new CpanelMySQLDatabaseManager;
    $manager->setConnection('sqlite');

    expect($manager->deleteDatabase($tenant))->toBeTrue();

    Http::assertSent(fn (Request $request): bool => parse_url($request->url(), PHP_URL_PATH) === '/execute/Mysql/delete_database'
        && $request['name'] === $tenant->database()->getName());
});
