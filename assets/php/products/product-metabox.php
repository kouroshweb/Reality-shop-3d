<?php
// افزودن متاباکس سفارشی به صفحه ویرایش محصولات
add_action('add_meta_boxes', 'reality_shop_add_shortcode_metabox');
function reality_shop_add_shortcode_metabox() {
    add_meta_box(
        'reality_shop_shortcode_metabox',
        esc_html__('Reality Shop 3D Shortcode', 'reality-shop-3d'),
        'reality_shop_shortcode_metabox_callback',
        'product',
        'side',
        'default'
    );
}

// تابع نمایش محتوای متاباکس
function reality_shop_shortcode_metabox_callback($post) {
    // تولید nonce برای امنیت
    wp_nonce_field('reality_shop_save_shortcode_nonce', 'reality_shop_nonce');

    // دریافت مقدار ذخیره‌شده (اگر وجود دارد)
    $shortcode = get_post_meta($post->ID, '_reality_shop_shortcode', true);

    // نمایش فیلد ورودی
    echo '<label for="reality_shop_shortcode">' . esc_html__('Enter GLB Shortcode:', 'reality-shop-3d') . '</label>';
    echo '<input type="text" id="reality_shop_shortcode" name="reality_shop_shortcode" value="' . esc_attr($shortcode) . '" style="width: 100%; margin-top: 5px;" placeholder="[reality_3d id=...]" />';
    echo '<p class="description">' . esc_html__('Enter the shortcode for the GLB file you want to associate with this product.', 'reality-shop-3d') . '</p>';
}

// ذخیره مقدار واردشده در متاباکس
add_action('save_post', 'reality_shop_save_shortcode_metabox');
function reality_shop_save_shortcode_metabox($post_id) {
    // بررسی نوع پست و قابلیت ذخیره
    if (get_post_type($post_id) !== 'product') {
        return;
    }

    // بررسی nonce برای امنیت
    if (!isset($_POST['reality_shop_nonce']) || !wp_verify_nonce($_POST['reality_shop_nonce'], 'reality_shop_save_shortcode_nonce')) {
        return;
    }

    // جلوگیری از ذخیره‌سازی خودکار
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    // بررسی دسترسی کاربر برای ویرایش پست
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    // ذخیره مقدار واردشده در متای محصول
    if (isset($_POST['reality_shop_shortcode'])) {
        update_post_meta($post_id, '_reality_shop_shortcode', sanitize_text_field($_POST['reality_shop_shortcode']));
    }
}