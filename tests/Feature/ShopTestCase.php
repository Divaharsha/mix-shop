<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

abstract class ShopTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        // most tests cover the fee logic (₹50, free above ₹499); "based on location" mode is tested on its own
        app(\App\Services\SettingService::class)->update(['shipping_fees_enabled' => true]);
    }

    protected function customer(array $attrs = []): User
    {
        static $n = 0;
        $n++;

        return User::create($attrs + [
            'name' => "Test Customer $n",
            'email' => "c$n@example.com",
            'phone' => '98765'.str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'password' => 'Secret123',
            'role' => UserRole::Customer,
        ]);
    }

    protected function admin(): User
    {
        return User::create([
            'name' => 'Admin', 'email' => 'admin@example.com', 'phone' => '9000000001',
            'password' => 'Secret123', 'role' => UserRole::Admin,
        ]);
    }

    protected function actingAsUser(User $user): static
    {
        Sanctum::actingAs($user);

        return $this;
    }

    protected function addressFor(User $user): Address
    {
        return $user->addresses()->create([
            'name' => $user->name, 'phone' => '9876543210', 'line1' => '12 Gandhi Street',
            'city' => 'Madurai', 'district' => 'Madurai', 'state' => 'Tamil Nadu', 'pincode' => '625001', 'is_default' => true,
        ]);
    }

    protected function variant(string $slug = 'multi-mix-health-mix'): ProductVariant
    {
        return Product::where('slug', $slug)->firstOrFail()->variants()->first();
    }
}
