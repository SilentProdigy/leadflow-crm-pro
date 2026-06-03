<?php
/**
 * Plugin Name: LeadFlow CRM Pro
 * Description: Premium WordPress lead tracker with forms, lead listing, and attribution tracking.
 * Version: 2.4.0
 * Author: Anthony Mark Lopez
 * Text Domain: leadflow-crm-pro
 */

if (!defined('ABSPATH')) {
    exit;
}

define('LF_CRM_VERSION', '1.0.0');
define('LF_CRM_PATH', plugin_dir_path(__FILE__));
define('LF_CRM_URL', plugin_dir_url(__FILE__));

require_once LF_CRM_PATH . 'includes/class-lf-activator.php';
require_once LF_CRM_PATH . 'includes/class-lf-admin.php';
require_once LF_CRM_PATH . 'includes/class-lf-forms.php';
require_once LF_CRM_PATH . 'includes/class-lf-leads.php';

register_activation_hook(__FILE__, ['LF_Activator', 'activate']);

function lf_crm_init_plugin() {
    new LF_Admin();
    new LF_Forms();
    new LF_Leads();
}
add_action('plugins_loaded', 'lf_crm_init_plugin');

add_action('wp_mail_failed', function ($wp_error) {
    error_log('LeadFlow Mail Error: ' . print_r($wp_error->get_error_message(), true));
});