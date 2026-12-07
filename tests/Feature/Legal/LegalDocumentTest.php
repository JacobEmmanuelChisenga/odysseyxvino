<?php

namespace Tests\Feature\Legal;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_fetch_legal_summary_and_documents(): void
    {
        $this->getJson('/api/v1/legal')
            ->assertOk()
            ->assertJsonStructure(['legal' => ['terms_version', 'privacy_version', 'app_name']]);

        $this->getJson('/api/v1/legal/terms')
            ->assertOk()
            ->assertJsonPath('document.document', 'terms')
            ->assertJsonStructure(['document' => ['title', 'content', 'version']]);

        $this->getJson('/api/v1/legal/privacy')
            ->assertOk()
            ->assertJsonPath('document.document', 'privacy');
    }
}