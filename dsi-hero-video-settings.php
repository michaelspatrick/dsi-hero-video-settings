<?php
/**
 * Plugin Name: Hero Video (Settings)
 * Description: Fail-safe hero video and menu font controls via a simple settings page (no Customizer). Hooks into Kadence "kadence_after_header".
 * Version: 1.1.0
 * Author: Michael Patrick
 * License: GPL-2.0+
 * Requires at least: 5.8
 * Tested up to: 6.6
 */

if ( ! defined('ABSPATH') ) { exit; }

class DSI_Hero_Video_Settings {

    const OPT_KEY = 'dsi_hvs_options';

    public function __construct() {
        add_action('admin_menu', [$this, 'admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);

        add_action('wp_enqueue_scripts', [$this, 'enqueue_css']);
        add_action('wp_head', [$this, 'output_dynamic_css'], 99);

        if ( ! is_admin() ) {
            add_action('kadence_after_header', [$this, 'render_hero']);
        }
    }

    public function admin_menu() {
        add_theme_page(
            __('DSI Hero Video', 'dsi-hvs'),
            __('DSI Hero Video', 'dsi-hvs'),
            'manage_options',
            'dsi-hero-video',
            [$this, 'settings_page']
        );
    }

    public function register_settings() {
        register_setting(self::OPT_KEY, self::OPT_KEY, [$this, 'sanitize_options']);

        add_settings_section('dsi_hvs_main', __('Hero & Menu Settings', 'dsi-hvs'), function () {
            echo '<p>'.esc_html__('Configure the home-page hero video and menu font. Uses Kadence’s kadence_after_header hook.', 'dsi-hvs').'</p>';
        }, self::OPT_KEY);

        $fields = [
            ['mp4_url', 'MP4 Video URL', 'url'],
            ['webm_url', 'WebM Video URL (optional)', 'url'],
            ['poster', 'Poster Image URL', 'url'],
            ['height_vh', 'Hero Height (vh)', 'number'],
            ['overlay_color', 'Overlay Color (hex)', 'text'],
            ['overlay_opacity', 'Overlay Opacity (0–1)', 'number'],
            ['headline', 'Headline (optional)', 'text'],
            ['subheadline', 'Subheadline (optional)', 'text'],
            ['text_align', 'Text Alignment', 'select'],
            ['respect_sticky', 'Add top margin for sticky header (if not using Transparent Header)', 'checkbox'],
            ['menu_font_family', 'Menu Font Family', 'text'],
            ['menu_font_weight', 'Menu Font Weight (normal/bold/100..900)', 'text'],
        ];

        foreach ($fields as $f) {
            add_settings_field($f[0], esc_html__($f[1], 'dsi-hvs'), [$this, 'render_field'], self::OPT_KEY, 'dsi_hvs_main', ['key'=>$f[0], 'type'=>$f[2]]);
        }
    }

    public function sanitize_options($opts) {
        $clean = [];
        $clean['mp4_url']  = isset($opts['mp4_url']) ? esc_url_raw($opts['mp4_url']) : '';
        $clean['webm_url'] = isset($opts['webm_url']) ? esc_url_raw($opts['webm_url']) : '';
        $clean['poster']   = isset($opts['poster']) ? esc_url_raw($opts['poster']) : '';
        $clean['height_vh']= isset($opts['height_vh']) ? max(0, min(100, intval($opts['height_vh']))) : 60;
        $hex = isset($opts['overlay_color']) ? sanitize_hex_color($opts['overlay_color']) : '#000000';
        $clean['overlay_color'] = $hex ? $hex : '#000000';
        $op = isset($opts['overlay_opacity']) ? floatval($opts['overlay_opacity']) : 0.35;
        $clean['overlay_opacity'] = max(0, min(1, $op));
        $clean['headline']  = isset($opts['headline']) ? wp_kses_post($opts['headline']) : '';
        $clean['subheadline'] = isset($opts['subheadline']) ? wp_kses_post($opts['subheadline']) : '';
        $align = isset($opts['text_align']) ? $opts['text_align'] : 'center';
        $clean['text_align'] = in_array($align, ['left','center','right'], true) ? $align : 'center';
        $clean['respect_sticky'] = !empty($opts['respect_sticky']) ? 1 : 0;
        $clean['menu_font_family'] = isset($opts['menu_font_family']) ? preg_replace('/[^a-zA-Z0-9,\-\s\."\'_]/', '', $opts['menu_font_family']) : '';
        $w = isset($opts['menu_font_weight']) ? trim($opts['menu_font_weight']) : '';
        $clean['menu_font_weight'] = preg_match('/^(normal|bold|lighter|bolder|[1-9]00)?$/', $w) ? $w : '';
        return $clean;
    }

    public function render_field($args) {
        $key = $args['key'];
        $type = $args['type'];
        $opts = get_option(self::OPT_KEY, []);
        $val = isset($opts[$key]) ? $opts[$key] : '';

        if ($type === 'checkbox') {
            printf('<input type="checkbox" name="%1$s[%2$s]" value="1" %3$s />',
                esc_attr(self::OPT_KEY),
                esc_attr($key),
                checked($val, 1, false)
            );
            return;
        }
        if ($type === 'select') {
            $choices = ['left'=>'Left','center'=>'Center','right'=>'Right'];
            echo '<select name="'.esc_attr(self::OPT_KEY).'['.esc_attr($key).']">';
            foreach ($choices as $k=>$label) {
                printf('<option value="%s"%s>%s</option>', esc_attr($k), selected($val, $k, false), esc_html($label));
            }
            echo '</select>';
            return;
        }
        $attrs = '';
        if ($type === 'number' && $key === 'height_vh') $attrs = ' min="30" max="100" step="1"';
        if ($type === 'number' && $key === 'overlay_opacity') $attrs = ' min="0" max="1" step="0.05"';
        printf('<input type="%4$s" name="%1$s[%2$s]" value="%3$s" class="regular-text" %5$s />',
            esc_attr(self::OPT_KEY),
            esc_attr($key),
            esc_attr($val),
            esc_attr($type),
            $attrs
        );
    }

    public function settings_page() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('DSI Hero Video', 'dsi-hvs'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields(self::OPT_KEY);
                do_settings_sections(self::OPT_KEY);
                submit_button();
                ?>
            </form>
            <p><em><?php esc_html_e('Tip: Ensure your chosen font is loaded via Kadence Typography or a fonts plugin.', 'dsi-hvs'); ?></em></p>
        </div>
        <?php
    }

    public function enqueue_css() {
        if ( is_admin() ) return;
        wp_register_style('dsi-hvs', plugins_url('assets/dsi-hvs.css', __FILE__), [], '1.1.0');
        wp_enqueue_style('dsi-hvs');
    }

    public function output_dynamic_css() {
        if ( is_admin() ) return;
        if ( ! is_front_page() ) return;
        $o = get_option(self::OPT_KEY, []);
        $height_vh = isset($o['height_vh']) ? intval($o['height_vh']) : 60;
        $rgba = $this->hex_to_rgba(isset($o['overlay_color']) ? $o['overlay_color'] : '#000000', isset($o['overlay_opacity']) ? floatval($o['overlay_opacity']) : 0.35);
        $menu_font = isset($o['menu_font_family']) ? trim($o['menu_font_family']) : '';
        $menu_weight = isset($o['menu_font_weight']) ? trim($o['menu_font_weight']) : '';

        $css  = ":root { --dsi-hvs-hero-height: {$height_vh}vh; }";
        $css .= ".home .dsi-home-hero__overlay { background: {$rgba}; }";

        if ($menu_font !== '') {
            $css .= ".site-header .primary-navigation .menu > li > a, .site-header .mobile-navigation .menu > li > a { font-family: {$menu_font}; }";
        }
        if ($menu_weight !== '') {
            $css .= ".site-header .primary-navigation .menu > li > a, .site-header .mobile-navigation .menu > li > a { font-weight: {$menu_weight}; }";
        }

        echo '<style id="dsi-hvs-dynamic">'.$css.'</style>';
    }

    public function render_hero() {
        if ( is_admin() ) return;
        if ( ! is_front_page() ) return;

        $o = get_option(self::OPT_KEY, []);
        $enabled = true; // settings version always on
        if ( ! $enabled ) return;

        $mp4   = !empty($o['mp4_url']) ? esc_url($o['mp4_url']) : '';
        $webm  = !empty($o['webm_url']) ? esc_url($o['webm_url']) : '';
        $poster= !empty($o['poster']) ? esc_url($o['poster']) : '';
        $headline    = !empty($o['headline']) ? wp_kses_post($o['headline']) : '';
        $subheadline = !empty($o['subheadline']) ? wp_kses_post($o['subheadline']) : '';
        $align       = !empty($o['text_align']) ? esc_attr($o['text_align']) : 'center';
        $respect_sticky = !empty($o['respect_sticky']);

        if ( empty($mp4) && empty($webm) ) { return; }

        $classes = 'dsi-home-hero';
        if ( $respect_sticky ) { $classes .= ' add-top-margin'; }

        ?>
        <div class="<?php echo esc_attr($classes); ?>">
            <div class="dsi-home-hero__inner">
                <video class="dsi-home-hero__video" autoplay muted loop playsinline preload="auto" <?php if ($poster) echo 'poster="'.esc_url($poster).'"'; ?>>
                    <?php if ($webm): ?><source src="<?php echo esc_url($webm); ?>" type="video/webm"><?php endif; ?>
                    <?php if ($mp4): ?><source src="<?php echo esc_url($mp4); ?>" type="video/mp4"><?php endif; ?>
                    <?php esc_html_e('Your browser does not support the video tag.', 'dsi-hvs'); ?>
                </video>
                <div class="dsi-home-hero__overlay" aria-hidden="true"></div>
                <?php if ($headline || $subheadline): ?>
                <div class="dsi-home-hero__content" style="text-align: <?php echo $align; ?>;">
                    <?php if ($headline): ?><h1><?php echo $headline; ?></h1><?php endif; ?>
                    <?php if ($subheadline): ?><p><?php echo $subheadline; ?></p><?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    private function hex_to_rgba($hex, $opacity=1){
        $hex = str_replace('#', '', $hex);
        if (strlen($hex) === 3) {
            $r = hexdec(str_repeat(substr($hex,0,1), 2));
            $g = hexdec(str_repeat(substr($hex,1,1), 2));
            $b = hexdec(str_repeat(substr($hex,2,1), 2));
        } elseif (strlen($hex) === 6) {
            $r = hexdec(substr($hex,0,2));
            $g = hexdec(substr($hex,2,2));
            $b = hexdec(substr($hex,4,2));
        } else {
            $r=$g=$b=0;
        }
        $opacity = max(0, min(1, floatval($opacity)));
        return sprintf('rgba(%d, %d, %d, %s)', $r, $g, $b, rtrim(rtrim(number_format($opacity, 3, '.', ''), '0'), '.'));
    }
}

new DSI_Hero_Video_Settings();

// Write CSS asset once
add_action('init', function () {
    $css = <<<CSS
.home .dsi-home-hero { position:relative; width:100%; overflow:hidden; }
.home .dsi-home-hero__inner { position:relative; width:100%; height:100%; min-height: var(--dsi-hvs-hero-height, 60vh); max-height: 92vh; }
.home .dsi-home-hero__video { position:absolute; top:50%; left:50%; min-width:100%; min-height:100%; width:auto; height:auto; transform:translate(-50%,-50%); object-fit:cover; }
.home .dsi-home-hero__overlay { position:absolute; inset:0; background: rgba(0,0,0,0.35); }
.home .dsi-home-hero__content { position:relative; z-index:2; max-width:1100px; margin:0 auto; padding:8rem 1rem; color:#fff; }
@media (max-width:768px){ .home .dsi-home-hero__content{ padding:5rem 1rem; } .home .dsi-home-hero__inner{ min-height: 45vh;} }
body.header-sticky-enabled .home .dsi-home-hero.add-top-margin { margin-top: var(--global-header-height, 0); }
CSS;
    $dir = plugin_dir_path(__FILE__);
    if ( ! file_exists($dir . 'assets') ) { @mkdir($dir . 'assets'); }
    $css_file = $dir . 'assets/dsi-hvs.css';
    if ( ! file_exists($css_file) ) { @file_put_contents($css_file, $css); }
});
