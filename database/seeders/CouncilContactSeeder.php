<?php

namespace Database\Seeders;

use App\Services\ContactDirectory;
use Illuminate\Database\Seeder;

class CouncilContactSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ContactDirectory::sync();
        ContactDirectory::syncCmsRoles();
    }
}
