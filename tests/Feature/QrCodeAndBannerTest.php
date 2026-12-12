<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use chillerlan\QRCode\QRCode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class QrCodeAndBannerTest extends ShopTestCase
{
    public function test_every_product_gets_a_unique_qr_token_when_created(): void
    {
        $tokens = Product::withTrashed()->pluck('qr_token');
        $this->assertNotContains(null, $tokens->all());
        $this->assertSame($tokens->count(), $tokens->unique()->count());

        $this->actingAsUser($this->admin())->postJson('/api/admin/products', [
            'category_id' => Category::first()->id,
            'name' => ['en' => 'Ragi Malt', 'ta' => 'கேழ்வரகு மால்ட்'],
            'variants' => [['label' => '250 g', 'sku' => 'MTH-RAGI-250G', 'price' => 90, 'stock' => 5]],
        ])->assertCreated()
            ->assertJsonPath('data.qr_url', Product::where('slug', 'ragi-malt')->first()->qrUrl());

        // The QR always encodes the configured site address, whatever host the admin uses.
        config(['app.url' => 'https://mathi.example/']);
        $this->assertSame('https://mathi.example/q/'.Product::first()->qr_token, Product::first()->qrUrl());

        $this->assertMatchesRegularExpression('/^[a-z2-9]{8}$/', Product::where('slug', 'ragi-malt')->value('qr_token'));
    }

    public function test_qr_link_redirects_to_the_current_product_page(): void
    {
        $product = Product::where('slug', 'multi-mix-health-mix')->first();

        $this->get('/q/'.$product->qr_token)->assertRedirect('/product/multi-mix-health-mix?ref=qr');
        $this->get('/q/'.strtoupper($product->qr_token))->assertRedirect('/product/multi-mix-health-mix?ref=qr');

        // Renaming the product (new slug) keeps the printed QR working.
        $product->update(['slug' => 'mathi-multi-mix']);
        $this->get('/q/'.$product->qr_token)->assertRedirect('/product/mathi-multi-mix?ref=qr');

        // Hidden or discontinued products still open their details page (old packs keep working).
        $product->update(['is_active' => false]);
        $this->get('/q/'.$product->qr_token)->assertRedirect('/product/mathi-multi-mix?ref=qr');
        $product->update(['is_active' => true]);
        $product->delete();
        $this->get('/q/'.$product->qr_token)->assertRedirect('/product/mathi-multi-mix?ref=qr');

        // Unknown codes land on the shop.
        $this->get('/q/zzzzzzzz')->assertRedirect('/shop?ref=qr');
    }

    public function test_hidden_product_details_are_shown_but_cannot_be_ordered(): void
    {
        $this->getJson('/api/products/multi-mix-health-mix')->assertOk()->assertJsonPath('available', true);

        $product = Product::where('slug', 'multi-mix-health-mix')->first();
        $product->update(['is_active' => false]);

        $this->getJson('/api/products/multi-mix-health-mix')
            ->assertOk()
            ->assertJsonPath('available', false)
            ->assertJsonPath('data.slug', 'multi-mix-health-mix')
            ->assertJsonPath('can_review', false);
        $this->getJson('/api/products/multi-mix-health-mix/reviews')->assertOk();

        // Still not purchasable, and not listed in the shop.
        $this->actingAsUser($this->customer())
            ->postJson('/api/cart', ['variant_id' => $product->variants()->first()->id, 'quantity' => 1])
            ->assertUnprocessable();
        $this->assertNotContains('multi-mix-health-mix', collect($this->getJson('/api/products?per_page=48')->json('data'))->pluck('slug'));

        $product->delete();
        $this->getJson('/api/products/multi-mix-health-mix')->assertOk()->assertJsonPath('available', false);
        $this->getJson('/api/products/no-such-product')->assertNotFound();
    }

    public function test_admin_downloads_a_scannable_qr_in_png_and_svg(): void
    {
        $product = Product::where('slug', 'barley-kanji-mix')->first();
        $this->actingAsUser($this->admin());

        $png = $this->get("/api/admin/products/{$product->id}/qr?format=png")
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', 'attachment; filename="mathi-qr-barley-kanji-mix.png"');

        // Decode the generated image: it must contain the product's permanent link.
        $this->assertSame($product->qrUrl(), (string) (new QRCode)->readFromBlob($png->getContent()));

        $svg = $this->get("/api/admin/products/{$product->id}/qr")->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringContainsString('<svg', $svg->getContent());

        $this->getJson("/api/admin/products/{$product->id}/qr?format=gif")->assertJsonValidationErrors('format');
    }

    public function test_qr_details_are_admin_only(): void
    {
        $product = Product::first();

        $this->getJson('/api/products/'.$product->slug)->assertOk()->assertJsonMissingPath('data.qr_token');

        $this->actingAsUser($this->customer())
            ->get("/api/admin/products/{$product->id}/qr", ['Accept' => 'application/json'])
            ->assertForbidden();
    }

    public function test_admin_uploads_and_removes_the_home_banner_photo(): void
    {
        Storage::fake('public');
        $this->actingAsUser($this->admin());

        $this->postJson('/api/admin/settings/hero-image', ['image' => UploadedFile::fake()->image('tiny.jpg', 100, 100)])
            ->assertJsonValidationErrors('image');

        $path = $this->postJson('/api/admin/settings/hero-image', ['image' => UploadedFile::fake()->image('nammalvar.jpg', 600, 800)])
            ->assertOk()->json('data.hero_image');
        Storage::disk('public')->assertExists($path);
        $this->assertStringEndsWith($path, $this->getJson('/api/settings')->json('data.hero_image_url'));

        $this->deleteJson('/api/admin/settings/hero-image')->assertOk();
        Storage::disk('public')->assertMissing($path);
        $this->assertNull($this->getJson('/api/settings')->json('data.hero_image_url'));
    }
}
