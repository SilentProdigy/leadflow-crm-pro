<?php

if (!defined('ABSPATH')) {
    exit;
}

class LF_Activator {

    public static function activate() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $forms_table = $wpdb->prefix . 'lf_forms';
        $leads_table = $wpdb->prefix . 'lf_leads';
        $notes_table = $wpdb->prefix . 'lf_lead_notes';
        $activity_table = $wpdb->prefix . 'lf_lead_activity';

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $forms_sql = "CREATE TABLE $forms_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            form_name VARCHAR(255) NOT NULL,
            fields LONGTEXT NULL,
            settings LONGTEXT NULL,
            shortcode VARCHAR(100) NULL,
            form_type VARCHAR(100) DEFAULT 'lead',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";

        $leads_sql = "CREATE TABLE $leads_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            form_id BIGINT UNSIGNED NULL,
            name VARCHAR(255) NULL,
            email VARCHAR(255) NULL,
            phone VARCHAR(100) NULL,
            message LONGTEXT NULL,
            status VARCHAR(50) DEFAULT 'new',
            source VARCHAR(255) NULL,

            utm_source VARCHAR(255) NULL,
            utm_medium VARCHAR(255) NULL,
            utm_campaign VARCHAR(255) NULL,
            utm_term VARCHAR(255) NULL,
            utm_content VARCHAR(255) NULL,

            landing_page TEXT NULL,
            referrer_url TEXT NULL,
            device_type VARCHAR(100) NULL,
            browser VARCHAR(100) NULL,
            operating_system VARCHAR(100) NULL,
            session_id VARCHAR(255) NULL,

            raw_data LONGTEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";

        $notes_sql = "CREATE TABLE $notes_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            lead_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NULL,
            note LONGTEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY lead_id (lead_id)
        ) $charset_collate;";

        $activity_sql = "CREATE TABLE $activity_table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            lead_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NULL,
            activity_type VARCHAR(100) NOT NULL,
            description LONGTEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY lead_id (lead_id)
        ) $charset_collate;";

        dbDelta($forms_sql);
        dbDelta($leads_sql);
        dbDelta($notes_sql);
        dbDelta($activity_sql);
    }
}