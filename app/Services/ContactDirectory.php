<?php

namespace App\Services;

use App\Models\CouncilContact;
use App\Models\SiteContent;
use App\Support\IsolatedQaContactProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ContactDirectory
{
    /**
     * The supplied directory is the source of truth. Contact records are
     * separate from login accounts and may safely be synchronized repeatedly.
     *
     * @return array<int, array{key: string, name: string, email: string, status: string, verification_note: ?string, assignments: array<int, array{committee: ?string, position: string}>}>
     */
    public static function authoritative(): array
    {
        if (($records = IsolatedQaContactProvider::current()) !== null) {
            return $records;
        }

        return [
            self::row('council', 'CHS Student Council', 'conahssc.nasugbu@g.batstate-u.edu.ph', [['committee' => null, 'position' => 'General contact']]),
            self::row('balboa', 'Mr. Marwin Paul B. Balboa', 'balboamarwinpaul@gmail.com', [['committee' => null, 'position' => 'Adviser']]),
            self::row('pepino', 'Pepino, Carl Steven, Tengco', '24-79599@g.batstate-u.edu.ph', [['committee' => null, 'position' => 'President']]),
            self::row('villacrusis', 'Villacrusis, JC Zylene, Castillo', '24-71097@g.batstate-u.edu.ph', [
                ['committee' => null, 'position' => 'VP Internal Affairs'],
                ['committee' => 'chear', 'position' => 'Facilitating Officer'],
            ]),
            self::row('falces', 'Falces, Robbie Andrei, Del Valle', '23-74803@g.batstate-u.edu.ph', [['committee' => null, 'position' => 'VP External Affairs']]),
            self::row('de-ocampo', 'De Ocampo, Alliah Jeanne, Espiritu', '25-75744@g.batstate-u.edu.ph', [['committee' => 'cfim', 'position' => 'Finance Officer']]),
            self::row('sanchez', 'Sanchez, Riane Myles, Vivas', '25-71448@g.batstate-u.edu.ph', [['committee' => 'cfim', 'position' => 'Deputy Finance Officer']]),
            self::row('binauhan', 'Binauhan, Lhenjamin, Pangindian', '25-79132@g.batstate-u.edu.ph', [['committee' => 'cfim', 'position' => 'Auditor']]),
            self::row('panganiban', 'Panganiban, Reychelle Claire, Sobrevilla', '25-77674@g.batstate-u.edu.ph', [['committee' => 'cfim', 'position' => 'CFIM Head']]),
            self::row('tabiolo', 'Tabiolo, Jean Clouie, Mendoza', '24-76491@g.batstate-u.edu.ph', [['committee' => 'cfim', 'position' => 'CFIM Member']]),
            self::row('macalalad', 'Macalalad, Sairylle, Pedraza', '26-71826@g.batstate-u.edu.ph', [['committee' => 'cfim', 'position' => 'CFIM Member']]),
            self::row('banaag', 'Banaag, Precious, Macalindong', '26-72598@g.batstate-u.edu.ph', [['committee' => 'cfim', 'position' => 'CFIM Member']]),
            self::row('caponpon', 'Caponpon, Janher, Bartolome', '24-75731@g.batstate-u.edu.ph', [['committee' => 'chear', 'position' => 'CHEAR Head']]),
            self::row('bachillar', 'Bachillar, Carl David, Magsino', '26-75987@g.batstate-u.edu.ph', [['committee' => 'chear', 'position' => 'CHEAR Member']]),
            self::row('panaligan', 'Panaligan, Alliyah Carla, Busalla', '24-75723@g.batstate-u.edu.ph', [['committee' => 'chear', 'position' => 'CHEAR Member']]),
            self::row('ellao', 'Ellao, Florencio Cyner, Macalindong', '24-74333@g.batstate-u.edu.ph', [['committee' => 'chear', 'position' => 'CHEAR Member']]),
            self::row('balondo', 'Balondo, Lance Josef, Carumba', '24-73629@g.batstate-u.edu.ph', [['committee' => 'cads', 'position' => 'Secretary General / Facilitating Officer']]),
            self::row('emam', 'Emam, Rania, Maruhom', '25-70541@g.batstate-u.edu.ph', [['committee' => 'cads', 'position' => 'Deputy Secretary']]),
            self::row('grino', 'Griño, Alliah Mie, Abiado', '25-79900@g.batstate-u.edu.ph', [['committee' => 'cads', 'position' => 'CADS Head']]),
            self::row('dabu', 'Dabu, Latria-Nicole, Landicho', '25-73280@g.bastate-u.edu.ph', [['committee' => 'cads', 'position' => 'CADS Member']], 'needs_confirmation', 'The supplied directory uses g.bastate-u.edu.ph. Confirm before enabling delivery.'),
            self::row('pantoja', 'Pantoja, Rhain Huone, Diaz', '26-70155@g.batstate-u.edu.ph', [['committee' => 'cads', 'position' => 'CADS Member']]),
            self::row('mendoza', 'Mendoza, Krizel Ann, Miranda', '26-77022@g.batstate-u.edu.ph', [['committee' => 'cads', 'position' => 'CADS Member']]),
        ];
    }

    public static function sync(): void
    {
        $rows = array_map(fn (array $contact): array => [
            'key' => $contact['key'],
            'name' => $contact['name'],
            'email' => $contact['email'],
            'status' => $contact['status'],
            'verification_note' => $contact['verification_note'],
            'assignments' => json_encode($contact['assignments'], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ], self::authoritative());

        DB::table('council_contacts')->upsert(
            $rows,
            ['key'],
            ['name', 'email', 'status', 'verification_note', 'assignments', 'updated_at'],
        );
        self::forgetContentCaches();
    }

    public static function syncCmsRoles(): void
    {
        $roleUpdates = [
            'Pepino, Carl Steven, Tengco' => 'President',
            'Villacrusis, JC Zylene, Castillo' => 'VP Internal Affairs',
            'Falces, Robbie Andrei, Del Valle' => 'VP External Affairs',
        ];
        $committeeUpdates = [
            'Villacrusis, JC Zylene, Castillo' => 'Facilitating Officer',
            'Balondo, Lance Josef, Carumba' => 'Secretary General / Facilitating Officer',
        ];

        DB::transaction(function () use ($roleUpdates, $committeeUpdates): void {
            $leaders = SiteContent::query()->where('key', UimContent::KEY_LEADERS)->first();
            if ($leaders) {
                foreach (['draft', 'published'] as $column) {
                    $data = $leaders->{$column};
                    if (! is_array($data)) {
                        continue;
                    }
                    foreach ($data as $index => $leader) {
                        if (isset($roleUpdates[$leader['name'] ?? ''])) {
                            $data[$index]['role'] = $roleUpdates[$leader['name']];
                        }
                    }
                    $leaders->{$column} = $data;
                }
                $leaders->save();
            }

            $committees = SiteContent::query()->where('key', UimContent::KEY_COMMITTEES)->first();
            if (! $committees) {
                return;
            }
            foreach (['draft', 'published'] as $column) {
                $data = $committees->{$column};
                if (! is_array($data)) {
                    continue;
                }
                foreach ($data as $committeeIndex => $committee) {
                    foreach ($committee['members'] ?? [] as $memberIndex => $member) {
                        if (isset($committeeUpdates[$member['name'] ?? ''])) {
                            $data[$committeeIndex]['members'][$memberIndex]['position'] = $committeeUpdates[$member['name']];
                        }
                    }
                }
                $committees->{$column} = $data;
            }
            $committees->save();
        });
        self::forgetContentCaches();
    }

    /** @return array<string, int> */
    public static function idsByName(): array
    {
        return CouncilContact::query()->pluck('id', 'name')->all();
    }

    /** @return array<string, int> */
    public static function idsByKey(): array
    {
        return CouncilContact::query()->pluck('id', 'key')->all();
    }

    public static function keyForName(?string $name): ?string
    {
        $contact = collect(self::authoritative())->firstWhere('name', $name);

        return $contact['key'] ?? null;
    }

    public static function attachRecipientIds(array $payload): array
    {
        try {
            $ids = self::idsByKey();
        } catch (\Throwable) {
            return $payload;
        }

        if (isset($payload['council']['shortName'])) {
            $payload['council']['contact_id'] = $ids[$payload['council']['contact_key'] ?? 'council'] ?? null;
        }

        foreach ($payload['leaders'] ?? [] as $index => $leader) {
            $contactKey = $leader['contact_key'] ?? self::keyForName($leader['name'] ?? null);
            if ($contactKey) {
                $payload['leaders'][$index]['contact_key'] = $contactKey;
                $payload['leaders'][$index]['contact_id'] = $ids[$contactKey] ?? null;
            }
        }

        foreach ($payload['committees'] ?? [] as $committeeIndex => $committee) {
            $headKey = $committee['head']['contact_key'] ?? self::keyForName($committee['head']['name'] ?? null);
            if ($headKey) {
                $payload['committees'][$committeeIndex]['head']['contact_key'] = $headKey;
                $payload['committees'][$committeeIndex]['head']['contact_id'] = $ids[$headKey] ?? null;
            }
            foreach ($committee['members'] ?? [] as $memberIndex => $member) {
                $contactKey = $member['contact_key'] ?? self::keyForName($member['name'] ?? null);
                if ($contactKey) {
                    $payload['committees'][$committeeIndex]['members'][$memberIndex]['contact_key'] = $contactKey;
                    $payload['committees'][$committeeIndex]['members'][$memberIndex]['contact_id'] = $ids[$contactKey] ?? null;
                }
            }
        }

        return $payload;
    }

    private static function row(string $key, string $name, string $email, array $assignments, string $status = 'verified', ?string $verificationNote = null): array
    {
        return [
            'key' => $key,
            'name' => $name,
            'email' => $email,
            'status' => $status,
            'verification_note' => $verificationNote,
            'assignments' => $assignments,
        ];
    }

    private static function forgetContentCaches(): void
    {
        Cache::forget('uim.published-payload');
        Cache::forget('uim.known-committee-ids');
        foreach (UimContent::keys() as $key => $label) {
            Cache::forget('uim.published.'.$key);
            Cache::forget('uim.draft.'.$key);
        }
    }
}
