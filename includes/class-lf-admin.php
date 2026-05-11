<?php

if (!defined('ABSPATH')) {
    exit;
}

class LF_Admin {

    public function __construct() {
        add_action('admin_menu', [$this, 'register_admin_menu']);
        add_action('wp_ajax_lf_filter_leads', [$this, 'ajax_filter_leads']);
        add_action('admin_post_lf_export_leads', [$this, 'export_leads_csv']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    }

    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'leadflow-crm') === false) {
            return;
        }

        wp_enqueue_script(
            'chart-js',
            'https://cdn.jsdelivr.net/npm/chart.js',
            [],
            '4.4.1',
            true
        );
    }

    public function ajax_filter_leads() {
        check_ajax_referer('lf_admin_nonce', 'nonce');

        global $wpdb;

        $leads_table = $wpdb->prefix . 'lf_leads';

        $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
        $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
        $source = isset($_POST['source']) ? sanitize_text_field($_POST['source']) : '';

        $where = "WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $where .= " AND (
                name LIKE %s
                OR email LIKE %s
                OR phone LIKE %s
            )";

            $like = '%' . $wpdb->esc_like($search) . '%';

            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if (!empty($status)) {
            $where .= " AND status = %s";
            $params[] = $status;
        }

        if (!empty($source)) {
            $where .= " AND utm_source = %s";
            $params[] = $source;
        }

        $query = "SELECT * FROM $leads_table $where ORDER BY created_at DESC";

        if (!empty($params)) {
            $leads = $wpdb->get_results(
                $wpdb->prepare($query, $params)
            );
        } else {
            $leads = $wpdb->get_results($query);
        }

        ob_start();

        if ($leads) {

            foreach ($leads as $lead) {

                $view_url = admin_url(
                    'admin.php?page=leadflow-lead-view&lead_id=' . intval($lead->id)
                );

                ?>
                <tr>
                    <td><?php echo esc_html($lead->id); ?></td>

                    <td>
                        <strong>
                            <?php echo esc_html($lead->name); ?>
                        </strong>
                    </td>

                    <td><?php echo esc_html($lead->email); ?></td>

                    <td><?php echo esc_html($lead->phone); ?></td>

                    <td>
                        <?php echo esc_html(
                            ucwords(str_replace('_', ' ', $lead->status))
                        ); ?>
                    </td>

                    <td>
                        <?php echo esc_html(
                            $lead->utm_source ?: $lead->source
                        ); ?>
                    </td>

                    <td>
                        <?php echo esc_html($lead->utm_campaign); ?>
                    </td>

                    <td>
                        <?php echo esc_html($lead->device_type); ?>
                    </td>

                    <td>
                        <?php echo esc_html($lead->created_at); ?>
                    </td>

                    <td>
                        <a class="button button-small" href="<?php echo esc_url($view_url); ?>">
                            View
                        </a>
                    </td>
                </tr>
                <?php
            }

        } else {

            ?>
            <tr>
                <td colspan="10">
                    No leads found.
                </td>
            </tr>
            <?php
        }

        wp_send_json_success([
            'html' => ob_get_clean(),
        ]);
    }

    public function register_admin_menu() {
        add_menu_page(
            'LeadFlow CRM',
            'LeadFlow CRM',
            'manage_options',
            'leadflow-crm',
            [$this, 'dashboard_page'],
            'dashicons-groups',
            26
        );

        add_submenu_page(
            'leadflow-crm',
            'Leads',
            'Leads',
            'manage_options',
            'leadflow-leads',
            [$this, 'leads_page']
        );

        add_submenu_page(
            'leadflow-crm',
            'Forms',
            'Forms',
            'manage_options',
            'leadflow-forms',
            [$this, 'forms_page']
        );

        add_submenu_page(
            null,
            'View Lead',
            'View Lead',
            'manage_options',
            'leadflow-lead-view',
            [$this, 'lead_view_page']
        );

        // add_submenu_page(
        //     'leadflow-crm',
        //     'Settings',
        //     'Settings',
        //     'manage_options',
        //     'leadflow-settings',
        //     [$this, 'settings_page']
        // );
    }

    public function dashboard_page() {
        global $wpdb;

        $leads_table = $wpdb->prefix . 'lf_leads';
        $forms_table = $wpdb->prefix . 'lf_forms';

        $total_leads = (int) $wpdb->get_var("SELECT COUNT(*) FROM $leads_table");
        $new_leads = (int) $wpdb->get_var("SELECT COUNT(*) FROM $leads_table WHERE status = 'new'");
        $qualified_leads = (int) $wpdb->get_var("SELECT COUNT(*) FROM $leads_table WHERE status = 'qualified'");
        $won_leads = (int) $wpdb->get_var("SELECT COUNT(*) FROM $leads_table WHERE status = 'won'");
        $lost_leads = (int) $wpdb->get_var("SELECT COUNT(*) FROM $leads_table WHERE status = 'lost'");

        $conversion_rate = $total_leads > 0 ? round(($won_leads / $total_leads) * 100, 2) : 0;

        $leads_by_source = $wpdb->get_results("
            SELECT COALESCE(NULLIF(utm_source, ''), source, 'Unknown') AS label, COUNT(*) AS total
            FROM $leads_table
            GROUP BY label
            ORDER BY total DESC
            LIMIT 8
        ");

        $leads_by_campaign = $wpdb->get_results("
            SELECT COALESCE(NULLIF(utm_campaign, ''), 'No Campaign') AS label, COUNT(*) AS total
            FROM $leads_table
            GROUP BY label
            ORDER BY total DESC
            LIMIT 6
        ");

        $leads_by_status = $wpdb->get_results("
            SELECT status AS label, COUNT(*) AS total
            FROM $leads_table
            GROUP BY status
            ORDER BY total DESC
        ");

        $leads_by_form_type = $wpdb->get_results("
            SELECT COALESCE(f.form_type, 'Unknown') AS label, COUNT(l.id) AS total
            FROM $leads_table l
            LEFT JOIN $forms_table f ON l.form_id = f.id
            GROUP BY label
            ORDER BY total DESC
        ");

        $daily_leads = $wpdb->get_results("
            SELECT DATE(created_at) AS label, COUNT(*) AS total
            FROM $leads_table
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
            GROUP BY DATE(created_at)
            ORDER BY label ASC
        ");

        $recent_leads = $wpdb->get_results("
            SELECT *
            FROM $leads_table
            ORDER BY created_at DESC
            LIMIT 5
        ");

        $today_leads = (int) $wpdb->get_var("SELECT COUNT(*) FROM $leads_table WHERE DATE(created_at) = CURDATE()");
        $week_leads = (int) $wpdb->get_var("SELECT COUNT(*) FROM $leads_table WHERE YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)");
        $month_leads = (int) $wpdb->get_var("SELECT COUNT(*) FROM $leads_table WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");

        $export_url = wp_nonce_url(
            admin_url('admin-post.php?action=lf_export_leads'),
            'lf_export_leads_nonce'
        );

        ?>
        <div class="wrap lf-dashboard-wrap">
            <div class="lf-dashboard-header">
                <div>
                    <h1>LeadFlow CRM Dashboard</h1>
                    <p>Welcome back, <?php echo esc_html(wp_get_current_user()->display_name); ?>. Here’s what’s happening with your leads.</p>
                </div>

                <div>
                    <a href="<?php echo esc_url($export_url); ?>" class="button button-primary">Export Report</a>
                </div>
            </div>

            <div class="lf-kpi-grid">
                <?php
                $cards = [
                    ['Total Leads', $total_leads, '👥'],
                    ['New Leads', $new_leads, '➕'],
                    ['Qualified Leads', $qualified_leads, '✅'],
                    ['Won Leads', $won_leads, '🏆'],
                    ['Lost Leads', $lost_leads, '❌'],
                    ['Conversion Rate', $conversion_rate . '%', '📈'],
                ];

                foreach ($cards as $card) {
                    echo '<div class="lf-card lf-kpi-card">';
                    echo '<div class="lf-kpi-icon">' . esc_html($card[2]) . '</div>';
                    echo '<div>';
                    echo '<p>' . esc_html($card[0]) . '</p>';
                    echo '<h2>' . esc_html($card[1]) . '</h2>';
                    echo '<span>All-time data</span>';
                    echo '</div>';
                    echo '</div>';
                }
                ?>
            </div>

            <div class="lf-grid-main">
                <div class="lf-card lf-chart-large">
                    <div class="lf-card-header">
                        <h2>Leads Overview</h2>
                        <span>Last 14 days</span>
                    </div>
                    <canvas id="lfDailyLeadsChart"></canvas>
                </div>

                <div class="lf-card">
                    <div class="lf-card-header">
                        <h2>Leads by Source</h2>
                    </div>
                    <canvas id="lfSourceChart"></canvas>
                </div>

                <div class="lf-card">
                    <div class="lf-card-header">
                        <h2>Leads by Campaign</h2>
                    </div>

                    <div class="lf-campaign-list">
                        <?php foreach ($leads_by_campaign as $campaign): 
                            $percent = $total_leads > 0 ? round(($campaign->total / $total_leads) * 100, 1) : 0;
                        ?>
                            <div class="lf-progress-row">
                                <div>
                                    <strong><?php echo esc_html($campaign->label); ?></strong>
                                    <span><?php echo esc_html($percent); ?>% (<?php echo esc_html($campaign->total); ?>)</span>
                                </div>
                                <div class="lf-progress">
                                    <span style="width:<?php echo esc_attr($percent); ?>%"></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="lf-grid-secondary">
                <div class="lf-card">
                    <h2>Leads by Form Type</h2>
                    <canvas id="lfFormTypeChart"></canvas>
                </div>

                <div class="lf-card">
                    <h2>Leads by Status</h2>
                    <canvas id="lfStatusChart"></canvas>
                </div>

                <div class="lf-card lf-recent-card">
                    <div class="lf-card-header">
                        <h2>Recent Leads</h2>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=leadflow-leads')); ?>">View All →</a>
                    </div>

                    <table class="widefat striped">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Source</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_leads): ?>
                                <?php foreach ($recent_leads as $lead): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo esc_html($lead->name ?: 'Unknown'); ?></strong><br>
                                            <small><?php echo esc_html($lead->email); ?></small>
                                        </td>
                                        <td><?php echo esc_html($lead->utm_source ?: $lead->source ?: 'Unknown'); ?></td>
                                        <td>
                                            <span class="lf-status-pill lf-status-<?php echo esc_attr($lead->status); ?>">
                                                <?php echo esc_html(ucwords(str_replace('_', ' ', $lead->status))); ?>
                                            </span>
                                        </td>
                                        <td><?php echo esc_html(date('M d, Y', strtotime($lead->created_at))); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4">No recent leads.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="lf-summary-grid">
                <div class="lf-summary-item">
                    <span>Today’s Leads</span>
                    <strong><?php echo esc_html($today_leads); ?></strong>
                </div>
                <div class="lf-summary-item">
                    <span>This Week</span>
                    <strong><?php echo esc_html($week_leads); ?></strong>
                </div>
                <div class="lf-summary-item">
                    <span>This Month</span>
                    <strong><?php echo esc_html($month_leads); ?></strong>
                </div>
                <div class="lf-summary-item">
                    <span>All Time</span>
                    <strong><?php echo esc_html($total_leads); ?></strong>
                </div>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const dailyLabels = <?php echo wp_json_encode(wp_list_pluck($daily_leads, 'label')); ?>;
                const dailyTotals = <?php echo wp_json_encode(array_map('intval', wp_list_pluck($daily_leads, 'total'))); ?>;

                const sourceLabels = <?php echo wp_json_encode(wp_list_pluck($leads_by_source, 'label')); ?>;
                const sourceTotals = <?php echo wp_json_encode(array_map('intval', wp_list_pluck($leads_by_source, 'total'))); ?>;

                const formTypeLabels = <?php echo wp_json_encode(wp_list_pluck($leads_by_form_type, 'label')); ?>;
                const formTypeTotals = <?php echo wp_json_encode(array_map('intval', wp_list_pluck($leads_by_form_type, 'total'))); ?>;

                const statusLabels = <?php echo wp_json_encode(array_map(function($item) {
                    return ucwords(str_replace('_', ' ', $item->label));
                }, $leads_by_status)); ?>;
                const statusTotals = <?php echo wp_json_encode(array_map('intval', wp_list_pluck($leads_by_status, 'total'))); ?>;

                const chartColors = [
                    '#2563eb',
                    '#8b5cf6',
                    '#22c55e',
                    '#f59e0b',
                    '#ec4899',
                    '#14b8a6',
                    '#ef4444',
                    '#94a3b8'
                ];

                if (document.getElementById('lfDailyLeadsChart')) {
                    new Chart(document.getElementById('lfDailyLeadsChart'), {
                        type: 'line',
                        data: {
                            labels: dailyLabels,
                            datasets: [{
                                label: 'Total Leads',
                                data: dailyTotals,
                                borderColor: '#2563eb',
                                backgroundColor: 'rgba(37, 99, 235, 0.12)',
                                fill: true,
                                tension: 0.4,
                                pointRadius: 4
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    display: true
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true
                                }
                            }
                        }
                    });
                }

                if (document.getElementById('lfSourceChart')) {
                    new Chart(document.getElementById('lfSourceChart'), {
                        type: 'doughnut',
                        data: {
                            labels: sourceLabels,
                            datasets: [{
                                data: sourceTotals,
                                backgroundColor: chartColors,
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            cutout: '65%',
                            plugins: {
                                legend: {
                                    position: 'right'
                                }
                            }
                        }
                    });
                }

                if (document.getElementById('lfFormTypeChart')) {
                    new Chart(document.getElementById('lfFormTypeChart'), {
                        type: 'doughnut',
                        data: {
                            labels: formTypeLabels,
                            datasets: [{
                                data: formTypeTotals,
                                backgroundColor: chartColors,
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            cutout: '65%',
                            plugins: {
                                legend: {
                                    position: 'right'
                                }
                            }
                        }
                    });
                }

                if (document.getElementById('lfStatusChart')) {
                    new Chart(document.getElementById('lfStatusChart'), {
                        type: 'doughnut',
                        data: {
                            labels: statusLabels,
                            datasets: [{
                                data: statusTotals,
                                backgroundColor: chartColors,
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            cutout: '65%',
                            plugins: {
                                legend: {
                                    position: 'right'
                                }
                            }
                        }
                    });
                }
            });
            </script>
        <?php
    }

    public function leads_page() {
        global $wpdb;

        $leads_table = $wpdb->prefix . 'lf_leads';

        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        $status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
        $source = isset($_GET['source']) ? sanitize_text_field($_GET['source']) : '';

        $where = "WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $where .= " AND (name LIKE %s OR email LIKE %s OR phone LIKE %s)";
            $like = '%' . $wpdb->esc_like($search) . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if (!empty($status)) {
            $where .= " AND status = %s";
            $params[] = $status;
        }

        if (!empty($source)) {
            $where .= " AND utm_source = %s";
            $params[] = $source;
        }

        $query = "SELECT * FROM $leads_table $where ORDER BY created_at DESC";

        if (!empty($params)) {
            $leads = $wpdb->get_results($wpdb->prepare($query, $params));
        } else {
            $leads = $wpdb->get_results($query);
        }

        $sources = $wpdb->get_col("SELECT DISTINCT utm_source FROM $leads_table WHERE utm_source IS NOT NULL AND utm_source != '' ORDER BY utm_source ASC");

        echo '<div class="wrap">';
        echo '<h1>Leads</h1>';

        $export_url = wp_nonce_url(
            admin_url('admin-post.php?action=lf_export_leads'),
            'lf_export_leads_nonce'
        );

        echo '<p>';
        echo '<a href="' . esc_url($export_url) . '" class="button button-primary">Export CSV</a>';
        echo '</p>';

        echo '<form method="get" style="margin-bottom:16px;" class="lf-leads-filter-form">';
        echo '<input type="hidden" name="page" value="leadflow-leads">';

        echo '<input 
            type="search" 
            id="lf-lead-search" 
            name="s" 
            placeholder="Search name, email, phone" 
            value="' . esc_attr($search) . '" 
            style="min-width:260px;"
        > ';

        echo '<select name="status" style="vertical-align: top !important;">';
        echo '<option value="">All Statuses</option>';

        $statuses = [
            'new' => 'New',
            'contacted' => 'Contacted',
            'qualified' => 'Qualified',
            'proposal_sent' => 'Proposal Sent',
            'won' => 'Won',
            'lost' => 'Lost',
            'spam' => 'Spam',
        ];

        foreach ($statuses as $key => $label) {
            echo '<option value="' . esc_attr($key) . '" ' . selected($status, $key, false) . '>' . esc_html($label) . '</option>';
        }

        echo '</select> ';

        echo '<select name="source" style="vertical-align: top !important;">';
        echo '<option value="">All Sources</option>';

        foreach ($sources as $src) {
            echo '<option value="' . esc_attr($src) . '" ' . selected($source, $src, false) . '>' . esc_html($src) . '</option>';
        }

        echo '</select> ';

        echo '<button class="button button-primary">Filter</button> ';
        echo '<a href="' . esc_url(admin_url('admin.php?page=leadflow-leads')) . '" class="button">Reset</a>';
        echo '</form>';

        echo '<table class="widefat striped">';
        echo '<thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Source</th>
                    <th>Campaign</th>
                    <th>Device</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>';

        echo '<tbody id="lf-leads-table-body">';

        if ($leads) {
            foreach ($leads as $lead) {
                $view_url = admin_url('admin.php?page=leadflow-lead-view&lead_id=' . intval($lead->id));

                echo '<tr>';
                echo '<td>' . esc_html($lead->id) . '</td>';
                echo '<td><strong>' . esc_html($lead->name) . '</strong></td>';
                echo '<td>' . esc_html($lead->email) . '</td>';
                echo '<td>' . esc_html($lead->phone) . '</td>';
                echo '<td>' . esc_html(ucwords(str_replace('_', ' ', $lead->status))) . '</td>';
                echo '<td>' . esc_html($lead->utm_source ?: $lead->source) . '</td>';
                echo '<td>' . esc_html($lead->utm_campaign) . '</td>';
                echo '<td>' . esc_html($lead->device_type) . '</td>';
                echo '<td>' . esc_html($lead->created_at) . '</td>';
                echo '<td><a class="button button-small" href="' . esc_url($view_url) . '">View</a></td>';
                echo '</tr>';
            }
        } else {
            echo '<tr><td colspan="10">No leads found.</td></tr>';
        }

        echo '</tbody>';
        echo '</table>';

        ?>
            <script>
            document.addEventListener('DOMContentLoaded', function () {

                const searchInput = document.getElementById('lf-lead-search');
                const statusFilter = document.querySelector('select[name="status"]');
                const sourceFilter = document.querySelector('select[name="source"]');
                const tableBody = document.getElementById('lf-leads-table-body');

                let typingTimer;

                function fetchLeads() {

                    const formData = new FormData();

                    formData.append('action', 'lf_filter_leads');

                    formData.append(
                        'nonce',
                        '<?php echo wp_create_nonce('lf_admin_nonce'); ?>'
                    );

                    formData.append('search', searchInput.value);
                    formData.append('status', statusFilter.value);
                    formData.append('source', sourceFilter.value);

                    fetch(ajaxurl, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(response => {

                        if (response.success) {
                            tableBody.innerHTML = response.data.html;
                        }
                    });
                }

                searchInput.addEventListener('input', function () {

                    clearTimeout(typingTimer);

                    typingTimer = setTimeout(function () {
                        fetchLeads();
                    }, 300);
                });

                statusFilter.addEventListener('change', fetchLeads);

                sourceFilter.addEventListener('change', fetchLeads);

            });
            </script>
        <?php

        echo '</div>';
    }

    public function forms_page() {
        global $wpdb;

        $forms_table = $wpdb->prefix . 'lf_forms';

        if (isset($_GET['lf_delete_form'])) {
            $form_id = intval($_GET['lf_delete_form']);

            if (
                $form_id &&
                isset($_GET['_wpnonce']) &&
                wp_verify_nonce($_GET['_wpnonce'], 'lf_delete_form_' . $form_id)
            ) {
                $wpdb->delete(
                    $forms_table,
                    ['id' => $form_id],
                    ['%d']
                );

                echo '<div class="notice notice-success"><p>Form deleted successfully.</p></div>';
            } else {
                echo '<div class="notice notice-error"><p>Invalid delete request.</p></div>';
            }
        }

        if (isset($_POST['lf_create_form'])) {
            check_admin_referer('lf_create_form_nonce');

            $form_name = sanitize_text_field($_POST['form_name']);
            $form_type = isset($_POST['form_type']) ? sanitize_key($_POST['form_type']) : 'lead';

            $default_fields = $this->get_default_fields_by_type($form_type);

            $wpdb->insert($forms_table, [
                'form_name' => $form_name,
                'form_type' => $form_type,
                'fields' => wp_json_encode($default_fields),
                'settings' => wp_json_encode([]),
            ]);

            echo '<div class="notice notice-success"><p>Form created successfully.</p></div>';
        }

        $forms = $wpdb->get_results("SELECT * FROM $forms_table ORDER BY created_at DESC");

        echo '<div class="wrap">';
        echo '<h1>Forms</h1>';

        echo '<form method="post" style="background:#fff;padding:20px;border:1px solid #ddd;margin-bottom:20px;max-width:500px;">';
        wp_nonce_field('lf_create_form_nonce');
        echo '<h2>Create New Form</h2>';
        echo '<input type="text" name="form_name" placeholder="Form Name" required style="width:100%;margin-bottom:10px;">';
        echo '<select name="form_type" required style="width:100%;margin-bottom:10px;">';
        echo '<option value="lead">Lead Form</option>';
        echo '<option value="subscription">Subscription Form</option>';
        echo '<option value="newsletter">Newsletter Form</option>';
        echo '<option value="contact">Contact Form</option>';
        echo '<option value="booking">Booking Form</option>';
        echo '<option value="quote">Quote Request Form</option>';
        echo '<option value="event">Event Registration Form</option>';
        echo '<option value="custom">Custom Form</option>';
        echo '</select>';
        echo '<button type="submit" name="lf_create_form" class="button button-primary">Create Form</button>';
        echo '</form>';

        echo '<table class="widefat striped">';
        echo '<thead>
                <tr>
                    <th>ID</th>
                    <th>Form Name</th>
                    <th>Type</th>
                    <th>Shortcode</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
              </thead>';
        echo '<tbody>';

        if ($forms) {
            foreach ($forms as $form) {
                $delete_url = wp_nonce_url(
                    admin_url('admin.php?page=leadflow-forms&lf_delete_form=' . intval($form->id)),
                    'lf_delete_form_' . intval($form->id)
                );

                $shortcode = '[leadflow_form id="' . intval($form->id) . '"]';

                echo '<tr>';
                echo '<td>' . esc_html($form->id) . '</td>';
                echo '<td>' . esc_html($form->form_name) . '</td>';
                echo '<td>' . esc_html(ucwords(str_replace('_', ' ', $form->form_type))) . '</td>';
                echo '<td><code>' . esc_html($shortcode) . '</code></td>';
                echo '<td>' . esc_html($form->created_at) . '</td>';
                echo '<td>
                        <a 
                            href="' . esc_url($delete_url) . '" 
                            class="button button-small button-link-delete"
                            onclick="return confirm(\'Are you sure you want to delete this form?\');"
                        >
                            Delete
                        </a>
                    </td>';
                echo '</tr>';
            }
        } else {
            echo '<tr><td colspan="6">No forms found.</td></tr>';
        }

        echo '</tbody>';
        echo '</table>';
        echo '</div>';
    }

    public function lead_view_page() {
        global $wpdb;

        $leads_table = $wpdb->prefix . 'lf_leads';
        $notes_table = $wpdb->prefix . 'lf_lead_notes';
        $activity_table = $wpdb->prefix . 'lf_lead_activity';

        $lead_id = isset($_GET['lead_id']) ? intval($_GET['lead_id']) : 0;

        if (!$lead_id) {
            wp_die('Invalid lead ID.');
        }

        $lead = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $leads_table WHERE id = %d", $lead_id)
        );

        if (!$lead) {
            wp_die('Lead not found.');
        }

        if (isset($_POST['lf_update_status'])) {
            check_admin_referer('lf_update_status_nonce');

            $old_status = $lead->status;
            $new_status = sanitize_text_field($_POST['status']);

            $wpdb->update(
                $leads_table,
                ['status' => $new_status],
                ['id' => $lead_id]
            );

            $wpdb->insert($activity_table, [
                'lead_id' => $lead_id,
                'user_id' => get_current_user_id(),
                'activity_type' => 'status_changed',
                'description' => 'Status changed from ' . $old_status . ' to ' . $new_status,
            ]);

            echo '<div class="notice notice-success"><p>Status updated.</p></div>';

            $lead = $wpdb->get_row(
                $wpdb->prepare("SELECT * FROM $leads_table WHERE id = %d", $lead_id)
            );
        }

        if (isset($_POST['lf_add_note'])) {
            check_admin_referer('lf_add_note_nonce');

            $note = sanitize_textarea_field($_POST['note']);

            if (!empty($note)) {
                $wpdb->insert($notes_table, [
                    'lead_id' => $lead_id,
                    'user_id' => get_current_user_id(),
                    'note' => $note,
                ]);

                $wpdb->insert($activity_table, [
                    'lead_id' => $lead_id,
                    'user_id' => get_current_user_id(),
                    'activity_type' => 'note_added',
                    'description' => 'Internal note added.',
                ]);

                echo '<div class="notice notice-success"><p>Note added.</p></div>';
            }
        }

        $notes = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM $notes_table WHERE lead_id = %d ORDER BY created_at DESC", $lead_id)
        );

        $activities = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM $activity_table WHERE lead_id = %d ORDER BY created_at DESC", $lead_id)
        );

        $raw_data = json_decode($lead->raw_data, true);

        echo '<div class="wrap">';
        echo '<h1>Lead Profile</h1>';

        echo '<p><a href="' . esc_url(admin_url('admin.php?page=leadflow-leads')) . '" class="button">&larr; Back to Leads</a></p>';

        echo '<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;align-items:start;">';

        echo '<div>';

        echo '<div class="postbox" style="padding:20px;">';
        echo '<h2>Lead Information</h2>';
        echo '<p><strong>Name:</strong> ' . esc_html($lead->name) . '</p>';
        echo '<p><strong>Email:</strong> <a href="mailto:' . esc_attr($lead->email) . '">' . esc_html($lead->email) . '</a></p>';
        echo '<p><strong>Phone:</strong> ' . esc_html($lead->phone) . '</p>';
        echo '<p><strong>Message:</strong><br>' . nl2br(esc_html($lead->message)) . '</p>';
        echo '<p><strong>Status:</strong> ' . esc_html(ucwords(str_replace('_', ' ', $lead->status))) . '</p>';
        echo '<p><strong>Submitted:</strong> ' . esc_html($lead->created_at) . '</p>';
        echo '</div>';

        echo '<div class="postbox" style="padding:20px;">';
        echo '<h2>Attribution Data</h2>';
        echo '<p><strong>Source:</strong> ' . esc_html($lead->utm_source ?: $lead->source) . '</p>';
        echo '<p><strong>Medium:</strong> ' . esc_html($lead->utm_medium) . '</p>';
        echo '<p><strong>Campaign:</strong> ' . esc_html($lead->utm_campaign) . '</p>';
        echo '<p><strong>Term:</strong> ' . esc_html($lead->utm_term) . '</p>';
        echo '<p><strong>Content:</strong> ' . esc_html($lead->utm_content) . '</p>';
        echo '<p><strong>Landing Page:</strong><br><a href="' . esc_url($lead->landing_page) . '" target="_blank">' . esc_html($lead->landing_page) . '</a></p>';
        echo '<p><strong>Referrer:</strong><br>' . esc_html($lead->referrer_url) . '</p>';
        echo '<p><strong>Device:</strong> ' . esc_html($lead->device_type) . '</p>';
        echo '<p><strong>Browser:</strong> ' . esc_html($lead->browser) . '</p>';
        echo '<p><strong>OS:</strong> ' . esc_html($lead->operating_system) . '</p>';
        echo '<p><strong>Session ID:</strong> ' . esc_html($lead->session_id) . '</p>';
        echo '</div>';

        if (!empty($raw_data)) {
            echo '<div class="postbox" style="padding:20px;">';
            echo '<h2>Raw Form Data</h2>';
            echo '<table class="widefat striped">';
            foreach ($raw_data as $key => $value) {
                echo '<tr>';
                echo '<th>' . esc_html($key) . '</th>';
                echo '<td>' . esc_html($value) . '</td>';
                echo '</tr>';
            }
            echo '</table>';
            echo '</div>';
        }

        echo '</div>';

        echo '<div>';

        echo '<div class="postbox" style="padding:20px;">';
        echo '<h2>Update Status</h2>';
        echo '<form method="post">';
        wp_nonce_field('lf_update_status_nonce');

        echo '<select name="status" style="width:100%;margin-bottom:10px;">';

        $statuses = [
            'new' => 'New',
            'contacted' => 'Contacted',
            'qualified' => 'Qualified',
            'proposal_sent' => 'Proposal Sent',
            'won' => 'Won',
            'lost' => 'Lost',
            'spam' => 'Spam',
        ];

        foreach ($statuses as $key => $label) {
            echo '<option value="' . esc_attr($key) . '" ' . selected($lead->status, $key, false) . '>' . esc_html($label) . '</option>';
        }

        echo '</select>';
        echo '<button type="submit" name="lf_update_status" class="button button-primary" style="width:100%;">Update Status</button>';
        echo '</form>';
        echo '</div>';

        echo '<div class="postbox" style="padding:20px;">';
        echo '<h2>Add Note</h2>';
        echo '<form method="post">';
        wp_nonce_field('lf_add_note_nonce');
        echo '<textarea name="note" rows="5" style="width:100%;" placeholder="Add internal note..."></textarea>';
        echo '<button type="submit" name="lf_add_note" class="button button-primary" style="width:100%;margin-top:10px;">Add Note</button>';
        echo '</form>';
        echo '</div>';

        echo '<div class="postbox" style="padding:20px;">';
        echo '<h2>Notes</h2>';

        if ($notes) {
            foreach ($notes as $note) {
                $user = get_userdata($note->user_id);
                echo '<div style="border-bottom:1px solid #ddd;padding:10px 0;">';
                echo '<p>' . nl2br(esc_html($note->note)) . '</p>';
                echo '<small>By ' . esc_html($user ? $user->display_name : 'Unknown') . ' — ' . esc_html($note->created_at) . '</small>';
                echo '</div>';
            }
        } else {
            echo '<p>No notes yet.</p>';
        }

        echo '</div>';

        echo '<div class="postbox" style="padding:20px;">';
        echo '<h2>Activity Timeline</h2>';

        if ($activities) {
            foreach ($activities as $activity) {
                echo '<div style="border-left:3px solid #2271b1;padding-left:10px;margin-bottom:12px;">';
                echo '<strong>' . esc_html(ucwords(str_replace('_', ' ', $activity->activity_type))) . '</strong>';
                echo '<p style="margin:4px 0;">' . esc_html($activity->description) . '</p>';
                echo '<small>' . esc_html($activity->created_at) . '</small>';
                echo '</div>';
            }
        } else {
            echo '<p>No activity yet.</p>';
        }

        echo '</div>';

        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    public function settings_page() {
        if (isset($_POST['lf_save_settings'])) {
            check_admin_referer('lf_save_settings_nonce');

            update_option('lf_notification_email', sanitize_email($_POST['lf_notification_email']));
            update_option('lf_enable_admin_email', isset($_POST['lf_enable_admin_email']) ? 'yes' : 'no');
            update_option('lf_enable_user_email', isset($_POST['lf_enable_user_email']) ? 'yes' : 'no');

            update_option('lf_admin_email_subject', sanitize_text_field($_POST['lf_admin_email_subject']));
            update_option('lf_user_email_subject', sanitize_text_field($_POST['lf_user_email_subject']));
            update_option('lf_user_email_message', wp_kses_post($_POST['lf_user_email_message']));

            echo '<div class="notice notice-success"><p>Settings saved.</p></div>';
        }

        $notification_email = get_option('lf_notification_email', get_option('admin_email'));
        $enable_admin_email = get_option('lf_enable_admin_email', 'yes');
        $enable_user_email = get_option('lf_enable_user_email', 'no');
        $admin_subject = get_option('lf_admin_email_subject', 'New Lead Submitted');
        $user_subject = get_option('lf_user_email_subject', 'Thank you for your inquiry');
        $user_message = get_option('lf_user_email_message', 'Hi {name},<br><br>Thank you for your inquiry. We have received your message and will contact you soon.');

        echo '<div class="wrap">';
        echo '<h1>LeadFlow Settings</h1>';

        echo '<form method="post" style="max-width:800px;background:#fff;padding:24px;border:1px solid #ddd;">';
        wp_nonce_field('lf_save_settings_nonce');

        echo '<h2>Email Notifications</h2>';

        echo '<p>';
        echo '<label><strong>Notification Email</strong></label><br>';
        echo '<input type="email" name="lf_notification_email" value="' . esc_attr($notification_email) . '" style="width:100%;">';
        echo '</p>';

        echo '<p>';
        echo '<label>';
        echo '<input type="checkbox" name="lf_enable_admin_email" value="yes" ' . checked($enable_admin_email, 'yes', false) . '> ';
        echo 'Send admin notification email';
        echo '</label>';
        echo '</p>';

        echo '<p>';
        echo '<label><strong>Admin Email Subject</strong></label><br>';
        echo '<input type="text" name="lf_admin_email_subject" value="' . esc_attr($admin_subject) . '" style="width:100%;">';
        echo '</p>';

        echo '<hr>';

        echo '<p>';
        echo '<label>';
        echo '<input type="checkbox" name="lf_enable_user_email" value="yes" ' . checked($enable_user_email, 'yes', false) . '> ';
        echo 'Send confirmation email to lead';
        echo '</label>';
        echo '</p>';

        echo '<p>';
        echo '<label><strong>User Email Subject</strong></label><br>';
        echo '<input type="text" name="lf_user_email_subject" value="' . esc_attr($user_subject) . '" style="width:100%;">';
        echo '</p>';

        echo '<p>';
        echo '<label><strong>User Email Message</strong></label><br>';
        echo '<textarea name="lf_user_email_message" rows="8" style="width:100%;">' . esc_textarea($user_message) . '</textarea>';
        echo '</p>';

        echo '<p><strong>Available placeholders:</strong></p>';
        echo '<code>{name}</code> <code>{email}</code> <code>{phone}</code> <code>{message}</code>';

        echo '<p style="margin-top:20px;">';
        echo '<button type="submit" name="lf_save_settings" class="button button-primary">Save Settings</button>';
        echo '</p>';

        echo '</form>';
        echo '</div>';
    }

    public function export_leads_csv() {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized.');
        }

        check_admin_referer('lf_export_leads_nonce');

        global $wpdb;

        $leads_table = $wpdb->prefix . 'lf_leads';
        $leads = $wpdb->get_results("SELECT * FROM $leads_table ORDER BY created_at DESC", ARRAY_A);

        if (ob_get_length()) {
            ob_end_clean();
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=leadflow-leads-' . date('Y-m-d') . '.csv');

        $output = fopen('php://output', 'w');

        fputcsv($output, [
            'ID',
            'Name',
            'Email',
            'Phone',
            'Message',
            'Status',
            'Source',
            'Medium',
            'Campaign',
            'Term',
            'Content',
            'Landing Page',
            'Referrer URL',
            'Device',
            'Browser',
            'OS',
            'Session ID',
            'Date Created'
        ]);

        foreach ($leads as $lead) {
            fputcsv($output, [
                $lead['id'],
                $lead['name'],
                $lead['email'],
                $lead['phone'],
                $lead['message'],
                $lead['status'],
                $lead['utm_source'] ?: $lead['source'],
                $lead['utm_medium'],
                $lead['utm_campaign'],
                $lead['utm_term'],
                $lead['utm_content'],
                $lead['landing_page'],
                $lead['referrer_url'],
                $lead['device_type'],
                $lead['browser'],
                $lead['operating_system'],
                $lead['session_id'],
                $lead['created_at'],
            ]);
        }

        fclose($output);
        exit;
    }

    private function get_default_fields_by_type($form_type) {
        $fields = [
            'lead' => [
                ['type' => 'text', 'name' => 'name', 'label' => 'Full Name', 'required' => true],
                ['type' => 'email', 'name' => 'email', 'label' => 'Email Address', 'required' => true],
                ['type' => 'text', 'name' => 'phone', 'label' => 'Phone Number', 'required' => false],
                ['type' => 'textarea', 'name' => 'message', 'label' => 'Message', 'required' => false],
            ],

            'subscription' => [
                ['type' => 'text', 'name' => 'name', 'label' => 'Full Name', 'required' => true],
                ['type' => 'email', 'name' => 'email', 'label' => 'Email Address', 'required' => true],
                ['type' => 'text', 'name' => 'plan', 'label' => 'Interested Plan', 'required' => false],
            ],

            'newsletter' => [
                ['type' => 'email', 'name' => 'email', 'label' => 'Email Address', 'required' => true],
                ['type' => 'hidden', 'name' => 'newsletter_signup', 'required' => false],
            ],

            'contact' => [
                ['type' => 'text', 'name' => 'name', 'label' => 'Full Name', 'required' => true],
                ['type' => 'email', 'name' => 'email', 'label' => 'Email Address', 'required' => true],
                ['type' => 'text', 'name' => 'subject', 'label' => 'Subject', 'required' => false],
                ['type' => 'textarea', 'name' => 'message', 'label' => 'Message', 'required' => true],
            ],

            'booking' => [
                ['type' => 'text', 'name' => 'name', 'label' => 'Full Name', 'required' => true],
                ['type' => 'email', 'name' => 'email', 'label' => 'Email Address', 'required' => true],
                ['type' => 'text', 'name' => 'phone', 'label' => 'Phone Number', 'required' => true],
                ['type' => 'date', 'name' => 'preferred_date', 'label' => 'Preferred Date', 'required' => true],
                ['type' => 'textarea', 'name' => 'message', 'label' => 'Booking Details', 'required' => false],
            ],

            'quote' => [
                ['type' => 'text', 'name' => 'name', 'label' => 'Full Name', 'required' => true],
                ['type' => 'email', 'name' => 'email', 'label' => 'Email Address', 'required' => true],
                ['type' => 'text', 'name' => 'phone', 'label' => 'Phone Number', 'required' => false],
                ['type' => 'text', 'name' => 'service', 'label' => 'Service Needed', 'required' => true],
                ['type' => 'textarea', 'name' => 'message', 'label' => 'Project Details', 'required' => false],
            ],

            'event' => [
                ['type' => 'text', 'name' => 'name', 'label' => 'Full Name', 'required' => true],
                ['type' => 'email', 'name' => 'email', 'label' => 'Email Address', 'required' => true],
                ['type' => 'text', 'name' => 'phone', 'label' => 'Phone Number', 'required' => false],
                ['type' => 'number', 'name' => 'attendees', 'label' => 'Number of Attendees', 'required' => true],
            ],

            'custom' => [
                ['type' => 'text', 'name' => 'name', 'label' => 'Full Name', 'required' => true],
                ['type' => 'email', 'name' => 'email', 'label' => 'Email Address', 'required' => true],
            ],
        ];

        return $fields[$form_type] ?? $fields['lead'];
    }
}