<?php

if (!defined('ABSPATH')) {
    exit;
}

class LF_Leads {

    public function __construct() {
        add_action('wp_ajax_lf_submit_lead', [$this, 'submit_lead']);
        add_action('wp_ajax_nopriv_lf_submit_lead', [$this, 'submit_lead']);
    }

    public function submit_lead() {
        check_ajax_referer('lf_submit_lead_nonce', 'nonce');

        global $wpdb;

        $leads_table = $wpdb->prefix . 'lf_leads';

        $form_id = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;

        $forms_table = $wpdb->prefix . 'lf_forms';

        $form_type = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT form_type FROM $forms_table WHERE id = %d",
                $form_id
            )
        );

        $form_type = $form_type ?: 'lead';

        $name = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
        $message = isset($_POST['message']) ? sanitize_textarea_field($_POST['message']) : '';


        $utm_source = isset($_POST['utm_source']) ? sanitize_text_field($_POST['utm_source']) : '';
        $utm_medium = isset($_POST['utm_medium']) ? sanitize_text_field($_POST['utm_medium']) : '';
        $utm_campaign = isset($_POST['utm_campaign']) ? sanitize_text_field($_POST['utm_campaign']) : '';
        $utm_term = isset($_POST['utm_term']) ? sanitize_text_field($_POST['utm_term']) : '';
        $utm_content = isset($_POST['utm_content']) ? sanitize_text_field($_POST['utm_content']) : '';

        $landing_page = isset($_POST['landing_page']) ? esc_url_raw($_POST['landing_page']) : '';
        $referrer_url = isset($_POST['referrer_url']) ? esc_url_raw($_POST['referrer_url']) : '';
        $device_type = isset($_POST['device_type']) ? sanitize_text_field($_POST['device_type']) : '';
        $browser = isset($_POST['browser']) ? sanitize_text_field($_POST['browser']) : '';
        $operating_system = isset($_POST['operating_system']) ? sanitize_text_field($_POST['operating_system']) : '';
        $session_id = isset($_POST['session_id']) ? sanitize_text_field($_POST['session_id']) : '';

        if ($form_type === 'newsletter') {
            if (empty($email)) {
                wp_send_json_error([
                    'message' => 'Email address is required.',
                ]);
            }

            if (empty($name)) {
                $name = 'Newsletter Subscriber';
            }
        } else {
            if (empty($name) || empty($email)) {
                wp_send_json_error([
                    'message' => 'Name and email are required.',
                ]);
            }
        }

        $raw_data = [];

        foreach ($_POST as $key => $value) {
            if (in_array($key, ['action', 'nonce'], true)) {
                continue;
            }

            $raw_data[sanitize_key($key)] = sanitize_text_field(wp_unslash($value));
        }

        $inserted = $wpdb->insert($leads_table, [
            'form_id' => $form_id,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'message' => $message,
            'status' => 'new',
            'source' => $utm_source ?: 'website',

            'utm_source' => $utm_source,
            'utm_medium' => $utm_medium,
            'utm_campaign' => $utm_campaign,
            'utm_term' => $utm_term,
            'utm_content' => $utm_content,

            'landing_page' => $landing_page,
            'referrer_url' => $referrer_url,
            'device_type' => $device_type,
            'browser' => $browser,
            'operating_system' => $operating_system,
            'session_id' => $session_id,

            'raw_data' => wp_json_encode($raw_data),
        ]);

        if (!$inserted) {
            wp_send_json_error([
                'message' => 'Failed to save lead.',
            ]);
        }

        $lead_id = $wpdb->insert_id;

        $activity_table = $wpdb->prefix . 'lf_lead_activity';

        $wpdb->insert($activity_table, [
            'lead_id' => $lead_id,
            'user_id' => 0,
            'activity_type' => 'lead_created',
            'description' => 'Lead submitted from website form.',
        ]);

        $admin_email_enabled = get_option('lf_enable_admin_email', 'yes');
        $user_email_enabled = get_option('lf_enable_user_email', 'no');

        $notification_email = get_option('lf_notification_email', get_option('admin_email'));
        $admin_subject = get_option('lf_admin_email_subject', 'New Lead Submitted');

        if ($admin_email_enabled === 'yes') {
            $admin_body = "New lead received:\n\n";
            $admin_body .= "Name: $name\n";
            $admin_body .= "Email: $email\n";
            $admin_body .= "Phone: $phone\n";
            $admin_body .= "Message: $message\n\n";
            $admin_body .= "Source: $utm_source\n";
            $admin_body .= "Campaign: $utm_campaign\n";
            $admin_body .= "Medium: $utm_medium\n";
            $admin_body .= "Landing Page: $landing_page\n";

            wp_mail(
                $notification_email,
                $admin_subject,
                $admin_body
            );
        }

        if ($user_email_enabled === 'yes' && !empty($email)) {
            $user_subject = get_option('lf_user_email_subject', 'Thank you for your inquiry');
            $user_message_template = get_option('lf_user_email_message', 'Hi {name},<br><br>Thank you for your inquiry. We have received your message and will contact you soon.');

            $replacements = [
                '{name}' => $name,
                '{email}' => $email,
                '{phone}' => $phone,
                '{message}' => nl2br(esc_html($message)),
            ];

            $user_body = strtr($user_message_template, $replacements);

            wp_mail(
                $email,
                $user_subject,
                $user_body,
                ['Content-Type: text/html; charset=UTF-8']
            );
        }

        wp_send_json_success([
            'message' => 'Thank you! Your inquiry has been submitted.',
        ]);
    }
}