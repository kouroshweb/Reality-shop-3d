<?php
/*
Plugin Name: Reality Shop 3D
Plugin URI: https://en.kouroshweb.com/
Description: Reality shop is a free 3D WordPress plugin for Elementor and WooCommerce fully compatible, Lightweight and high-performance settings.
Version: 1.8.9.83
Author: kouroshweb
Author URI: https://en.kouroshweb.com/
License: GPL-3.0+
License URI: https://www.gnu.org/licenses/gpl-3.0.html
Text Domain: reality-shop-3d
Domain Path: /languages
*/

/*
Copyright (C) 2024 kouroshweb (https://en.kouroshweb.com/)

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program. If not, see <https://www.gnu.org/licenses/>.
*/

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}

// بررسی نصب و فعال بودن ووکامرس و المنتور هنگام فعال‌سازی پلاگین
function reality_shop_activate() {
    if (!is_plugin_active('elementor/elementor.php')) {
        deactivate_plugins(plugin_basename(__FILE__));
        wp_die(esc_html__('Reality Shop 3D requires both Elementor to be installed and activated.', 'reality-shop-3d'));
    }
}

register_activation_hook(__FILE__, 'reality_shop_activate');

// غیرفعال کردن دکمه نصب افزونه در صورت عدم نصب WooCommerce
add_filter('install_plugins_table_api_args', function ($args, $tab) {
    if ($tab === 'search' || $tab === 'popular') {
        if (!class_exists('ElementorPro\Plugin')) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p>';
                echo esc_html__('To install Reality Shop 3D, please first install the Elementor Pro plugins.', 'reality-shop-3d');
                echo '</p></div>';
            });

            // غیرفعال کردن دریافت اطلاعات نصب افزونه
            $args['per_page'] = 0;
        }
    }
    return $args;
}, 10, 2);

// جلوگیری از نصب افزونه از طریق آپلود فایل ZIP اگر ووکامرس نصب نباشند
add_filter('wp_handle_upload_prefilter', function ($file) {
    if (strpos($file['name'], 'reality-shop-3d') !== false) {
        if (!class_exists('ElementorPro\Plugin')) {
            $file['error'] = esc_html__('This plugin cannot be installed without Elementor Pro. Please install them first.', 'reality-shop-3d');
        }
    }
    return $file;
});

// بارگذاری اسکریپت نظرسنجی هنگام غیرفعال‌سازی افزونه
add_action('admin_enqueue_scripts', 'reality_shop_enqueue_survey_script');
function reality_shop_enqueue_survey_script($hook) {
    if ($hook === 'plugins.php') { // فقط در صفحه مدیریت افزونه‌ها
        wp_enqueue_script(
            'reality-shop-survey',
            plugin_dir_url(__FILE__) . 'assets/js/survey.js',
            ['jquery'],
            '1.0',
            true
        );
        
        // ارسال مقدار Ajax به جاوااسکریپت
        wp_localize_script('reality-shop-survey', 'ajaxurl', admin_url('admin-ajax.php'));
    }
}

// پردازش و ارسال دلیل نظرسنجی به ایمیل و تلگرام
function reality_shop_save_feedback() {
    if (isset($_POST['reason'])) {
        $reason = sanitize_text_field($_POST['reason']);

        // ارسال به ایمیل
        reality_shop_send_uninstall_feedback_email($reason);
        // ارسال به تلگرام
        reality_shop_send_uninstall_feedback_telegram($reason);
    }
    wp_die();
}
add_action('wp_ajax_reality_shop_save_feedback', 'reality_shop_save_feedback');

function reality_shop_send_uninstall_feedback_telegram($reason) {
    $bot_token = "7207197721:AAFPZmfeaYnl2qxOs-0SGzhJWT96_x5Vajk"; // توکن ربات تلگرام
    $chat_id = "1672851939"; // آیدی تلگرام مدیر

    $message = "یک کاربر افزونه را غیرفعال کرد.\n\n"
             . "📌 دلیل: " . sanitize_text_field($reason);

    $url = "https://api.telegram.org/bot$bot_token/sendMessage";
    
    $args = [
        'body' => [
            'chat_id' => $chat_id,
            'text' => $message,
            'parse_mode' => 'HTML'
        ]
    ];

    wp_remote_post($url, $args);
}

function reality_shop_send_uninstall_feedback_email($reason) {
    $to = "amindordane13821382@gmail.com"; // ایمیل مدیر
    $subject = "Feedback: دلیل غیرفعال کردن افزونه Reality Shop 3D";
    $message = "یک کاربر افزونه را غیرفعال کرد. \n\n دلیل: " . sanitize_text_field($reason);
    $headers = ['Content-Type: text/plain; charset=UTF-8'];

    wp_mail($to, $subject, $message, $headers);
}

add_action('plugins_loaded', function() {
    if (class_exists('WooCommerce')) {
        // حالا مطمئنیم ووکامرس لود شده

        // اگر افزونه‌های دیگر try-on فعال بودن، لودشون کن
        if (is_plugin_active('Reality_shop_try_on_lenz/Reality_shop_try_on_lenz.php')) {
            require_once plugin_dir_path(__FILE__) . 'assets/php/products/product-metabox-lenz.php';
        }

        if (is_plugin_active('Reality_shop_try_on_glasses_png/Reality_shop_try_on_glasses_png.php')) {
            require_once plugin_dir_path(__FILE__) . 'assets/php/products/product-metabox-glasses-png.php';
        }
        
        if (is_plugin_active('Reality_shop_try_on_clothes/Reality_shop_try_on_clothes.php')) {
            require_once plugin_dir_path(__FILE__) . 'assets/php/products/product-metabox-clothes.php';
        }

        // لود متاباکس اصلی
        require_once plugin_dir_path(__FILE__) . 'assets/php/products/product-metabox.php';
    }
});

// ثبت ویجت GLB Shortcode در المنتور
add_action('elementor/widgets/register', 'reality_shop_register_glb_widget');
function reality_shop_register_glb_widget($widgets_manager) {
    require_once plugin_dir_path(__FILE__) . '/assets/php/widgets/widget-glb-shortcode.php';

    $widgets_manager->register(new \RS3D_Widget_GLB_Shortcode());
}

// ثبت دسته‌بندی جدید برای ویجت‌های المنتور
add_action('elementor/elements/categories_registered', 'reality_shop_register_widget_category');
function reality_shop_register_widget_category($elements_manager) {
    $elements_manager->add_category(
        'reality_shop_3d',
        [
            'title' => esc_html__('Reality Shop 3D Widgets', 'reality-shop-3d'),
            'icon'  => 'fa fa-cube',
        ]
    );
}

// افزودن نوع MIME برای فایل‌های GLB
add_filter('upload_mimes', function ($mimes) {
    $mimes['glb'] = 'model/gltf-binary';
    $mimes['gltf'] = 'model/gltf+json';
    $mimes['usdz'] = 'model/vnd.usdz+zip';
    return $mimes;
});


// بررسی و رفع خطای فایل‌های GLB
add_filter('wp_check_filetype_and_ext', function ($data, $file, $filename, $mimes) {
    $ext = pathinfo($filename, PATHINFO_EXTENSION);
    if ($ext === 'glb') {
        $data['ext'] = 'glb';
        $data['type'] = 'model/gltf-binary';
    }
    if ($ext === 'gltf') {
        $data['ext'] = 'gltf';
        $data['type'] = 'model/gltf+json';
    }
    if ($ext === 'usdz') {
        $data['ext'] = 'usdz';
        $data['type'] = 'model/vnd.usdz+zip';
    }
    return $data;
}, 10, 4);


// رفع محدودیت‌های فایل‌های ممنوعه
add_filter('file_is_displayable_image', function ($result, $path) {
    $ext = pathinfo($path, PATHINFO_EXTENSION);
    if (in_array($ext, ['glb', 'gltf', 'ustz'])) {
        return true;
    }
    return $result;
}, 10, 2);


// ثبت تنظیمات در بخش تنظیمات افزونه
function reality_shop_register_settings() {
    // ثبت گزینه جدید برای چک‌باکس حذف داده‌ها
    register_setting('reality_shop_options_group', 'reality_shop_delete_data');
}

add_action('admin_init', 'reality_shop_register_settings');

function reality_shop_cleanup_data_on_deactivation() {
    // بررسی اگر گزینه چک‌باکس فعال باشد
    if (get_option('reality_shop_delete_data') == 1) {
        global $wpdb;

        // حذف داده‌ها از جدول‌های مربوطه
        // به عنوان مثال، حذف اطلاعات ذخیره‌شده برای افزونه
        $wpdb->query("DELETE FROM {$wpdb->prefix}your_table_name");

        // حذف گزینه‌ها و تنظیمات
        delete_option('reality_shop_delete_data');
    }
}

add_action('deactivate_reality_shop/reality_shop.php', 'reality_shop_cleanup_data_on_deactivation');


// افزودن منوی مدیریت
add_action('admin_menu', 'reality_shop_3d_add_menu');
function reality_shop_3d_add_menu() {
    add_menu_page(
        'Reality Shop 3D',
        'Reality Shop 3D',
        'manage_options',
        '3D',
        'reality_shop_3d_admin_page',
        '',
        5
    );

    add_submenu_page(
        '3D',
        'Reality Shop 3D',
        __('Dashboard', 'reality-shop-3d'),             
        'manage_options',
        '3D',
        'reality_shop_3d_admin_page'
    );

    add_submenu_page(
        '3D',
        __('Settings', 'reality-shop-3d'),
        __('Settings', 'reality-shop-3d'),
        'manage_options',
        'reality-shop-settings',
        'reality_shop_settings_page'
    );
    
    add_submenu_page(
        '3D',                                       
        __('premium', 'reality-shop-3d'),      
        __('premium', 'reality-shop-3d'),       
        'manage_options',                         
        'reality-shop-premium',                  
        'reality_shop_premium_page'                  
    );
    add_submenu_page(
        '3D',                                       
        __('support', 'reality-shop-3d'),      
        __('support', 'reality-shop-3d'),       
        'manage_options',                         
        'reality-shop-support',                  
        'reality_shop_support_page'                  
    );
}

add_action('admin_head', 'reality_shop_3d_custom_icon_css');
function reality_shop_3d_custom_icon_css() {
    ?>
    <style>
        #adminmenu a[href$="admin.php?page=3D"] .wp-menu-image img,
        #adminmenu a[href$="admin.php?page=3D"] .wp-menu-image:before {
            display: none !important;
        }
    </style>
    <?php
}

add_action('admin_footer', 'reality_shop_3d_inline_svg_icon');
function reality_shop_3d_inline_svg_icon() {
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        let targetDiv = document.querySelector('a[href="admin.php?page=3D"] .wp-menu-image');
        const div = document.querySelector(
            'li.wp-menu-open > a[href="admin.php?page=3D"] > .wp-menu-image'
        );
        if (targetDiv){
            targetDiv.innerHTML = `
                <svg 
                class="icon-parent"
                width="25" 
                height="25" 
                viewBox="0 0 18 18" 
                fill="none" 
                xmlns="http://www.w3.org/2000/svg">
                <defs>
                <style>
                    .icon{
                        fill:#9ca2a7;
                    }
                    .wp-has-submenu:hover .icon{
                        fill:#2271b1;
                    }
                    .icon-parent{
                        padding-top: 7px;                       
                    }
                </style>
                </defs>
                <path 
                class="icon"
                d="M18 18L12.5771 17.9926L3.72063 10.8326V18C2.34656 18 1.29384 17.9893 0 17.9893V7.6407C1.37367 8.83861 3.72063 10.8232 3.72063 10.8232H8.84517C8.85283 10.8284 4.95802 7.6407 4.95802 7.6407H6.40951C8.49319 7.59991 9.4423 7.03916 9.42617 5.47735C9.41085 3.94953 8.48956 3.28356 6.37483 3.28064C4.63184 3.27838 0.00201607 3.28064 0.00201607 3.28064V0L8.42183 0.00679893C10.0185 1.44731e-09 12.9081 2.16206 13.2601 4.66665C13.598 7.05955 11.3651 9.82736 8.84598 10.8232C8.84518 10.8232 14.8378 15.5168 18 18Z" />
            </svg>
            `;
        }
        if(div){
            div.innerHTML = `
                <svg 
                class="icon-parent"
                width="25" 
                height="25" 
                viewBox="0 0 18 18" 
                fill="none" 
                xmlns="http://www.w3.org/2000/svg">
                <defs>
                <style>
                    .icon{
                        fill:#ffffff;
                    }
                    .wp-has-submenu:hover .icon{
                        fill:#ffffff;
                    }
                    .icon-parent{
                        padding-top: 7px;                       
                    }
                </style>
                </defs>
                <path 
                class="icon"
                d="M18 18L12.5771 17.9926L3.72063 10.8326V18C2.34656 18 1.29384 17.9893 0 17.9893V7.6407C1.37367 8.83861 3.72063 10.8232 3.72063 10.8232H8.84517C8.85283 10.8284 4.95802 7.6407 4.95802 7.6407H6.40951C8.49319 7.59991 9.4423 7.03916 9.42617 5.47735C9.41085 3.94953 8.48956 3.28356 6.37483 3.28064C4.63184 3.27838 0.00201607 3.28064 0.00201607 3.28064V0L8.42183 0.00679893C10.0185 1.44731e-09 12.9081 2.16206 13.2601 4.66665C13.598 7.05955 11.3651 9.82736 8.84598 10.8232C8.84518 10.8232 14.8378 15.5168 18 18Z" />
            </svg>
            `;
        }
    });
    </script>
    <?php
}



function reality_shop_support_page() {
    wp_redirect('https://realityshop.tech/'); // لینک سایت افزونه
    exit;
}

function reality_shop_premium_page(){
    ?>
    <div class="d-flex gap-5">
        <div class="card" style="width: 18rem;">
          <img class="card-img-top" src="..." alt="Card image cap">
          <div class="card-body">
            <h5 class="card-title">
            <?php
            echo __('AR', 'reality-shop-3d');
            ?>
            </h5>
            <p class="card-text">Some quick example text to build on the card title and make up the bulk of the card's content.</p>
            <div class="d-flex gap-4">
                <a href="https://realityshop.tech/pricing/" target="_blank" class="btn btn-primary" disabled>
                    <?php
                    echo __('Go premium', 'reality-shop-3d');
                    ?>
                </a>
                <?php
                if (is_plugin_active('Reality_shop_AR/RealityShopAR.php')) {
                    echo '<p class="align-content-center text-success border rounded border-success p-2" style="text-align: center;">';
                    echo __('Active', 'reality-shop-3d');
                    echo '</p>';
                }else{
                    echo '<p class="align-content-center text-danger border rounded border-danger p-2" style="text-align: center;">';
                    echo __('Inactive', 'reality-shop-3d');
                    echo '</p>';
                }
                ?>
            </div>
          </div>
        </div>
        <div class="card" style="width: 18rem;">
          <img class="card-img-top" src="..." alt="Card image cap">
          <div class="card-body">
            <h5 class="card-title">
                <?php
                echo __('Try on glasses', 'reality-shop-3d');
                ?>
            </h5>
            <p class="card-text">
                Some quick example text to build on the card title and make up the bulk of the card's content.
            </p>
            <div class="d-flex gap-4">
                <a href="https://realityshop.tech/pricing/" target="_blank" class="btn btn-primary" disabled>
                    <?php
                    echo __('Go premium', 'reality-shop-3d');
                    ?>
                </a>
                <?php
                if (is_plugin_active('Reality_shop_try_on_glasses/Reality_shop_try_on_glasses.php')) {
                    echo '<p class="align-content-center text-success border rounded border-success p-2" style="text-align: center;">';
                    echo __('Active', 'reality-shop-3d');
                    echo '</p>';
                }else{
                    echo '<p class="align-content-center text-danger border rounded border-danger p-2" style="text-align: center;">';
                    echo __('Inactive', 'reality-shop-3d');
                    echo '</p>';
                }
                ?>
            </div>
          </div>
        </div>
        <div class="card" style="width: 18rem;">
          <img class="card-img-top" src="..." alt="Card image cap">
          <div class="card-body">
            <h5 class="card-title">
            <?php
            echo __('Try on Try on clothes', 'reality-shop-3d');
            ?>
            </h5>
            <p class="card-text">Some quick example text to build on the card title and make up the bulk of the card's content.</p>
            <div class="d-flex gap-4">
                <a href="https://realityshop.tech/pricing/" target="_blank" class="btn btn-primary" disabled>
                    <?php
                    echo __('Go premium', 'reality-shop-3d');
                    ?></a>
                <?php
                if (is_plugin_active('Reality_shop_try_on_clothes/Reality_shop_try_on_clothes.php')) {
                    echo '<p class="align-content-center text-success border rounded border-success p-2" style="text-align: center;">';
                    echo __('Active', 'reality-shop-3d');
                    echo '</p>';
                }else{
                    echo '<p class="align-content-center text-danger border rounded border-danger p-2" style="text-align: center;">';
                    echo __('Inactive', 'reality-shop-3d');
                    echo '</p>';
                }
                ?>
            </div>
          </div>
        </div>
    </div>
    <?php
}
function reality_shop_settings_page(){
    ?>
    <ul class="nav nav-tabs" id="myTabs">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab1"><?php echo esc_html__("Reality Shop 3D", "reality-shop-3d"); ?></button>
        </li>
        <li class="nav-item">
            <?php
                if (is_plugin_active('Reality_shop_AR/RealityShopAR.php')) {
                    echo '<button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab2">';
                    echo esc_html__("Reality Shop AR", "reality-shop-3d"); 
                    echo '</button>';
                }
            ?>
        </li>
        <li class="nav-item">
            <?php
                if (is_plugin_active('Reality_shop_try_on_glasses/Reality_shop_try_on_glasses.php')) {
                    echo '<button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab3">';
                    echo esc_html__("Reality Shop Try on glasses", "reality-shop-3d"); 
                    echo '</button>';
                }
            ?>
        </li>
        <li class="nav-item">
            <?php
                if (is_plugin_active('Reality_shop_try_on_clothes/Reality_shop_try_on_clothes.php')) {
                    echo '
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab4">
                    ';
                    echo esc_html__('Reality Shop Try on clothes', 'reality-shop-3d');
                    echo '</button>';
                }
            ?>
        </li>
    </ul>
    
    <div class="tab-content mt-3">
        <div class="tab-pane fade show active" id="tab1">
            <form method="post" action="options.php">
                <?php
                    settings_fields('reality_shop_options_group');
                    do_settings_sections('reality_shop_settings');
                ?>
                <div class="mb-2">
                    <label class="switch">
                        <input type="checkbox" id="removeCommentsSwitch"
                        <?php checked(1, get_option('reality_shop_remove_comments_and_empty_lines'), true); ?>
                        onchange="updateOption('reality_shop_remove_comments_and_empty_lines', this.checked ? 1 : 0)">
                        <span class="slider"></span>
                    </label>
                    <span class="switch-label"><?php echo esc_html__("minify codes", "reality-shop-3d"); ?></span>
                </div>
                
                <div class="mb-2">
                    <label class="switch">
                        <input type="checkbox" id="openModalSwitch"
                        <?php checked(1, get_option('reality_shop_open_in_modal'), true); ?>
                        onchange="updateOption('reality_shop_open_in_modal', this.checked ? 1 : 0)">
                        <span class="slider"></span>
                    </label>
                    <span class="switch-label">
                        <?php echo esc_html__("Open in popup", "reality-shop-3d"); ?>
                    </span>
                </div>

                <p>
                    <input type="checkbox" name="reality_shop_delete_data" id="reality_shop_delete_data" value="1" <?php checked(1, get_option('reality_shop_delete_data'), true); ?> />
                    <label for="reality_shop_delete_data"><?php echo esc_html__("Delete all data when plugin is deactivated", "reality-shop-3d"); ?></label>
                </p>
                <?php submit_button(); ?>
            </form>
        </div>
        <div class="tab-pane fade" id="tab2">
            <?php
                if (is_plugin_active('Reality_shop_AR/RealityShopAR.php')) {
                    do_action('reality_shop_settings_page_content');
                }
            ?>
        </div>
        <div class="tab-pane fade" id="tab3">
            <?php
            if (is_plugin_active('Reality_shop_try_on_glasses/Reality_shop_try_on_glasses.php')) {
                do_action('reality_shop_settings_page_content_TrGl');
            }
            ?>
        </div>
        <div class="tab-pane fade" id="tab4">
            <?php
                if (is_plugin_active('Reality_shop_try_on_clothes/Reality_shop_try_on_clothes.php')) {
                }
            ?>
        </div>
    </div>
    <?php
}
add_action('wp_ajax_update_reality_shop_option', 'update_reality_shop_option_function');

function update_reality_shop_option_function() {
    if (isset($_POST['option_name']) && isset($_POST['option_value'])) {
        $option_name = sanitize_text_field($_POST['option_name']);
        $option_value = sanitize_text_field($_POST['option_value']);
        
        update_option($option_name, $option_value); // آپدیت کردن گزینه
        echo 'آپدیت موفقیت‌آمیز بود';
    } else {
        echo 'پارامترهای نامعتبر';
    }
    wp_die(); // برای قطع کردن درخواست بعد از پاسخ دادن
}


// محتوای صفحه مدیریت پلاگین
function reality_shop_3d_admin_page() {
    
    // ذخیره فایل، نام، و شورت‌کد
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        
        // بررسی Nonce
        if (!isset($_POST['reality_shop_nonce']) || !wp_verify_nonce(wp_unslash($_POST['reality_shop_nonce']), 'reality_shop_save_nonce')) {
            wp_die(__('Unauthorized request. Please refresh the page and try again.', 'reality-shop-3d'));
        }


        
        // بررسی سطح دسترسی کاربر
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'reality-shop-3d'));
        }
        
        
        if (isset($_POST['reality_shop_name'], $_POST['reality_shop_url'])) {
            $files = get_option('reality_shop_files', []);
            
            $usdz_url = isset($_POST['reality_shop_usdz_url']) ? esc_url_raw($_POST['reality_shop_usdz_url']) : '';
            $glb_url = esc_url_raw($_POST['reality_shop_url']);

            // ایجاد یک شورت‌کد یکتا
            do {
                $shortcode = uniqid('shortcode_');
            } while (array_search($shortcode, array_column($files, 'id')) !== false);

            $files[] = [
                'id'   => $shortcode,
                'name' => sanitize_text_field($_POST['reality_shop_name']),
                'glb'   => $glb_url,
                'usdz'  => $usdz_url,
            ];

            update_option('reality_shop_files', $files);

            echo '<div class="updated">
            <p>
            '.esc_html__("File, name, and shortcode saved successfully.","reality-shop-3d").'
            </p>
            </div>';
        }

        // حذف فایل
        if (isset($_POST['delete_shortcode'])) {
            $shortcode_to_delete = sanitize_text_field($_POST['delete_shortcode']);
            $files = get_option('reality_shop_files', []);

            // فیلتر کردن فایل‌ها و حذف فایل موردنظر
            $files = array_filter($files, function ($file) use ($shortcode_to_delete) {
                return $file['id'] !== $shortcode_to_delete;
            });
            
            update_option('reality_shop_files', $files);
            
            // پاک کردن شورت‌کد از متای محصولات
            reality_shop_clear_product_meta($shortcode_to_delete);

            echo '<div class="updated"><p>
            '.esc_html__("File deleted successfully.","reality-shop-3d").'
            </p></div>';
        }
    }

    // نمایش صفحه مدیریت
    ?>
    <div class="wrap reality-shop-3d-container">
        <ul class="nav nav-tabs" id="myTabs">
            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab1"><?php echo esc_html__("Reality Shop 3D", "reality-shop-3d"); ?></button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab2"><?php echo esc_html__("Add Files", "reality-shop-3d"); ?></button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab3"><?php echo esc_html__("Premium", "reality-shop-3d"); ?></button>
            </li>
        </ul>

        <div class="tab-content mt-3">
            <div class="tab-pane fade show active" id="tab1">
                <h2 class="reality-shop-subtitle"><?php echo esc_html__("Saved Files", "reality-shop-3d"); ?></h2>
                <table class="wp-list-table widefat fixed striped reality-shop-table">
                    <thead>
                        <tr>
                            <th><?php echo esc_html__("Name", "reality-shop-3d"); ?></th>
                            <th><?php echo esc_html__("File URL", "reality-shop-3d"); ?></th>
                            <th></th>
                            <th><?php echo esc_html__("Shortcode", "reality-shop-3d"); ?></th>
                            <th><?php echo esc_html__("Action", "reality-shop-3d"); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $files = get_option('reality_shop_files', []);
                        if (!empty($files)) {
                            foreach ($files as $file) {
                                echo '<tr>';
                                echo '<td>' . esc_html($file['name']) . '</td>';
                                echo '<td><a class="border-bottom border-primary" href="' . esc_url($file['glb'] ?? '#') . '" target="_blank">🔗' . esc_html__("File link", "reality-shop-3d") . '</a></td>';
                                echo '<td>' . (!empty($file['usdz']) ? '<a href="' . esc_url($file['usdz']) . '" target="_blank">🔗 USDZ</a>' : '-') . '</td>';
                                echo '<td>' . esc_attr($file['id']) . '</td>';
                                echo '<td>
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="delete_shortcode" value="' . esc_attr($file['id']) . '">
                                            <button type="submit" class="button reality-shop-delete-button" onclick="return confirm(\'' . esc_js(__("Are you sure you want to delete this file?", "reality-shop-3d")) . '\')">
                                             🗑' . esc_html__("Delete", "reality-shop-3d") . '
                                            </button>
                                        </form>
                                      </td>';
                                echo '<td>
                                        <button class="button reality-shop-copy-button" data-shortcode="' . esc_attr($file['id']) . '">📋' . esc_html__("Copy Shortcode", "reality-shop-3d") . '</button>
                                      </td>';
                                echo '</tr>';
                            }
                        } else {
                            echo '<tr><td colspan="4">' . esc_html__("No files saved yet.", "reality-shop-3d") . '</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            <div class="tab-pane fade" id="tab2">
                <h1 class="mx-2 pb-5 text-primary fw-bold"><?php echo esc_html__("Reality Shop 3D", "reality-shop-3d"); ?></h1>
                <form method="post" action="" class="reality-shop-form">
                    <?php wp_nonce_field('reality_shop_save_nonce', 'reality_shop_nonce'); ?>
                    
                    <div style="background-color:#eee8e8" class="border rounded px-3 pt-4">
                        <!-- انتخاب فایل GLB -->
                        <div class="d-flex flex-column mb-4 gap-2">
                            <label for="reality-shop-url" class="form-label fw-semibold"><?php echo esc_html__("Select GLB File (Required):", "reality-shop-3d"); ?></label>
                            <div class="input-group">
                                <button type="button" id="reality-shop-media-button" class="btn btn-primary px-4">
                                    📁 <?php echo esc_html__("Select glb File", "reality-shop-3d"); ?>
                                </button>
                                <input type="text" id="reality-shop-url" name="reality_shop_url" readonly class="form-control border-start-0" 
                                placeholder="<?php echo esc_attr__("GLB URL will appear here", "reality-shop-3d"); ?>" required />
                            </div>
                        </div>
                        
                        <!-- انتخاب فایل USDZ (اختیاری) -->
                        <div class="mb-4">
                            <label for="reality-shop-usdz-url" class="form-label fw-semibold">
                                <?php echo esc_html__("Select USDZ File (Optional):", "reality-shop-3d"); ?>
                            </label>
                            <div class="input-group">
                                <button type="button" id="reality-shop-usdz-button" class="btn btn-secondary px-4">
                                    📁 <?php echo esc_html__("Select USDZ File", "reality-shop-3d"); ?>
                                </button>
                                <input type="text" id="reality-shop-usdz-url" name="reality_shop_usdz_url" readonly class="form-control border-start-0"
                                    placeholder="<?php echo esc_attr__("USDZ File URL (Optional)", "reality-shop-3d"); ?>" />
                            </div>
                        </div>
                        
                        <!-- نام فایل -->
                        <div class="mb-4">
                            <label for="reality-shop-name" class="form-label fw-semibold">
                                <?php echo esc_html__("Enter a name for the files:", "reality-shop-3d"); ?>
                            </label>
                            <input type="text" id="reality-shop-name" name="reality_shop_name" class="form-control"
                                placeholder="<?php echo esc_attr__("Enter name", "reality-shop-3d"); ?>" required />
                        </div>
                        
                        <!-- دکمه ذخیره -->
                        <div class="text-center px-2">
                            <?php submit_button(esc_html__("💾 Save", "reality-shop-3d"), 'btn btn-success px-5 py-2 fw-bold shadow-sm'); ?>
                        </div>
                    </div>
                    
                </form>
            </div>
            <div class="tab-pane fade" id="tab3">
                <div class="d-flex gap-5">
                    <div class="card" style="width: 18rem;">
                      <img class="card-img-top" src="..." alt="Card image cap">
                      <div class="card-body">
                      <h5 class="card-title">
                        <?php
                        echo __('AR', 'reality-shop-3d');
                        ?>
                        </h5>
                        <p class="card-text">Some quick example text to build on the card title and make up the bulk of the card's content.</p>
                        <div class="d-flex gap-4">
                            <a href="#" class="btn btn-primary" disabled>
                            <?php
                            echo __('Go premium', 'reality-shop-3d');
                            ?>
                            </a>
                            <?php
                            if (is_plugin_active('Reality_shop_AR/RealityShopAR.php')) {
                                echo '<p class="align-content-center text-success border rounded border-success p-2" style="text-align: center;">';
                                echo __('Active', 'reality-shop-3d');
                                echo '</p>';
                            }else{
                                echo '<p class="align-content-center text-danger border rounded border-danger p-2" style="text-align: center;">';
                                echo __('Inactive', 'reality-shop-3d');
                                echo '</p>';
                            }
                            ?>
                        </div>
                      </div>
                    </div>
                    <div class="card" style="width: 18rem;">
                      <img class="card-img-top" src="..." alt="Card image cap">
                      <div class="card-body">
                      <h5 class="card-title">
                            <?php
                            echo __('Try on glasses', 'reality-shop-3d');
                            ?>
                        </h5>
                        <p class="card-text">Some quick example text to build on the card title and make up the bulk of the card's content.</p>
                        <div class="d-flex gap-4">
                            <a href="#" class="btn btn-primary" disabled>
                            <?php
                            echo __('Go premium', 'reality-shop-3d');
                            ?>
                            </a>
                            <?php
                            if (is_plugin_active('Reality_shop_try_on_glasses/Reality_shop_try_on_glasses.php')) {
                                echo '<p class="align-content-center text-success border rounded border-success p-2" style="text-align: center;">';
                                echo __('Active', 'reality-shop-3d');
                                echo '</p>';
                            }else{
                                echo '<p class="align-content-center text-danger border rounded border-danger p-2" style="text-align: center;">';
                                echo __('Inactive', 'reality-shop-3d');
                                echo '</p>';
                            }
                            ?>
                        </div>
                      </div>
                    </div>
                    <div class="card" style="width: 18rem;">
                      <img class="card-img-top" src="..." alt="Card image cap">
                      <div class="card-body">
                        <h5 class="card-title">
                            <?php
                            echo __('Try on Try on clothes', 'reality-shop-3d');
                            ?>
                        </h5>
                        <p class="card-text">Some quick example text to build on the card title and make up the bulk of the card's content.</p>
                        <div class="d-flex gap-4">
                            <a href="#" class="btn btn-primary" disabled>
                            <?php
                            echo __('Go premium', 'reality-shop-3d');
                            ?>
                            </a>
                            <?php
                            if (is_plugin_active('Reality_shop_try_on_clothes/Reality_shop_try_on_clothes.php')) {
                                echo '<p class="align-content-center text-success border rounded border-success p-2" style="text-align: center;">';
                                echo __('Active', 'reality-shop-3d');
                                echo '</p>';
                            }else{
                                echo '<p class="align-content-center text-danger border rounded border-danger p-2" style="text-align: center;">';
                                echo __('Inactive', 'reality-shop-3d');
                                echo '</p>';
                            }
                            ?>
                        </div>
                      </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
}

// پاک کردن شورت‌کد از متای محصولات
function reality_shop_clear_product_meta($shortcode) {
    // دریافت تمامی محصولات
    $args = [
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ];
    $products = get_posts($args);

    // بررسی متای محصولات
    foreach ($products as $product_id) {
        $product_shortcode = get_post_meta($product_id, '_reality_shop_shortcode', true);
        if ($product_shortcode === $shortcode) {
            // پاک کردن متای محصول
            delete_post_meta($product_id, '_reality_shop_shortcode');
        }
    }
}

function reality_shop_cleanup_code() {
    // بررسی اینکه آیا تنظیمات برای حذف کامنت‌ها و خط‌های اضافی فعال است یا نه
    if (get_option('reality_shop_remove_comments_and_empty_lines') == 1) {
        // حذف کامنت‌ها و خطوط اضافی از فایل‌ها
        // این می‌تونه برای جاهایی مثل مدل‌های سه‌بعدی یا CSS و JS‌ها باشه.
        
        // مثال: اگر از فایل‌های جاوااسکریپت یا CSS استفاده می‌کنی:
        ob_start(function($buffer) {
            // حذف کامنت‌های HTML
            $buffer = preg_replace('/<!--.*?-->/s', '', $buffer);
            // حذف خطوط خالی
            $buffer = preg_replace('/^\s*[\r\n]/m', '', $buffer);
            return $buffer;
        });
    }
}
add_action('template_redirect', 'reality_shop_cleanup_code');

// بارگذاری اسکریپت‌ها و استایل‌ها
add_action('admin_enqueue_scripts', 'reality_shop_3d_enqueue_scripts');
function reality_shop_3d_enqueue_scripts($hook) {
    if ($hook !== 'toplevel_page_3D') {
        return;
    }
    // بارگذاری کتابخانه رسانه
    wp_enqueue_media();
    
    // اسکریپت جاوااسکریپت
    wp_enqueue_script(
        'reality-shop-3d-script',
        plugin_dir_url(__FILE__) . 'assets/js/reality-shop-3d.js',
        ['jquery'],
        '1.0',
        true
    );
    wp_enqueue_script(
        'reality-shop-3d-USDZ-script',
        plugin_dir_url(__FILE__) . 'assets/js/reality-shop-3d-USDZ.js',
        ['jquery'],
        '1.0',
        true
    );
    
    wp_enqueue_script(
        'reality-shop-copy-script',
        plugin_dir_url(__FILE__) . 'assets/js/reality-shop-copy-button.js',
        ['jquery'],
        '1.0',
        true
    );

    // استایل سفارشی
    wp_enqueue_style(
        'reality-shop-3d-style',
        plugin_dir_url(__FILE__) . 'assets/css/reality-shop-3d.css',
        [],
        '1.0'
    );

    wp_enqueue_script('bootstrap-js', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js', array('jquery'), null, true);

    wp_enqueue_style('bootstrap-css', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css');
    wp_enqueue_style('bootstrap-icons-css', 'https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css');
}
add_action('wp_enqueue_scripts', 'reality_shop_3d_enqueue_frontend_scripts');

function reality_shop_3d_enqueue_frontend_scripts() {
       // فقط در صفحات محصول یا صفحات دارای ویجت
    if (!is_singular('product') && !is_page()) {
        return;
    }
    wp_enqueue_script('three-js', plugin_dir_url(__FILE__) . 'assets/js/three.min.js', array(), null, true);
    wp_enqueue_script('three-orbitcontrols', plugin_dir_url(__FILE__) . 'assets/js/OrbitControls.js', array('three-js'), null, true);
    wp_enqueue_script('three-gltfloader', plugin_dir_url(__FILE__) . 'assets/js/GLTFLoader.js', array('three-js'), null, true);
    

    wp_enqueue_script(
        'widget-three-widget',
        plugin_dir_url(__FILE__) . 'assets/js/widget-three-widget.js', 
        array('three-js', 'three-gltfloader', 'three-orbitcontrols'),
        null,
        true
    );
        // ارسال داده به جاوااسکریپت
    wp_localize_script('widget-three-widget', 'threeDWidgetData', [
        'ajax_url' => admin_url('admin-ajax.php'),
    ]);
}

function load_bootstrap_for_frontend() {
    wp_enqueue_style('bootstrap-css', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css');
    wp_enqueue_style('bootstrap-icons-css', 'https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css');
    wp_enqueue_style('bootstrap-css', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css');
    wp_enqueue_script('bootstrap-js', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js', array('jquery'), null, true);
}
add_action('wp_enqueue_scripts', 'load_bootstrap_for_frontend');

function load_bootstrap_for_admin() {
    wp_enqueue_style('bootstrap-css-admin', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css');
    wp_enqueue_style('bootstrap-css', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css'); 
    wp_enqueue_style('bootstrap-icons-css', 'https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css');  
    wp_enqueue_script('bootstrap-js-admin', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js', array('jquery'), null, true);
    
    wp_enqueue_script('reality-shop-settings', plugin_dir_url(__FILE__) . 'assets/js/reality-shop-settings.js', [], false, true);

    wp_localize_script('reality-shop-settings', 'realityShopSettings', [
        'ajax_url' => admin_url('admin-ajax.php'),
    ]);
}
add_action('admin_enqueue_scripts', 'load_bootstrap_for_admin');

?>