<?php

namespace Database\Seeders;

use App\Models\CommitteeWorkflowAuthority;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Services\CommitteeRegistry;
use App\Services\FolderProvisioner;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

/**
 * Deterministic fixtures that make every configured committee operable in
 * isolated UAT. Every account is explicitly a Demo account (name + email),
 * is seeded only in testing/chs_uim_test, and is never a real identity.
 */
class DemoCommitteeSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $unifiedPhpunit = env('UIM_UNIFIED_QA') === '1'
            && env('UIM_QA_ROLE') === 'phpunit'
            && env('UIM_QA_ALLOW_TESTS') === '1'
            && env('UIM_QA_ALLOW_MIGRATIONS') === '1'
            && env('UIM_QA_ALLOW_DEMO_FIXTURES') === '1'
            && config('database.connections.mysql.database') === env('UIM_QA_PHPUNIT_DB')
            && config('database.connections.mysql.database') === env('UIM_TEST_DISPOSABLE_DB');

        if (! app()->environment('testing')
            || config('database.default') !== 'mysql'
            || DB::connection()->getDriverName() !== 'mysql'
            || DB::connection()->getDatabaseName() !== config('database.connections.mysql.database')
            || DB::selectOne('SELECT DATABASE() AS name')->name !== config('database.connections.mysql.database')
            || ($unifiedPhpunit
                ? ! preg_match('/^test_uim_[a-z0-9_]{1,48}$/', (string) config('database.connections.mysql.database'))
                : config('database.connections.mysql.database') !== 'chs_uim_test')) {
            throw new LogicException('Demo committee fixtures may only seed a guarded testing schema.');
        }

        if (! CommitteeRegistry::allowDemo()) {
            throw new LogicException('Demo committee fixtures require UIM_ALLOW_DEMO_COMMITTEES in a non-production environment.');
        }

        $password = config('uat.password');
        if (! is_string($password) || strlen($password) < 16) {
            throw new LogicException('Configure a private UAT_PASSWORD of at least 16 characters before seeding.');
        }

        DB::transaction(function () use ($password): void {
            $this->seedAdviser($password);

            foreach (CommitteeRegistry::all() as $committeeKey => $committee) {
                $slot = str_pad((string) ($committee['slot'] ?? 0), 2, '0', STR_PAD_LEFT);
                $slug = str_starts_with($committeeKey, 'demo-') ? substr($committeeKey, 5) : $committeeKey;

                $people = [
                    'member' => ['label' => 'Member', 'position' => 'Member'],
                    'reviewer' => ['label' => 'Reviewer', 'position' => 'Project Head'],
                    'approver' => ['label' => 'Approver', 'position' => 'Facilitating Officer'],
                ];

                $accounts = [];
                foreach ($people as $role => $definition) {
                    $accounts[$role] = $this->seedMember(
                        $password,
                        "Demo Committee {$slot} {$definition['label']}",
                        "demo.{$slug}.{$role}@example.test",
                        $committeeKey,
                        $definition['position'],
                    );
                }

                $this->configureAuthority($committeeKey, CommitteeWorkflowAuthority::STAGE_REVIEW, $accounts['reviewer']);
                $this->configureAuthority($committeeKey, CommitteeWorkflowAuthority::STAGE_APPROVAL, $accounts['approver']);
            }

            $multi = $this->seedMember(
                $password,
                'Demo Multi Committee User',
                'demo.multi.committee@example.test',
                'demo-cams',
                'Member',
            );

            if (CommitteeRegistry::isKnown('demo-cast')) {
                UserCommitteeAssignment::updateOrCreate(
                    ['user_id' => $multi->id, 'committee_key' => 'demo-cast', 'position' => 'Facilitating Officer'],
                    ['active' => true, 'expires_at' => null],
                );
            }

            User::updateOrCreate(
                ['email' => 'demo.unassigned@example.test'],
                [
                    'name' => 'Demo Unassigned User',
                    'password' => Hash::make($password),
                    'role' => User::ROLE_MEMBER,
                    'admin_role' => null,
                    'admin_position' => null,
                    'committee_key' => null,
                    'position' => null,
                ],
            );
        });

        FolderProvisioner::ensureAll();
    }

    private function seedAdviser(string $password): User
    {
        return User::updateOrCreate(
            ['email' => 'demo.adviser@example.test'],
            [
                'name' => 'Demo Adviser',
                'password' => Hash::make($password),
                'role' => User::ROLE_ADMIN,
                'admin_role' => User::ADMIN_ROLE_ADVISER,
                'admin_position' => null,
                'committee_key' => null,
                'position' => null,
            ],
        );
    }

    private function seedMember(string $password, string $name, string $email, string $committeeKey, string $position): User
    {
        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => User::ROLE_MEMBER,
                'admin_role' => null,
                'admin_position' => null,
                'committee_key' => $committeeKey,
                'position' => $position,
            ],
        );

        UserCommitteeAssignment::updateOrCreate(
            ['user_id' => $user->id, 'committee_key' => $committeeKey, 'position' => $position],
            ['active' => true, 'expires_at' => null],
        );

        return $user;
    }

    private function configureAuthority(string $committeeKey, string $stage, User $user): void
    {
        CommitteeWorkflowAuthority::updateOrCreate(
            ['committee_key' => $committeeKey, 'stage' => $stage, 'user_id' => $user->id],
            ['active' => true],
        );
    }
}
