<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folders', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 20); // committee | shared
            $table->string('committee_key', 60)->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('folders')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('name_normalized', 120);
            $table->unsignedTinyInteger('depth')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['scope', 'committee_key', 'archived_at'], 'folders_scope_committee_archive_index');
            $table->index(['parent_id', 'archived_at'], 'folders_parent_archive_index');
            // A folder's parent already fixes its scope and committee, so
            // sibling uniqueness only needs the parent and normalized name.
            // This also covers Council Shared children (committee_key null),
            // where a nullable committee key would defeat a composite unique
            // index under MySQL's NULL semantics.
            $table->unique(
                ['parent_id', 'name_normalized'],
                'folders_sibling_unique'
            );
        });

        Schema::create('folder_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('folder_id')->constrained('folders')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('committee_key', 60)->nullable();
            $table->boolean('can_view')->default(true);
            $table->boolean('can_manage')->default(false);
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['folder_id', 'user_id'], 'folder_grants_folder_user_index');
            $table->index(['folder_id', 'committee_key'], 'folder_grants_folder_committee_index');
            $table->index('expires_at');
        });

        Schema::create('folder_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('folder_id')->nullable()->constrained('folders')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['folder_id', 'created_at'], 'folder_activities_folder_created_index');
        });

        // Private roots for the committees that are enabled in this
        // environment. Demo roots appear only when the guarded demo registry
        // is enabled; production therefore provisions only real committees.
        $entries = config('committees.operational', []);
        if (config('committees.allow_demo')) {
            $entries += config('committees.demo', []);
        }

        foreach ($entries as $committeeKey => $entry) {
            $name = $this->committeeRootName($entry);
            $this->insertRoot($committeeKey, $name, false);
        }

        $this->insertRoot(null, 'Council Shared', true);
    }

    public function down(): void
    {
        Schema::dropIfExists('folder_activities');
        Schema::dropIfExists('folder_grants');
        Schema::dropIfExists('folders');
    }

    /** @param array<string, mixed> $entry */
    private function committeeRootName(array $entry): string
    {
        $abbr = (string) ($entry['abbr'] ?? 'Committee');

        return ! empty($entry['demo'])
            ? $abbr.' — DEMO / UNVERIFIED'
            : $abbr.' — Committee Files';
    }

    private function insertRoot(?string $committeeKey, string $name, bool $shared): void
    {
        $exists = DB::table('folders')
            ->whereNull('parent_id')
            ->where('scope', $shared ? 'shared' : 'committee')
            ->when($committeeKey === null, fn ($q) => $q->whereNull('committee_key'), fn ($q) => $q->where('committee_key', $committeeKey))
            ->where('name_normalized', $this->normalizeName($name))
            ->exists();

        if ($exists) {
            return;
        }

        DB::table('folders')->insert([
            'scope' => $shared ? 'shared' : 'committee',
            'committee_key' => $committeeKey,
            'parent_id' => null,
            'name' => $name,
            'name_normalized' => $this->normalizeName($name),
            'depth' => 0,
            'created_by' => null,
            'archived_at' => null,
            'archived_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function normalizeName(string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
    }
};
