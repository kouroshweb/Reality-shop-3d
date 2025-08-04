<?php
if (!defined('ABSPATH')) {
    exit;
}

class RS3D_Widget_GLB_Shortcode extends \Elementor\Widget_Base {

    public function get_name() {
        return 'glb_product_viewer';
    }

    public function get_title() {
        return esc_html__('Reality Shop 3D', 'reality-shop-3d');
    }

    public function get_icon() {
        return 'eicon-code';
    }

    public function get_categories() {
        return ['reality_shop_3d'];
    }

    protected function _register_controls() {
        $this->start_controls_section(
            'content_section',
            [
                'label' => esc_html__('Settings', 'reality-shop-3d'),
                'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control('canvas_width', [
            'label' => esc_html__('Canvas Width', 'reality-shop-3d'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'default' => 500,
        ]);

        $this->add_control('canvas_height', [
            'label' => esc_html__('Canvas Height', 'reality-shop-3d'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'default' => 500,
        ]);

        $this->add_control('slider_max', [
            'label' => esc_html__('Slider Max', 'reality-shop-3d'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'default' => 5,
        ]);

        $this->add_control('custom_shortcode', [
            'label' => esc_html__('Custom Shortcode', 'reality-shop-3d'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => '',
        ]);

        $this->add_control('background_color', [
            'label' => esc_html__('Background Color', 'reality-shop-3d'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => 'null',
        ]);

        $this->add_control('background_null', [
            'label' => esc_html__('Remove Background', 'reality-shop-3d'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
        ]);

        $this->add_control('zoom', [
            'label' => esc_html__('Enable zoom', 'reality-shop-3d'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
        ]);

        $this->add_control('autoRotate', [
            'label' => esc_html__('Enable auto rotate', 'reality-shop-3d'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
        ]);

        $this->add_control('fullScreen', [
            'label' => esc_html__('Enable full screen', 'reality-shop-3d'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
        ]);

        $this->add_control('lazyLoad', [
            'label' => esc_html__('Enable lazy load', 'reality-shop-3d'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
        ]);

        $open_modal = get_option('reality_shop_open_in_modal');
        if (!empty($open_modal)) {
            $this->add_control('open_in_modal_content', [
                'label' => esc_html__('Modal Content Message', 'reality-shop-3d'),
                'type' => \Elementor\Controls_Manager::TEXTAREA,
                'default' => 'Your 3D model will open in a modal.',
            ]);
        }

        $this->end_controls_section();

        // 🎨 تنظیمات استایل متن
        $this->start_controls_section(
            'style_section',
            [
                'label' => esc_html__('Text Style', 'reality-shop-3d'),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control('text_color', [
            'label' => esc_html__('Text Color', 'reality-shop-3d'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                '{{WRAPPER}} .rs3d-widget-text' => 'color: {{VALUE}};',
            ],
        ]);

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'typography',
                'label' => esc_html__('Typography', 'reality-shop-3d'),
                'selector' => '{{WRAPPER}} .rs3d-widget-text',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        global $post;

        $settings = $this->get_settings_for_display();
        $custom_shortcode = $settings['custom_shortcode'];
        $background_null = $settings['background_null'] === 'yes';
        $background_color = $settings['background_color'];
        $zoom = $settings['zoom'] === 'yes';
        $autoRotate = $settings['autoRotate'] === 'yes';
        $fullScreen = $settings['fullScreen'] === 'yes';
        $lazyLoad = $settings['lazyLoad'] === 'yes';
        $canvas_width = absint($settings['canvas_width']);
        $canvas_height = absint($settings['canvas_height']);
        $slider_max = absint($settings['slider_max']);
        $open_modal = get_option('reality_shop_open_in_modal');

        if (empty($custom_shortcode)) {
            $meta_shortcode = get_post_meta($post->ID, '_reality_shop_shortcode', true);
            if (empty($meta_shortcode)) return;
            $custom_shortcode = $meta_shortcode;
        }

        $shortcodes = array_map('trim', explode(',', $custom_shortcode));
        $files = get_option('reality_shop_files', []);
        $allowed_extensions = ['glb', 'gltf', 'usdz'];
        $rendered_any = false;

        foreach ($shortcodes as $code) {
            $file_url = '';
            foreach ($files as $file) {
                if ($file['id'] === $code) {
                    if (!empty($file['glb'])) $file_url = esc_url($file['glb']);
                    elseif (!empty($file['gltf'])) $file_url = esc_url($file['gltf']);
                    elseif (!empty($file['usdz'])) $file_url = esc_url($file['usdz']);
                    break;
                }
            }

            if (empty($file_url)) continue;

            $file_extension = strtolower(pathinfo($file_url, PATHINFO_EXTENSION));
            if (!in_array($file_extension, $allowed_extensions)) continue;

            if (!$rendered_any) {
                wp_enqueue_style('bootstrap-css', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css');
                wp_enqueue_script('three-js', plugin_dir_url(__FILE__) . '../../js/three.min.js', [], null, true);
                wp_enqueue_script('three-orbitcontrols', plugin_dir_url(__FILE__) . '../../js/OrbitControls.js', ['three-js'], null, true);
                wp_enqueue_script('widget-three-widget', plugin_dir_url(__FILE__) . '../../js/widget-three-widget.js', ['three-js', 'three-orbitcontrols'], null, true);
                $rendered_any = true;
            }

            wp_localize_script('widget-three-widget', 'threeDWidgetData', [
                'file_url' => $file_url,
                'background_color' => $background_color,
                'zoom' => $zoom,
                'background_null' => $background_null,
                'autoRotate' => $autoRotate,
                'fullScreen' => $fullScreen,
                'lazyLoad' => $lazyLoad,
                'slider_max' => $slider_max,
                'open_modal' => $open_modal,
            ]);

            if ($open_modal) {
                $modal_message = $settings['open_in_modal_content'] ?: 'Your 3D model will open in a modal.';
                echo '
                <p id="modalBtn" class="rs3d-widget-text" style="cursor: pointer;">' . esc_html($modal_message) . '</p>
                <div id="myModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.6);">
                    <div style="background-color: #ffffff; margin: 3% auto; padding: 20px; border: 2px solid #ffffff; width: ' . esc_attr($canvas_width + 70) . 'px; height: ' . esc_attr($canvas_height + 70) . 'px; border-radius: 20px; text-align: center;">
                        <span id="closeBtn" class="rs3d-widget-text" style="color: #353535; position: absolute; top: 10px; right: 20px; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
                        <div class="d-flex flex-column mt-4 ms-3">
                            <canvas class="threeDWidgetCanvas" style="width: ' . esc_attr($canvas_width) . 'px; height: ' . esc_attr($canvas_height) . 'px;"></canvas>
                            <div id="FullScreen" class="d-flex justify-content-end" style="cursor: pointer;">
                                <i class="bi bi-fullscreen text-secondary" id="FullScreenIcon" style="display:none;font-size:25px;"></i>
                            </div>
                            <input style="display:none;" class="slider3D" type="range" min="0" max="' . esc_attr($slider_max) . '" value="0">
                        </div>
                    </div>
                </div>';
            } else {
                echo '
                <div class="d-flex flex-column mb-4">
                    <canvas class="threeDWidgetCanvas" style="width: ' . esc_attr($canvas_width) . 'px; height: ' . esc_attr($canvas_height) . 'px;"></canvas>
                    <div id="FullScreen" class="d-flex justify-content-end" style="cursor: pointer;">
                        <i class="bi bi-fullscreen text-secondary" id="FullScreenIcon" style="display:none;font-size:25px;"></i>
                    </div>
                    <input style="display:none;" class="slider3D" type="range" min="0" max="' . esc_attr($slider_max) . '" value="0">
                </div>';
            }
        }
    }
}
