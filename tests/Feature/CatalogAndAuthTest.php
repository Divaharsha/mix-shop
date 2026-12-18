<?php

namespace Tests\Feature;

class CatalogAndAuthTest extends ShopTestCase
{
    public function test_catalog_lists_only_active_products(): void
    {
        $this->getJson('/api/products?per_page=48')
            ->assertOk()
            ->assertJsonPath('meta.total', 20) // 21 seeded, sunflower oil inactive
            ->assertJsonMissing(['slug' => 'wood-pressed-sunflower-oil']);
    }

    public function test_filter_by_category_and_search_in_tamil(): void
    {
        $this->getJson('/api/products?category=kanji-mix')->assertJsonPath('meta.total', 5);
        $this->getJson('/api/products?search='.urlencode('புட்டு'))->assertJsonPath('meta.total', 3);
        $this->getJson('/api/products?search=pongal')->assertJsonPath('meta.total', 5);
    }

    public function test_sort_by_price(): void
    {
        $first = $this->getJson('/api/products?sort=price_asc')->json('data.0.slug');
        $this->assertSame('red-rice-puttu-flour', $first); // ₹50
    }

    public function test_product_detail_contains_bilingual_content(): void
    {
        $this->getJson('/api/products/multi-mix-health-mix')
            ->assertOk()
            ->assertJsonPath('data.name.ta', 'மல்டி மிக்ஸ் சத்து மாவு')
            ->assertJsonCount(23, 'data.ingredients')
            ->assertJsonCount(2, 'data.variants')
            ->assertJsonPath('can_review', false);
    }

    public function test_register_validates_indian_mobile_and_password(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Priya', 'email' => 'bad-email', 'phone' => '12345',
            'password' => 'short', 'password_confirmation' => 'nope',
        ])->assertJsonValidationErrors(['email', 'phone', 'password']);

        $this->postJson('/api/auth/register', [
            'name' => 'Priya', 'email' => 'Priya@Example.com', 'phone' => '+91 98400 12345',
            'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ])->assertCreated()->assertJsonPath('user.phone', '9840012345')->assertJsonStructure(['token']);
    }

    public function test_register_email_is_optional_but_validated_when_given(): void
    {
        $base = ['name' => 'Kavi', 'password' => 'Secret123', 'password_confirmation' => 'Secret123'];

        // left blank: allowed, stored as NULL (two customers without email don't clash)
        $this->postJson('/api/auth/register', $base + ['email' => '', 'phone' => '9840011111'])->assertCreated()->assertJsonPath('user.email', null);
        $this->postJson('/api/auth/register', $base + ['phone' => '9840022222'])->assertCreated();

        // filled in: must be a real, unused address
        foreach (['kavi', 'kavi@', 'kavi@mail', 'kavi @mail.com'] as $bad) {
            $this->postJson('/api/auth/register', $base + ['email' => $bad, 'phone' => '9840033333'])->assertJsonValidationErrors('email');
        }
        $this->postJson('/api/auth/register', $base + ['email' => 'Kavi@Mail.com', 'phone' => '9840033333'])->assertCreated()->assertJsonPath('user.email', 'kavi@mail.com');
        $this->postJson('/api/auth/register', $base + ['email' => 'kavi@mail.com', 'phone' => '9840044444'])->assertJsonValidationErrors('email');
    }

    public function test_login_with_email_or_mobile(): void
    {
        $user = $this->customer(['phone' => '9840099999']);

        $this->postJson('/api/auth/login', ['login' => $user->email, 'password' => 'Secret123'])->assertOk();
        $this->postJson('/api/auth/login', ['login' => '98400 99999', 'password' => 'Secret123'])->assertOk();
        $this->postJson('/api/auth/login', ['login' => $user->email, 'password' => 'wrong'])->assertJsonValidationErrors('login');
    }

    public function test_disabled_customer_cannot_log_in(): void
    {
        $user = $this->customer(['is_active' => false]);

        $this->postJson('/api/auth/login', ['login' => $user->email, 'password' => 'Secret123'])
            ->assertJsonValidationErrors('login');
    }

    public function test_validation_messages_follow_selected_language(): void
    {
        $this->postJson('/api/auth/login', [], ['X-Locale' => 'ta'])
            ->assertJsonPath('errors.login.0', 'மின்னஞ்சல் / மொபைல் அவசியம்.');
        $this->postJson('/api/auth/login', [], ['X-Locale' => 'en'])
            ->assertJsonPath('errors.login.0', 'The email / mobile field is required.');
    }

    public function test_address_validation(): void
    {
        $this->actingAsUser($this->customer())
            ->postJson('/api/account/addresses', ['name' => 'A', 'phone' => '123', 'pincode' => '000001'])
            ->assertJsonValidationErrors(['name', 'phone', 'line1', 'city', 'district', 'pincode']);
    }
}
