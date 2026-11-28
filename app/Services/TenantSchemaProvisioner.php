<?php

namespace App\Services;

use App\Models\Tenant;
use App\Tenancy\TenantManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class TenantSchemaProvisioner
{
    private const REQUIRED_TABLES = [
        'public_appointment_requests',
        'push_subscriptions',
        'odontogram_findings',
        'medical_documents',
        'treatment_plans',
        'treatment_plan_items',
        'medical_history_answers',
        'patient_announcements',
    ];

    public function __construct(private TenantManager $tenants)
    {
    }

    public function provision(Tenant $tenant): void
    {
        $connection = (string) config('tenancy.tenant_connection', 'tenant');

        try {
            $this->tenants->activate($tenant);

            $exitCode = Artisan::call('migrate', [
                '--database' => $connection,
                '--path' => 'database/migrations/tenant',
                '--force' => true,
            ]);

            if ($exitCode !== 0) {
                $details = trim(Artisan::output());
                throw new RuntimeException($details !== '' ? $details : 'La migration tenant a échoué.');
            }

            foreach (self::REQUIRED_TABLES as $table) {
                if (!Schema::connection($connection)->hasTable($table)) {
                    throw new RuntimeException("La table {$table} n’a pas été créée.");
                }
            }
        } finally {
            $this->tenants->deactivate();
        }
    }
}
