<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Order;
use App\Payments\CodArea;
use App\Services\SettingService;

class CodAreaTest extends ShopTestCase
{
    /** Customer in Madurai 625001 (see ShopTestCase::addressFor) with ₹110 in the cart. */
    private function shopper(): Address
    {
        $user = $this->customer();
        $address = $this->addressFor($user);
        $this->actingAsUser($user)->postJson('/api/cart', ['variant_id' => $this->variant()->id, 'quantity' => 1])->assertOk();

        return $address;
    }

    private function codOption(?int $addressId): array
    {
        $methods = $this->getJson('/api/checkout/options'.($addressId ? "?address_id=$addressId" : ''))->assertOk()->json('payment_methods');

        return collect($methods)->firstWhere('method', 'cod');
    }

    public function test_cod_is_offered_everywhere_when_no_area_is_set(): void
    {
        $address = $this->shopper();
        $address->update(['pincode' => '600001', 'city' => 'Chennai', 'district' => 'Chennai']);

        $this->assertTrue($this->codOption($address->id)['available']);
        $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'cod'])->assertCreated();
    }

    public function test_cod_only_inside_the_local_area(): void
    {
        app(SettingService::class)->update(['cod_areas' => '625*, Sivaganga']);
        $address = $this->shopper();

        // Madurai 625001 matches the 625 prefix.
        $this->assertTrue($this->codOption($address->id)['available']);

        // Chennai is couriered: COD hidden with a reason, and refused if posted anyway.
        $address->update(['pincode' => '600001', 'city' => 'Chennai', 'district' => 'Chennai']);
        $cod = $this->codOption($address->id);
        $this->assertFalse($cod['available']);
        $this->assertSame(__('messages.payment.cod_area'), $cod['reason']);
        $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'cod'])
            ->assertJsonValidationErrors(['payment_method' => __('messages.payment.cod_area')]);
        $this->assertSame(0, Order::count());

        // Matched by district name too (case-insensitive), whatever the pincode.
        $address->update(['pincode' => '630561', 'city' => 'Karaikudi', 'district' => 'sivaganga']);
        $this->assertTrue($this->codOption($address->id)['available']);
        $this->postJson('/api/checkout', ['address_id' => $address->id, 'payment_method' => 'cod'])->assertCreated();
    }

    public function test_options_without_address_and_with_someone_elses_address(): void
    {
        app(SettingService::class)->update(['cod_areas' => '600001']);
        $this->shopper();
        $other = $this->addressFor($this->customer());

        // No (or a foreign) address: shown as available; the real check happens on the chosen address and at checkout.
        $this->assertTrue($this->codOption(null)['available']);
        $this->assertTrue($this->codOption($other->id)['available']);
    }

    public function test_admin_saves_a_normalised_area_list_and_bad_entries_are_rejected(): void
    {
        $this->actingAsUser($this->admin());

        $this->putJson('/api/admin/settings', ['cod_areas' => "625001, 7, @home"])
            ->assertJsonValidationErrors('cod_areas');

        $this->putJson('/api/admin/settings', ['cod_areas' => " 625001 ,\n626*;  Madurai \nmadurai, Virudhunagar "])
            ->assertOk()
            ->assertJsonPath('data.cod_areas', '625001, 626*, Madurai, Virudhunagar');

        $this->getJson('/api/settings')->assertJsonPath('data.cod_areas', '625001, 626*, Madurai, Virudhunagar');

        $this->putJson('/api/admin/settings', ['cod_areas' => ''])->assertOk()->assertJsonPath('data.cod_areas', '');
    }

    public function test_area_rules(): void
    {
        $at = fn (string $pin, string $city = 'X', string $district = 'Y') => new Address(['pincode' => $pin, 'city' => $city, 'district' => $district]);
        $area = CodArea::parse('625001, 626, Theni');

        $this->assertTrue($area->isRestricted());
        $this->assertTrue($area->covers($at('625001')));
        $this->assertFalse($area->covers($at('625002')));
        $this->assertTrue($area->covers($at('626123')));
        $this->assertTrue($area->covers($at('600001', 'Theni')));
        $this->assertTrue($area->covers($at('600001', 'X', '  THENI ')));
        $this->assertFalse($area->covers($at('600001', 'Chennai', 'Chennai')));
        $this->assertFalse(CodArea::parse('')->isRestricted());
        $this->assertTrue(CodArea::parse('')->covers($at('110001')));
        $this->assertSame(['7', '@home'], CodArea::invalidEntries('625001, 7, @home, Tiruchirappalli'));
    }
}
