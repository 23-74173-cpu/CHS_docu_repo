<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Normalize `folders.root_owner_key` to the plain, service-written column
     * the application expects. Environments that applied the original
     * personal-ownership variant of 2026_10_30_000832 hold a STORED GENERATED
     * column (`coalesce(parent_id, owner_id, 0)`), which rejects every insert
     * that supplies `root_owner_key` (MariaDB error 1906), so the folder write
     * path cannot run on them. This migration swaps the generated column for a
     * plain one and backfills values to the runtime contract: every row
     * inherits its tree root's `coalesce(owner_id, 0)` value — personal roots
     * carry the owner's user id, committee/shared roots carry 0.
     *
     * Environments whose 000832 created the plain column take no action.
     *
     * The empty marker table records whether a conversion actually happened,
     * so down() can faithfully restore the applied variant only where one
     * exists. Environments where up() took the plain path keep the plain
     * column through down().
     *
     * Ordering constraint: this must run after 2026_10_30_000832 and before
     * 2026_10_30_001000 (whose sibling_key references root_owner_key while
     * active). The migration timestamps enforce that order in both directions.
     */
    public function up(): void
    {
        $this->assertSiblingKeyAbsent();

        $extra = DB::selectOne(
            "SELECT EXTRA FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'folders'
               AND COLUMN_NAME = 'root_owner_key'",
        );

        if (! $extra || $extra->EXTRA === null || ! str_contains((string) $extra->EXTRA, 'GENERATED')) {
            return;
        }

        Schema::table('folders', function (Blueprint $table): void {
            $table->dropUnique('folders_sibling_owner_unique');
        });

        Schema::table('folders', function (Blueprint $table): void {
            $table->dropColumn('root_owner_key');
        });

        Schema::table('folders', function (Blueprint $table): void {
            $table->unsignedBigInteger('root_owner_key')->nullable();
        });

        DB::statement('CREATE TEMPORARY TABLE `_folders_root_owner_key_000900` (
            `folder_id` bigint unsigned NOT NULL,
            `root_owner_key` bigint unsigned NULL,
            PRIMARY KEY (`folder_id`)
        )');
        DB::statement('INSERT INTO `_folders_root_owner_key_000900` (`folder_id`, `root_owner_key`)
            SELECT `id`, COALESCE(`owner_id`, 0) FROM `folders` WHERE `parent_id` IS NULL');
        for ($depth = 0; $depth < 6; $depth++) {
            DB::statement('INSERT IGNORE INTO `_folders_root_owner_key_000900` (`folder_id`, `root_owner_key`)
                SELECT `f`.`id`, `s`.`root_owner_key`
                FROM `folders` `f`
                INNER JOIN `_folders_root_owner_key_000900` `s` ON `f`.`parent_id` = `s`.`folder_id`');
        }
        DB::statement('UPDATE `folders`
            INNER JOIN `_folders_root_owner_key_000900` `s` ON `s`.`folder_id` = `folders`.`id`
            SET `folders`.`root_owner_key` = `s`.`root_owner_key`');
        DB::statement('DROP TEMPORARY TABLE `_folders_root_owner_key_000900`');

        Schema::table('folders', function (Blueprint $table): void {
            $table->unique(['scope', 'committee_key', 'root_owner_key', 'parent_id', 'name_normalized'], 'folders_sibling_owner_unique');
        });

        Schema::create('migration_000900_root_owner_key_conversion', function (Blueprint $table): void {
            $table->id();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('migration_000900_root_owner_key_conversion')) {
            return;
        }

        $this->assertSiblingKeyAbsent();

        Schema::drop('migration_000900_root_owner_key_conversion');

        Schema::table('folders', function (Blueprint $table): void {
            $table->dropUnique('folders_sibling_owner_unique');
        });

        Schema::table('folders', function (Blueprint $table): void {
            $table->dropColumn('root_owner_key');
        });

        Schema::table('folders', function (Blueprint $table): void {
            $table->unsignedBigInteger('root_owner_key')->nullable()->storedAs('coalesce(parent_id, owner_id, 0)');
        });

        Schema::table('folders', function (Blueprint $table): void {
            $table->unique(['scope', 'committee_key', 'root_owner_key', 'parent_id', 'name_normalized'], 'folders_sibling_owner_unique');
        });
    }

    private function assertSiblingKeyAbsent(): void
    {
        if (Schema::hasColumn('folders', 'sibling_key')) {
            throw new RuntimeException(
                'Roll back 2026_10_30_001000_enforce_folder_sibling_uniqueness before running this migration.'
            );
        }
    }
};
