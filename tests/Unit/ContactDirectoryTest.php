<?php

namespace Tests\Unit;

use App\Services\ContactDirectory;
use PHPUnit\Framework\TestCase;

class ContactDirectoryTest extends TestCase
{
    public function test_authoritative_directory_has_one_record_for_duplicate_appearances(): void
    {
        $contacts = ContactDirectory::authoritative();

        $this->assertCount(22, $contacts);
        $villacrusis = collect($contacts)->firstWhere('key', 'villacrusis');
        $this->assertCount(2, $villacrusis['assignments']);
        $this->assertSame('needs_confirmation', collect($contacts)->firstWhere('key', 'dabu')['status']);
        $this->assertSame('25-73280@g.bastate-u.edu.ph', collect($contacts)->firstWhere('key', 'dabu')['email']);
    }
}
