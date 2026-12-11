<?php

namespace Tests\Feature;

use Tests\TestCase;

/** The public/storage link is committed and relative, so uploads show on any host (Railway mounts the volume at storage/app). */
class PublicStorageLinkTest extends TestCase
{
    public function test_public_storage_is_a_relative_link_to_storage_app_public(): void
    {
        $link = public_path('storage');

        $this->assertTrue(is_link($link));
        $this->assertSame('../storage/app/public', readlink($link));
        $this->assertStringNotContainsString('/public/storage', file_get_contents(base_path('.gitignore')));
    }
}
