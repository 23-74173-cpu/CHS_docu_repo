<?php

use App\Support\DatabaseCompatibility;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();
        if (! DatabaseCompatibility::isTransactionalDriver($driver)) {
            throw new LogicException('Password-reset audit requires MySQL or MariaDB.');
        }

        $drop = $driver === 'mariadb' ? 'DROP CONSTRAINT' : 'DROP CHECK';

        DB::statement(<<<SQL
ALTER TABLE `security_audit_events`
  {$drop} `sae_method_ck`,
  {$drop} `sae_protected_success_ck`,
  ADD CONSTRAINT `sae_method_ck` CHECK (
    `verification_method` IN ('local_password', 'none', 'email_reset_token') AND
    (`verification_method` <> 'email_reset_token' OR `action` = 'credential.password_reset')
  ),
  ADD CONSTRAINT `sae_protected_success_ck` CHECK (
    NOT (`outcome` = 'success' AND `phase` = 'database_commit') OR
    (`actor_kind` = 'user' AND `verification` = 'passed' AND `resource_key` IS NOT NULL AND
      (`verification_method` = 'local_password' OR
        (`action` = 'credential.password_reset' AND `verification_method` = 'email_reset_token')))
  )
SQL);
    }

    public function down(): void
    {
        throw new LogicException('Password-reset audit constraints are append-only and cannot be narrowed by rollback.');
    }
};
