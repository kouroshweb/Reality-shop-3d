<?php
// افزودن متاباکس جدید برای شرت‌کد عینک  png
add_action('add_meta_boxes', 'reality_shop_add_glasses_png_shortcode_metabox');
function reality_shop_add_glasses_png_shortcode_metabox() {
    add_meta_box(
        'reality_shop_glasses_png_shortcode_metabox',
        esc_html__('Reality Shop Glasss Png Shortcode', 'reality-shop-3d'),
        'reality_shop_glasses_png_shortcode_metabox_callback',
        'product',
        'side',
        'default'
    );
}

// تابع نمایش محتوای متاباکس لنز
function reality_shop_glasses_png_shortcode_metabox_callback($post) {
    // nonce برای امنیت
    wp_nonce_field('reality_shop_save_glasses_png_shortcode_nonce', 'reality_shop_glasses_png_nonce');

    // مقدار قبلی (اگه باشه)
    $lens_shortcode = get_post_meta($post->ID, '_reality_shop_glasses_png_shortcode', true);

    // فیلد ورودی
    echo '<label for="reality_shop_glasses_png_shortcode">' . esc_html__('Enter glasses png Shortcode:', 'reality-shop-3d') . '</label>';
    echo '<input type="text" id="reality_shop_glasses_png_shortcode" name="reality_shop_glasses_png_shortcode" value="' . esc_attr($lens_shortcode) . '" style="width: 100%; margin-top: 5px;" placeholder="[reality_glasses_png id=...]" />';
    echo '<p class="description">' . esc_html__('Enter the shortcode for the glasses png file you want to associate with this product.', 'reality-shop-3d') . '</p>';
}

// ذخیره مقدار متاباکس لنز
add_action('save_post', 'reality_shop_save_glasses_png_shortcode_metabox');
function reality_shop_save_glasses_png_shortcode_metabox($post_id) {
    if (get_post_type($post_id) !== 'product') {
        return;
    }

    if (!isset($_POST['reality_shop_glasses_png_nonce']) || !wp_verify_nonce($_POST['reality_shop_glasses_png_nonce'], 'reality_shop_save_glasses_png_shortcode_nonce')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    if (isset($_POST['reality_shop_glasses_png_shortcode'])) {
        update_post_meta($post_id, '_reality_shop_glasses_png_shortcode', sanitize_text_field($_POST['reality_shop_glasses_png_shortcode']));
    }
}
