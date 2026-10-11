<?php

use App\Services\ContactDirectory;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        ContactDirectory::syncCmsRoles();
    }

    public function down(): void {}
};
