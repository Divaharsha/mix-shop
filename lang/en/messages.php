<?php

return [
    'not_found' => 'The requested item was not found.',
    'auth' => [
        'failed' => 'Incorrect email/mobile number or password.',
        'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',
        'inactive' => 'Your account has been disabled. Please contact support.',
        'logged_out' => 'You have been logged out.',
        'admin_only' => 'Only administrators can access this area.',
    ],
    'cart' => [
        'added' => 'Added to cart.',
        'removed' => 'Removed from cart.',
        'empty' => 'Your cart is empty.',
        'unavailable' => 'This product is currently unavailable.',
        'out_of_stock' => 'Out of stock.',
        'only_left' => 'Only :count left in stock.',
        'max_qty' => 'You can buy at most :max of this item per order.',
        'stock_changed' => 'Stock for :name changed while you were checking out. Please review your cart.',
    ],
    'wishlist' => [
        'added' => 'Added to wishlist.',
        'removed' => 'Removed from wishlist.',
    ],
    'payment' => [
        'cod_disabled' => 'Cash on Delivery is currently unavailable.',
        'cod_limit' => 'Cash on Delivery is available for orders up to ₹:amount.',
        'upi_coming_soon' => 'UPI payments are coming soon.',
    ],
    'order' => [
        'placed' => 'Order placed successfully.',
        'cancelled' => 'Your order has been cancelled.',
        'cannot_cancel' => 'This order can no longer be cancelled.',
        'invalid_transition' => 'Order status cannot change from :from to :to.',
    ],
    'review' => [
        'saved' => 'Thank you! Your review has been saved.',
        'not_purchased' => 'You can review a product after it has been delivered to you.',
    ],
    'address' => [
        'saved' => 'Address saved.',
        'deleted' => 'Address deleted.',
        'limit' => 'You can save up to :max addresses.',
    ],
    'profile' => [
        'updated' => 'Profile updated.',
        'password_updated' => 'Password changed successfully.',
    ],
    'admin' => [
        'saved' => 'Saved successfully.',
        'deleted' => 'Deleted successfully.',
        'status_updated' => 'Order status updated.',
        'category_in_use' => 'This category has products. Move or delete them first.',
    ],
];
