<?php

namespace Database\Seeders;

use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use App\Models\Document;
use App\Models\DocumentShare;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

class UatTestSeeder extends Seeder
{
    use WithoutModelEvents;

    public const PASSWORD = 'UatPass!2026';

    /**
     * Seed deterministic, fictional accounts for local UAT only.
     */
    public function run(): void
    {
        $database = (string) DB::connection()->getDatabaseName();
        if (app()->environment() !== 'testing' || $database !== 'chs_uim_test') {
            throw new LogicException('UAT fixtures may only seed the testing environment and chs_uim_test.');
        }

        DB::transaction(function (): void {
            $users = [
                'cfim' => ['name' => 'UAT CFIM Member', 'email' => 'uat.cfim.member@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [['committee_key' => 'cfim', 'position' => 'CFIM Member']]],
                'chear' => ['name' => 'UAT CHEAR Member', 'email' => 'uat.chear.member@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [['committee_key' => 'chear', 'position' => 'CHEAR Member']]],
                'cads' => ['name' => 'UAT CADS Member', 'email' => 'uat.cads.member@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [['committee_key' => 'cads', 'position' => 'CADS Member']]],
                'multi' => ['name' => 'UAT Multi Committee Member', 'email' => 'uat.multi.committee@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [
                    ['committee_key' => 'cfim', 'position' => 'Auditor'],
                    ['committee_key' => 'chear', 'position' => 'Facilitating Officer'],
                    ['committee_key' => 'cads', 'position' => 'CADS Member'],
                ]],
                'secretariat' => ['name' => 'UAT CADS Secretariat', 'email' => 'uat.cads.secretariat@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => [['committee_key' => 'cads', 'position' => 'Secretary General / Facilitating Officer']]],
                'executive' => ['name' => 'UAT Higher Executive', 'email' => 'uat.higher.executive@example.test', 'role' => User::ROLE_ADMIN, 'assignments' => []],
                'adviser' => ['name' => 'UAT Adviser', 'email' => 'uat.adviser@example.test', 'role' => User::ROLE_ADMIN, 'assignments' => []],
                'unassigned' => ['name' => 'UAT Unassigned User', 'email' => 'uat.unassigned@example.test', 'role' => User::ROLE_MEMBER, 'assignments' => []],
            ];

            $accounts = [];
            foreach ($users as $key => $definition) {
                $user = User::updateOrCreate(
                    ['email' => $definition['email']],
                    [
                        'name' => $definition['name'],
                        'password' => Hash::make(self::PASSWORD),
                        'role' => $definition['role'],
                        'committee_key' => $definition['assignments'][0]['committee_key'] ?? null,
                        'position' => $definition['assignments'][0]['position'] ?? null,
                    ],
                );
                UserCommitteeAssignment::where('user_id', $user->id)->update(['active' => false]);
                foreach ($definition['assignments'] as $assignment) {
                    UserCommitteeAssignment::updateOrCreate(
                        ['user_id' => $user->id, 'committee_key' => $assignment['committee_key'], 'position' => $assignment['position']],
                        ['active' => true],
                    );
                }
                $accounts[$key] = $user;
            }

            $document = Document::withTrashed()->updateOrCreate(
                ['hash' => hash('sha256', 'uat-cfim-document')],
                [
                    'committee_key' => 'cfim',
                    'uploaded_by' => $accounts['executive']->id,
                    'title' => 'UAT CFIM Budget Document',
                    'description' => 'Fictional document used for UAT visibility and sharing checks.',
                    'original_name' => 'uat-cfim-budget.pdf',
                    'stored_path' => 'uat/uat-cfim-budget.pdf',
                    'mime_type' => 'application/pdf',
                    'size' => 1024,
                    'restricted' => false,
                    'deleted_at' => null,
                ],
            );

            DocumentShare::updateOrCreate(
                ['document_id' => $document->id, 'committee_key' => 'chear'],
                ['shared_by' => $accounts['executive']->id, 'note' => 'UAT active share', 'source' => DocumentShare::SOURCE_ADMIN, 'request_id' => null, 'expires_at' => null],
            );

            $committeeRequest = CommitteeRequest::updateOrCreate(
                ['submission_key' => '00000000-0000-4000-8000-000000000001'],
                [
                    'committee_key' => 'cads',
                    'kind' => CommitteeRequest::KIND_TRACKING,
                    'created_by' => $accounts['cfim']->id,
                    'subject' => 'UAT document tracking request',
                    'payload' => ['requesting_officer' => $accounts['cfim']->name, 'document_type' => 'Memo', 'document_link' => 'https://example.test/uat-document', 'project_title' => 'UAT workflow', 'position_category' => 'Student organization', 'specified_position' => 'Officer', 'finalization_status' => 'Draft'],
                    'status' => CommitteeRequest::STATUS_PENDING,
                    'decided_by' => null,
                    'decided_at' => null,
                    'response_note' => null,
                    'secretariat_remarks' => null,
                ],
            );
            CommitteeRequestActivity::firstOrCreate([
                'committee_request_id' => $committeeRequest->id,
                'action' => CommitteeRequest::ACTION_SUBMITTED,
            ], ['user_id' => $accounts['cfim']->id, 'meta' => ['source' => 'uat-fixture']]);
        });
    }
}
