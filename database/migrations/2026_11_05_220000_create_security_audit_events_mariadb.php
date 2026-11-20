<?php

use App\Support\DatabaseCompatibility;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection($this->getConnection());
        $driver = $connection->getDriverName();

        if ($driver !== 'mariadb') {
            return;
        }

        $server = $connection->selectOne('SELECT VERSION() AS version, @@SESSION.sql_mode AS sql_mode');
        $version = (string) $server->version;
        $modes = explode(',', strtoupper((string) $server->sql_mode));
        if (stripos($version, 'mariadb') === false
            || version_compare($version, '10.6', '<')
            || array_intersect(['STRICT_TRANS_TABLES', 'STRICT_ALL_TABLES'], $modes) === []) {
            throw new LogicException('Security audit requires compatible MariaDB 10.6+ and strict SQL mode.');
        }

        $jsonSize = DatabaseCompatibility::jsonSizeFunction('mariadb');

        $connection->statement(<<<'SQL'
CREATE TABLE `security_audit_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_uuid` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `origin_uuid` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `operation_uuid` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `event_ordinal` SMALLINT UNSIGNED NOT NULL,
  `request_uuid` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `causation_event_uuid` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `actor_kind` VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `actor_key` VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `actor_scope` JSON NULL,
  `action` VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `resource_type` VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `resource_key` VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `outcome` VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `phase` VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `reason_code` VARCHAR(48) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `verification` VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `verification_method` VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `occurred_at` DATETIME(6) NOT NULL,
  `recorded_at` DATETIME(6) NOT NULL,
  `before_state` JSON NULL,
  `after_state` JSON NULL,
  `context` JSON NULL,
  `schema_version` SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sae_event_uq` (`event_uuid`),
  UNIQUE KEY `sae_operation_uq` (`origin_uuid`, `operation_uuid`, `event_ordinal`),
  KEY `sae_time_idx` (`occurred_at`, `id`),
  KEY `sae_actor_idx` (`origin_uuid`, `actor_kind`, `actor_key`, `occurred_at`, `id`),
  KEY `sae_resource_idx` (`origin_uuid`, `resource_type`, `resource_key`, `occurred_at`, `id`),
  KEY `sae_action_idx` (`action`, `outcome`, `occurred_at`, `id`),
  KEY `sae_request_idx` (`request_uuid`, `id`),
  KEY `sae_causation_idx` (`causation_event_uuid`, `id`),
  CONSTRAINT `sae_actor_kind_ck` CHECK (`actor_kind` IN ('user', 'system', 'anonymous')),
  CONSTRAINT `sae_actor_key_ck` CHECK (
    (`actor_kind` = 'anonymous' AND `actor_key` IS NULL) OR
    (`actor_kind` IN ('user', 'system') AND `actor_key` IS NOT NULL AND CHAR_LENGTH(`actor_key`) > 0)
  ),
  CONSTRAINT `sae_outcome_ck` CHECK (`outcome` IN ('success', 'denied', 'failure')),
  CONSTRAINT `sae_phase_ck` CHECK (
    `phase` IN ('database_commit', 'admission', 'external_effect', 'observation', 'audit_access')
  ),
  CONSTRAINT `sae_verification_ck` CHECK (
    `verification` IN ('passed', 'failed', 'unavailable', 'not_attempted', 'not_required')
  ),
  CONSTRAINT `sae_method_ck` CHECK (`verification_method` IN ('local_password', 'none')),
  CONSTRAINT `sae_ordinal_ck` CHECK (`event_ordinal` > 0),
  CONSTRAINT `sae_version_ck` CHECK (`schema_version` > 0),
  CONSTRAINT `sae_denied_state_ck` CHECK (
    `outcome` <> 'denied' OR (`before_state` IS NULL AND `after_state` IS NULL)
  ),
  CONSTRAINT `sae_protected_success_ck` CHECK (
    NOT (`outcome` = 'success' AND `phase` = 'database_commit') OR
    (`actor_kind` = 'user' AND `verification` = 'passed' AND
     `verification_method` = 'local_password' AND `resource_key` IS NOT NULL)
  ),
  CONSTRAINT `sae_scope_object_ck` CHECK (`actor_scope` IS NULL OR JSON_TYPE(`actor_scope`) = 'OBJECT'),
  CONSTRAINT `sae_before_object_ck` CHECK (`before_state` IS NULL OR JSON_TYPE(`before_state`) = 'OBJECT'),
  CONSTRAINT `sae_after_object_ck` CHECK (`after_state` IS NULL OR JSON_TYPE(`after_state`) = 'OBJECT'),
  CONSTRAINT `sae_context_object_ck` CHECK (`context` IS NULL OR JSON_TYPE(`context`) = 'OBJECT'),
  CONSTRAINT `sae_json_size_ck` CHECK (
    COALESCE(OCTET_LENGTH(`actor_scope`), 0) +
    COALESCE(OCTET_LENGTH(`before_state`), 0) +
    COALESCE(OCTET_LENGTH(`after_state`), 0) +
    COALESCE(OCTET_LENGTH(`context`), 0) <= 16384
  )
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
SQL);

        $connection->statement(<<<'SQL'
INSERT INTO `migrations` (`migration`, `batch`)
VALUES ('2026_11_05_230000_create_security_audit_events_table', 1)
ON DUPLICATE KEY UPDATE `migration` = VALUES(`migration`);
SQL);
    }

    public function down(): void
    {
        throw new LogicException('Security audit removal requires separately approved controlled disposal.');
    }
};
