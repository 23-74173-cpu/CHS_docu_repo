<?php

namespace Tests\Unit;

use App\Support\QaStoragePath;
use PHPUnit\Framework\TestCase;

class QaStoragePathTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/uim-qa-storage-'.bin2hex(random_bytes(8));
        mkdir($this->root, 0700);
    }

    protected function tearDown(): void
    {
        $storage = $this->root.'/browser-storage';
        if (is_link($storage)) {
            unlink($storage);
        } elseif (is_dir($storage)) {
            rmdir($storage);
        }

        if (is_dir($this->root.'/outside')) {
            @rmdir($this->root.'/outside');
        }

        if (is_dir($this->root)) {
            rmdir($this->root);
        }

        parent::tearDown();
    }

    public function test_accepts_only_private_browser_storage_under_private_qa_root(): void
    {
        $storage = $this->root.'/browser-storage';
        mkdir($storage, 0700);

        $this->assertTrue(QaStoragePath::isPrivateChild($storage, $this->root, 'browser-storage'));
        $this->assertFalse(QaStoragePath::isPrivateChild($storage, $this->root, 'browser-write-storage'));
        $this->assertFalse(QaStoragePath::isPrivateChild($this->root.'/outside', $this->root, 'browser-storage'));
    }

    public function test_rejects_symlinked_storage_and_non_private_modes(): void
    {
        $outside = $this->root.'/outside';
        mkdir($outside, 0700);
        symlink($outside, $this->root.'/browser-storage');

        $this->assertFalse(QaStoragePath::isPrivateChild($this->root.'/browser-storage', $this->root, 'browser-storage'));

        unlink($this->root.'/browser-storage');
        mkdir($this->root.'/browser-storage', 0700);
        chmod($this->root.'/browser-storage', 0755);

        $this->assertFalse(QaStoragePath::isPrivateChild($this->root.'/browser-storage', $this->root, 'browser-storage'));
    }
}
