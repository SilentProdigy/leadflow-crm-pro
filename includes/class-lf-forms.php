<?php

if (!defined('ABSPATH')) {
    exit;
}

class LF_Forms {

    public function __construct() {
        add_shortcode('leadflow_form', [$this, 'render_form']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    public function enqueue_assets() {
        wp_enqueue_style(
            'lf-public-css',
            LF_CRM_URL . 'public/lf-public.css',
            [],
            LF_CRM_VERSION
        );

        wp_enqueue_script(
            'lf-public-js',
            LF_CRM_URL . 'public/lf-public.js',
            ['jquery'],
            LF_CRM_VERSION,
            true
        );

        wp_localize_script('lf-public-js', 'lf_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('lf_submit_lead_nonce'),
        ]);
    }

    public function render_form($atts) {
        global $wpdb;

        $atts = shortcode_atts([
            'id' => 0,
        ], $atts);

        $form_id = intval($atts['id']);

        if (!$form_id) {
            return '<p>Invalid form ID.</p>';
        }

        $forms_table = $wpdb->prefix . 'lf_forms';

        $form = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $forms_table WHERE id = %d", $form_id)
        );

        if (!$form) {
            return '<p>Form not found.</p>';
        }

        $fields = json_decode($form->fields, true);

        if ($form->form_type === 'subscription') {
            ob_start();
            ?>

            <form class="lf-lead-form lf-subscription-form"
                data-form-id="<?php echo esc_attr($form_id); ?>">

                <input type="hidden"
                    name="form_id"
                    value="<?php echo esc_attr($form_id); ?>">

                <div class="lf-subscription-row">

                    <input
                        type="email"
                        name="email"
                        placeholder="Your email"
                        required
                    >

                    <button type="submit">
                        Subscribe
                    </button>

                </div>

                <p class="lf-subscription-note">
                    Occasional letters. No noise.
                </p>

                <div class="lf-form-message"></div>

            </form>

            <?php
            return ob_get_clean();
        }

        ob_start();
        ?>

        <form class="lf-lead-form" data-form-id="<?php echo esc_attr($form_id); ?>">
            <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">

            <input type="hidden" name="utm_source" class="lf-utm-source">
            <input type="hidden" name="utm_medium" class="lf-utm-medium">
            <input type="hidden" name="utm_campaign" class="lf-utm-campaign">
            <input type="hidden" name="utm_term" class="lf-utm-term">
            <input type="hidden" name="utm_content" class="lf-utm-content">

            <input type="hidden" name="landing_page" class="lf-landing-page">
            <input type="hidden" name="referrer_url" class="lf-referrer-url">
            <input type="hidden" name="device_type" class="lf-device-type">
            <input type="hidden" name="browser" class="lf-browser">
            <input type="hidden" name="operating_system" class="lf-operating-system">
            <input type="hidden" name="session_id" class="lf-session-id">

            <?php foreach ($fields as $field): ?>
                <div class="lf-field">
                    <label>
                        <?php echo esc_html($field['label']); ?>
                        <?php echo !empty($field['required']) ? '<span>*</span>' : ''; ?>
                    </label>

                    <?php if ($field['type'] === 'textarea'): ?>
                        <textarea 
                            name="<?php echo esc_attr($field['name']); ?>"
                            <?php echo !empty($field['required']) ? 'required' : ''; ?>
                        ></textarea>
                    <?php else: ?>
                        <input 
                            type="<?php echo esc_attr($field['type']); ?>"
                            name="<?php echo esc_attr($field['name']); ?>"
                            <?php echo !empty($field['required']) ? 'required' : ''; ?>
                        >
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <button type="submit">Submit</button>

            <div class="lf-form-message"></div>
        </form>

        <?php
        return ob_get_clean();
    }
}