<?php

return [
    'validation_failed' => 'Please fix the highlighted fields.',
    'session_expired' => 'Your session expired. Please sign in again.',
    'forbidden' => 'You do not have permission to perform this action.',
    'not_found' => 'The requested item could not be found.',
    'too_many_requests' => 'Too many requests. Please wait a moment and try again.',
    'server_error' => 'Something went wrong. Please try again.',

    'shop_required' => 'Your shop must be verified by admin before adding listings.',
    'shop_profile_required' => 'Shop profile required.',

    'listing' => [
        'created' => ':name added to your store.',
        'saved_draft' => ':name saved as a draft.',
        'updated' => 'Price updated to ₹:price.',
        'published' => ':name is now live at ₹:price.',
        'stock_confirmed' => 'Stock confirmed for :name.',
        'deleted' => ':name removed from your store.',
        'price_required_or_draft' => 'Enter a valid price greater than 0, or save as a draft.',
        'barcode_settings_immediate' => 'Barcode setting updated: enter product price while scanning.',
        'barcode_settings_later' => 'Barcode setting updated: scanned products will be saved as drafts to price later.',
    ],

    'shop' => [
        'created' => 'Shop created and submitted for admin verification.',
        'updated' => 'Shop profile updated.',
        'notifications_read' => 'All notifications marked as read.',
    ],

    'upload' => [
        'queued' => 'CSV/Excel upload queued for processing.',
    ],

    'ad' => [
        'created' => 'Your store ad is now live.',
        'toggled_on' => 'Ad activated.',
        'toggled_off' => 'Ad paused.',
        'deleted' => 'Ad removed.',
        'profile_required' => 'Complete your shop profile before creating an ad.',
    ],

    'order' => [
        'status_updated' => 'Order #:number updated to :status.',
        'rejected' => 'Order #:number rejected.',
        'new_received' => 'New order received! Check Orders to confirm.',
    ],

    'subscribe' => [
        'activated' => 'Subscription activated. Competitor prices are now unlocked.',
        'cancelled' => 'Price comparison subscription cancelled.',
        'shop_required' => 'Create your shop profile first before subscribing.',
    ],

    'admin' => [
        'shop_approved' => ':name approved and is now live.',
        'shop_rejected' => ':name rejected.',
        'shop_toggled_on' => ':name activated.',
        'shop_toggled_off' => ':name deactivated.',
        'category_created' => 'Category ":name" added.',
        'category_deleted' => 'Category ":name" deleted.',
        'brand_created' => 'Brand ":name" added.',
        'brand_deleted' => 'Brand ":name" deleted.',
        'product_created' => 'Product ":name" added to catalogue.',
        'product_updated' => 'Product ":name" updated.',
        'product_verified' => 'Product ":name" verified.',
        'product_merged' => 'Duplicate product merged and removed.',
        'product_deleted' => 'Product ":name" deleted.',
        'user_toggled_on' => ':name activated.',
        'user_toggled_off' => ':name deactivated.',
        'user_deleted' => 'User ":name" deleted.',
        'banner_created' => 'Banner added.',
        'banner_toggled' => 'Banner status updated.',
        'banner_deleted' => 'Banner deleted.',
        'ad_created' => 'Sponsored ad added.',
        'ad_toggled' => 'Ad status updated.',
        'ad_deleted' => 'Ad deleted.',
        'utm_created' => 'UTM link ":name" created.',
        'utm_toggled' => 'UTM link status updated.',
        'utm_deleted' => 'UTM link deleted.',
    ],

    'validation' => [
        'name_required' => 'Enter a product name.',
        'price_numeric' => 'Enter a valid price.',
        'price_min' => 'Enter a price of 0 or more.',
        'price_gt_zero' => 'Enter a price greater than 0.',
        'stock_integer' => 'Enter a whole number for stock quantity.',
        'stock_min' => 'Enter a stock quantity of 0 or more.',
        'product_exists' => 'Select a valid product from the catalogue.',
        'image_valid' => 'Upload a valid JPG, PNG, or WebP image under 4 MB.',
        'barcode_mode' => 'Choose either immediate pricing or save as draft.',
        'shop_name_required' => 'Enter your shop name.',
        'shop_phone_required' => 'Enter a contact phone number for your shop.',
        'shop_address_required' => 'Enter your shop street address.',
        'shop_city_required' => 'Enter your city.',
        'shop_coords_valid' => 'Select a valid GPS location on the map.',
        'ad_title_required' => 'Enter a headline for your ad.',
        'ad_end_date' => 'End date must be on or after the start date.',
        'upload_file_required' => 'Choose a CSV or Excel file to upload.',
        'upload_file_valid' => 'Upload a valid .csv, .xlsx, or .xls file under 10 MB.',
    ],
];
