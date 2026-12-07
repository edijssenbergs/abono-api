<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrivacyPageTest extends TestCase
{
    public function test_privacy_page_is_public(): void
    {
        $this->get('/privacy')
            ->assertStatus(200)
            ->assertSee('privātuma politika');
    }
}