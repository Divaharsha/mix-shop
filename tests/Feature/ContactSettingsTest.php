<?php

namespace Tests\Feature;

class ContactSettingsTest extends ShopTestCase
{
    public function test_admin_saves_phones_whatsapp_and_social_links(): void
    {
        $this->actingAsUser($this->admin());

        $this->putJson('/api/admin/settings', [
            'store_phone_2' => ' +91 98765 43210 ',
            'whatsapp_number' => '98765 43210',
            'social_instagram' => 'instagram.com/mathi',
            'social_youtube' => 'https://www.youtube.com/@mathi',
            'social_facebook' => '',
        ])->assertOk()
            ->assertJsonPath('data.store_phone_2', '+91 98765 43210')
            ->assertJsonPath('data.whatsapp_number', '919876543210')
            ->assertJsonPath('data.social_instagram', 'https://instagram.com/mathi')
            ->assertJsonPath('data.social_youtube', 'https://www.youtube.com/@mathi')
            ->assertJsonPath('data.social_facebook', '');

        $this->getJson('/api/settings')
            ->assertJsonPath('data.whatsapp_number', '919876543210')
            ->assertJsonPath('data.social_instagram', 'https://instagram.com/mathi')
            ->assertJsonPath('data.social_linkedin', '');
    }

    public function test_wrong_site_or_bad_numbers_are_rejected(): void
    {
        $this->actingAsUser($this->admin());

        $this->putJson('/api/admin/settings', [
            'social_instagram' => 'https://evil.example/instagram.com',
            'social_x' => 'javascript:alert(1)',
            'whatsapp_number' => '12345',
            'store_phone_2' => 'call me',
        ])->assertJsonValidationErrors(['social_instagram', 'social_x', 'whatsapp_number', 'store_phone_2']);
    }
}
