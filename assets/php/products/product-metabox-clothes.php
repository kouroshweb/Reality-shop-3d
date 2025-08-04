<?php
// افزودن متاباکس جدید برای شرت‌کد لباس
add_action('add_meta_boxes', 'reality_shop_add_clothes_shortcode_metabox');
function reality_shop_add_clothes_shortcode_metabox() {
    add_meta_box(
        'reality_shop_clothes_shortcode_metabox',
        esc_html__('Reality Shop Clothes Shortcode', 'reality-shop-3d'),
        'reality_shop_clothes_shortcode_metabox_callback',
        'product',
        'side',
        'default'
    );
}

// تابع نمایش محتوای متاباکس لباس
function reality_shop_clothes_shortcode_metabox_callback($post) {
    // nonce برای امنیت
    wp_nonce_field('reality_shop_save_clothes_shortcode_nonce', 'reality_shop_clothes_nonce');

    // مقدار قبلی (اگه باشه)
    $clothes_shortcode = get_post_meta($post->ID, '_reality_shop_clothes_shortcode', true);

    // فیلد ورودی
    echo '<label for="reality_shop_clothes_shortcode">' . esc_html__('Enter Clothes Shortcode:', 'reality-shop-3d') . '</label>';
    echo '<input type="text" id="reality_shop_clothes_shortcode" name="reality_shop_clothes_shortcode" value="' . esc_attr($clothes_shortcode) . '" style="width: 100%; margin-top: 5px;" placeholder="[reality_clothes id=...]" />';
    echo '<p class="description">' . esc_html__('Enter the shortcode for the Clothes file you want to associate with this product.', 'reality-shop-3d') . '</p>';
}

// ذخیره مقدار متاباکس لباس
add_action('save_post', 'reality_shop_save_clothes_shortcode_metabox');
function reality_shop_save_clothes_shortcode_metabox($post_id) {
    if (get_post_type($post_id) !== 'product') {
        return;
    }

    if (!isset($_POST['reality_shop_clothes_nonce']) || !wp_verify_nonce($_POST['reality_shop_clothes_nonce'], 'reality_shop_save_clothes_shortcode_nonce')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    if (isset($_POST['reality_shop_clothes_shortcode'])) {
        update_post_meta($post_id, '_reality_shop_clothes_shortcode', sanitize_text_field($_POST['reality_shop_clothes_shortcode']));
    }
}
