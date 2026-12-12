<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\ReviewService;
use Illuminate\Database\Seeder;

/**
 * Demo data created through the real services (cart -> order -> delivery -> review),
 * so it also acts as a smoke test of the order flow.
 */
class DemoSeeder extends Seeder
{
    public function run(CartService $cart, OrderService $orders, ReviewService $reviews): void
    {
        $admin = User::where('role', UserRole::Admin)->firstOrFail();

        $customers = [
            ['Priya Ramesh', 'customer@mathi.test', '9876500002', 'Coimbatore', 'Coimbatore', '641001'],
            ['Karthik Sundaram', 'karthik@mathi.test', '9876500003', 'Madurai', 'Madurai', '625001'],
        ];

        $script = [
            // [customer index, [slug => qty], final status, review [rating, title, comment]]
            [0, ['multi-mix-health-mix' => 2, 'varagu-pongal-mix' => 1], OrderStatus::Delivered, [5, 'Great for my kids', 'My children love this health mix every morning. Tastes homemade!']],
            [1, ['karuppu-kavuni-kanji-mix' => 1, 'ulundhu-kali-mix' => 2], OrderStatus::Delivered, [4, 'Authentic taste', 'Just like my grandmother used to make. Packing could be better.']],
            [1, ['multi-mix-health-mix' => 1], OrderStatus::Delivered, [5, 'Healthy and tasty', 'Very good quality, fresh and aromatic.']],
            [0, ['thooyamalli-thinai-dosa-mix' => 2], OrderStatus::Shipped, null],
            [1, ['rathasali-rice-puttu-flour' => 1], OrderStatus::Pending, null],
        ];

        foreach ($customers as [$name, $email, $phone, $city, $district, $pin]) {
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $name, 'phone' => $phone, 'password' => 'Customer@123', 'role' => UserRole::Customer,
            ]);
            if (! $user->addresses()->exists()) {
                $user->addresses()->create([
                    'name' => $name, 'phone' => $phone, 'line1' => '12, Gandhi Street', 'city' => $city,
                    'district' => $district, 'state' => 'Tamil Nadu', 'pincode' => $pin, 'is_default' => true,
                ]);
            }
        }

        if (User::where('email', 'customer@mathi.test')->first()->orders()->exists()) {
            return; // already seeded
        }

        foreach ($script as [$ci, $lines, $status, $review]) {
            $user = User::where('email', $customers[$ci][1])->first();
            foreach ($lines as $slug => $qty) {
                $variant = Product::where('slug', $slug)->firstOrFail()->variants()->first();
                $cart->add($user, $variant->id, $qty);
            }
            [$order] = $orders->place($user, $user->addresses()->first(), PaymentMethod::Cod);

            foreach ([OrderStatus::Confirmed, OrderStatus::Packed, OrderStatus::Shipped, OrderStatus::Delivered] as $step) {
                if ($order->status === $status) {
                    break;
                }
                $order = $orders->changeStatus($order, $step, $admin);
            }

            if ($review) {
                $product = Product::where('slug', array_key_first($lines))->first();
                $reviews->save($user, $product, ['rating' => $review[0], 'title' => $review[1], 'comment' => $review[2]]);
            }
        }
    }
}
