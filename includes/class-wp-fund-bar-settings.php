<?php
if ( ! defined('ABSPATH') ) {
    exit; // Exit if accessed directly
}

if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class WP_Fund_Bar_Settings {

    private $general_options;
    private $payments_options;

    public function __construct() {
        // Create the settings page
        add_action('admin_menu', [ $this, 'add_plugin_page' ]);

        // Register settings/fields
        add_action('admin_init', [ $this, 'page_init_general' ]);
        add_action('admin_init', [ $this, 'page_init_payments' ]);

        // Enqueue the color picker only on our settings page
        add_action('admin_enqueue_scripts', [ $this, 'enqueue_color_picker' ]);
    }

    public function add_plugin_page() {
        add_options_page(
            'Donation Bar Settings', // Page title
            'Fundraising Bar Pro',   // Menu title
            'manage_options',        // Capability
            'wp-fund-bar',           // Slug
            [ $this, 'create_admin_page' ] // Callback
        );
    }

    public function create_admin_page() {
        // Fetch options from DB
        $this->general_options  = get_option('wp_fund_bar_options_general', []);
        $this->payments_options = get_option('wp_fund_bar_options_payments', []);
        $this->donors_options   = get_option('wp_fund_bar_options_donors', []);

        // Active tab
        $active_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'general';
        ?>
        <div class="wrap">
            <h1>Fundraising Bar Pro Settings</h1>
            <?php settings_errors(); ?>

            <h2 class="nav-tab-wrapper">
                <a href="?page=wp-fund-bar&tab=general"
                   class="nav-tab <?php echo $active_tab === 'general' ? 'nav-tab-active' : ''; ?>">
                   General
                </a>
                <a href="?page=wp-fund-bar&tab=payments"
                   class="nav-tab <?php echo $active_tab === 'payments' ? 'nav-tab-active' : ''; ?>">
                   Payments
                </a>
                <a href="?page=wp-fund-bar&tab=donors"
                   class="nav-tab <?php echo $active_tab === 'donors' ? 'nav-tab-active' : ''; ?>">
                   Donors
                </a>
            </h2>

            <form method="post" action="options.php">
                <?php
                if ( $active_tab === 'general' ) {
                    settings_fields('wp_fund_bar_general_group');
                    do_settings_sections('wp-fund-bar-general');
                } elseif ( $active_tab === 'payments' ) {
                    settings_fields('wp_fund_bar_payments_group');
                    do_settings_sections('wp-fund-bar-payments');
                } elseif ( $active_tab === 'donors' ) {
                    $this->display_donor_data();
                } else {
                    // Fallback for invalid or unhandled tabs
                    echo '<p>Select a valid tab to view its settings.</p>';
                }

                // Show "Save Changes" button if on General or Payments
                if ( $active_tab === 'general' || $active_tab === 'payments' ) {
                    submit_button();
                }
                ?>
            </form>
        </div>

        <!-- Inline script for color picker + Media Library uploader -->
        <script type="text/javascript">
        jQuery(document).ready(function($){
            // WP Color Picker
            $('.wp-fund-bar-color-picker').wpColorPicker({
                change: function(event, ui) {
                    var newColor = ui.color.toString();
                    if ($(event.target).attr('id') === 'background_color') {
                        $('#wp-fund-bar-preview').css('background', newColor);
                    } else if ($(event.target).attr('id') === 'text_color') {
                        $('#wp-fund-bar-preview').css('color', newColor);
                    }
                }
            });

            // Live update Title
            $('#title').on('input', function(){
                $('#wp-fund-bar-preview strong').text($(this).val());
            });

            // Live update Description
            $('#description').on('input', function(){
                var desc = $(this).val().replace(/\n/g, '<br>');
                $('#wp-fund-bar-preview .description-text').html(desc);
            });

            // Live update Text Size
            $('#text_size').on('change', function(){
                var newSize = $(this).val();
                $('#wp-fund-bar-preview').css('font-size', newSize);
            });

            // Media Library for Logo Upload
            $('.wp-fund-bar-upload-button').on('click', function(e){
                e.preventDefault();
                var button    = $(this);
                var textField = $(button.data('target'));

                // Create the media frame
                var fileFrame = wp.media({
                    title: 'Select or Upload Logo',
                    button: { text: 'Use this image' },
                    multiple: false
                });

                fileFrame.on('select', function() {
                    var attachment = fileFrame.state().get('selection').first().toJSON();
                    textField.val(attachment.url);
                });

                fileFrame.open();
            });
        });
        </script>
        <?php
    }

    public function display_donor_data() {
        $donor_list_table = new Donor_List_Table();
        $donor_list_table->prepare_items();
        // Display the table
        $donor_list_table->display();
    }

    /*-------------------------------------------
     *  GENERAL TAB
     *-------------------------------------------*/
    public function page_init_general() {
        register_setting(
            'wp_fund_bar_general_group',
            'wp_fund_bar_options_general',
            [ $this, 'sanitize_general' ]
        );

        add_settings_section(
            'wp_fund_bar_general_section',
            'General Settings',
            null,
            'wp-fund-bar-general'
        );

        // Title
        add_settings_field(
            'title',
            'Bar Title',
            [ $this, 'title_callback' ],
            'wp-fund-bar-general',
            'wp_fund_bar_general_section'
        );

        // Description
        add_settings_field(
            'description',
            'Bar Description',
            [ $this, 'description_callback' ],
            'wp-fund-bar-general',
            'wp_fund_bar_general_section'
        );

        // Background Color
        add_settings_field(
            'background_color',
            'Background Color',
            [ $this, 'background_color_callback' ],
            'wp-fund-bar-general',
            'wp_fund_bar_general_section'
        );

        // Text Color
        add_settings_field(
            'text_color',
            'Text Color',
            [ $this, 'text_color_callback' ],
            'wp-fund-bar-general',
            'wp_fund_bar_general_section'
        );

        // Text Size
        add_settings_field(
            'text_size',
            'Text Size',
            [ $this, 'text_size_callback' ],
            'wp-fund-bar-general',
            'wp_fund_bar_general_section'
        );

        // Bar Position
        add_settings_field(
            'position',
            'Bar Position',
            [ $this, 'position_callback' ],
            'wp-fund-bar-general',
            'wp_fund_bar_general_section'
        );

        // Preferred Amount
        add_settings_field(
            'preferred_amount',
            'Preferred Donation Amount',
            [ $this, 'preferred_amount_callback' ],
            'wp-fund-bar-general',
            'wp_fund_bar_general_section'
        );

        // Organization Logo
        add_settings_field(
            'org_logo',
            'Organization Logo',
            [ $this, 'org_logo_callback' ],
            'wp-fund-bar-general',
            'wp_fund_bar_general_section'
        );

        /**
         * =========================================
         * NEW FIELDS: Progress Bar Settings
         * =========================================
         */
        // Enable Progress Bar
        add_settings_field(
            'enable_progress_bar',
            'Enable Progress Bar?',
            [ $this, 'enable_progress_bar_callback' ],
            'wp-fund-bar-general',
            'wp_fund_bar_general_section'
        );

        // Raised So Far
        add_settings_field(
            'raised_so_far',
            'Amount Raised So Far',
            [ $this, 'raised_so_far_callback' ],
            'wp-fund-bar-general',
            'wp_fund_bar_general_section'
        );

        // Goal Amount
        add_settings_field(
            'goal_amount',
            'Goal Amount',
            [ $this, 'goal_amount_callback' ],
            'wp-fund-bar-general',
            'wp_fund_bar_general_section'
        );

        // Days Left
        add_settings_field(
            'days_left',
            'Days Left',
            [ $this, 'days_left_callback' ],
            'wp-fund-bar-general',
            'wp_fund_bar_general_section'
        );

        /**
         * =========================================
         * NEW FIELDS: Display Mode (Sitewide vs. Selected) + Multi-Select
         * =========================================
         */
        // Display Mode
        add_settings_field(
            'display_mode',
            'Display Mode',
            [ $this, 'display_mode_callback' ],
            'wp-fund-bar-general',
            'wp_fund_bar_general_section'
        );

        // Selected Page/Post IDs (multi-select)
        add_settings_field(
            'selected_page_ids',
            'Select Pages/Posts',
            [ $this, 'selected_page_ids_callback' ],
            'wp-fund-bar-general',
            'wp_fund_bar_general_section'
        );
    }

    public function sanitize_general($input) {
        $new_input = [];

        // Title (required)
        if ( empty($input['title']) ) {
            add_settings_error(
                'wp_fund_bar_options_general',
                'title_error',
                'The "Bar Title" field is required.',
                'error'
            );
            $new_input['title'] = '';
        } else {
            $new_input['title'] = sanitize_text_field($input['title']);
        }

        // Description (required)
        if ( empty($input['description']) ) {
            add_settings_error(
                'wp_fund_bar_options_general',
                'description_error',
                'The "Bar Description" field is required.',
                'error'
            );
            $new_input['description'] = '';
        } else {
            $new_input['description'] = sanitize_textarea_field($input['description']);
        }

        // Background Color (required)
        if ( empty($input['background_color']) ) {
            add_settings_error(
                'wp_fund_bar_options_general',
                'bg_color_error',
                'The "Background Color" field is required.',
                'error'
            );
            $new_input['background_color'] = '#f4b400';
        } else {
            $new_input['background_color'] = sanitize_hex_color($input['background_color']);
        }

        // Text Color (required)
        if ( empty($input['text_color']) ) {
            add_settings_error(
                'wp_fund_bar_options_general',
                'text_color_error',
                'The "Text Color" field is required.',
                'error'
            );
            $new_input['text_color'] = '#ffffff';
        } else {
            $new_input['text_color'] = sanitize_hex_color($input['text_color']);
        }

        // Text Size
        $valid_sizes = ['12px','14px','16px','18px','20px','24px','28px','32px'];
        if ( isset($input['text_size']) && in_array($input['text_size'], $valid_sizes) ) {
            $new_input['text_size'] = $input['text_size'];
        } else {
            $new_input['text_size'] = '16px';
        }

        // Position
        $positions = ['top','bottom'];
        if ( isset($input['position']) && in_array($input['position'], $positions) ) {
            $new_input['position'] = $input['position'];
        } else {
            $new_input['position'] = 'bottom';
        }

        // Preferred Amount (optional)
        if ( isset($input['preferred_amount']) && $input['preferred_amount'] !== '' ) {
            $new_input['preferred_amount'] = sanitize_text_field($input['preferred_amount']);
        } else {
            $new_input['preferred_amount'] = '';
        }

        // Organization Logo
        if ( isset($input['org_logo']) && ! empty($input['org_logo']) ) {
            $new_input['org_logo'] = esc_url_raw($input['org_logo']);
        } else {
            $new_input['org_logo'] = '';
        }

        /**
         * =========================================
         * Progress Bar Settings
         * =========================================
         */
        // Enable Progress Bar
        $new_input['enable_progress_bar'] = ! empty($input['enable_progress_bar']) ? true : false;

        // Raised So Far
        if ( isset($input['raised_so_far']) ) {
            $new_input['raised_so_far'] = floatval($input['raised_so_far']);
        } else {
            $new_input['raised_so_far'] = 0;
        }

        // Goal Amount
        if ( isset($input['goal_amount']) ) {
            $new_input['goal_amount'] = floatval($input['goal_amount']);
        } else {
            $new_input['goal_amount'] = 0;
        }

        // Days Left
        if ( isset($input['days_left']) ) {
            $new_input['days_left'] = absint($input['days_left']);
        } else {
            $new_input['days_left'] = 0;
        }

        /**
         * =========================================
         * Display Mode + Multi-Select
         * =========================================
         */
        // display_mode: 'sitewide' or 'selected'
        if (isset($input['display_mode']) && in_array($input['display_mode'], ['sitewide','selected'], true)) {
            $new_input['display_mode'] = $input['display_mode'];
        } else {
            $new_input['display_mode'] = 'sitewide';
        }

        // selected_page_ids: array of integers
        if (isset($input['selected_page_ids']) && is_array($input['selected_page_ids'])) {
            $clean_ids = array_map('absint', $input['selected_page_ids']);
            // Filter out any 0's if needed
            $clean_ids = array_filter($clean_ids);
            $new_input['selected_page_ids'] = $clean_ids;
        } else {
            $new_input['selected_page_ids'] = [];
        }

        return $new_input;
    }

    // Callbacks: GENERAL

    public function title_callback() {
        $opts = get_option('wp_fund_bar_options_general');
        $val  = isset($opts['title']) ? esc_attr($opts['title']) : '';
        ?>
        <input
            type="text"
            id="title"
            name="wp_fund_bar_options_general[title]"
            value="<?php echo $val; ?>"
            style="width: 300px;"
        />
        <?php
    }

    public function description_callback() {
        $opts = get_option('wp_fund_bar_options_general');
        $val  = isset($opts['description']) ? esc_textarea($opts['description']) : '';
        ?>
        <textarea
            id="description"
            name="wp_fund_bar_options_general[description]"
            rows="5"
            style="width:300px;"
        ><?php echo $val; ?></textarea>
        <?php
    }

    public function background_color_callback() {
        $opts = get_option('wp_fund_bar_options_general');
        $val  = isset($opts['background_color']) ? esc_attr($opts['background_color']) : '#f4b400';
        ?>
        <input
            type="text"
            id="background_color"
            name="wp_fund_bar_options_general[background_color]"
            value="<?php echo $val; ?>"
            class="wp-fund-bar-color-picker"
            data-default-color="#f4b400"
        />
        <?php
    }

    public function text_color_callback() {
        $opts  = get_option('wp_fund_bar_options_general');
        $val   = isset($opts['text_color']) ? esc_attr($opts['text_color']) : '#ffffff';
        $bg    = isset($opts['background_color']) ? esc_attr($opts['background_color']) : '#f4b400';
        $sz    = isset($opts['text_size']) ? esc_attr($opts['text_size']) : '16px';
        $title = isset($opts['title']) ? esc_html($opts['title']) : 'Bar Title';
        $desc  = isset($opts['description']) ? $opts['description'] : 'Bar Description';
        $desc_safe = nl2br(esc_html($desc));
        ?>
        <input
            type="text"
            id="text_color"
            name="wp_fund_bar_options_general[text_color]"
            value="<?php echo $val; ?>"
            class="wp-fund-bar-color-picker"
            data-default-color="#ffffff"
        />
        <br>
        <!-- Live Preview -->
        <div
            id="wp-fund-bar-preview"
            style="
                margin-top:20px;
                padding:10px;
                background: <?php echo $bg; ?>;
                color: <?php echo $val; ?>;
                max-width:500px;
                border:1px solid #ccc;
                font-size: <?php echo $sz; ?>;
            "
        >
            <strong><?php echo $title; ?></strong><br>
            <span class="description-text"><?php echo $desc_safe; ?></span>
        </div>
        <?php
    }

    public function text_size_callback() {
        $opts = get_option('wp_fund_bar_options_general');
        $val  = isset($opts['text_size']) ? esc_attr($opts['text_size']) : '14px';
        $sizes= ['12px','14px','16px','18px','20px','24px','28px','32px'];
        ?>
        <select
            id="text_size"
            name="wp_fund_bar_options_general[text_size]"
        >
        <?php foreach ($sizes as $sz) : ?>
            <option value="<?php echo esc_attr($sz); ?>"
                <?php selected($val, $sz); ?>>
                <?php echo esc_html($sz); ?>
            </option>
        <?php endforeach; ?>
        </select>
        <?php
    }

    public function position_callback() {
        $opts = get_option('wp_fund_bar_options_general');
        $val  = isset($opts['position']) ? $opts['position'] : 'bottom';
        ?>
        <select name="wp_fund_bar_options_general[position]">
            <option value="top" <?php selected($val,'top'); ?>>Top</option>
            <option value="bottom" <?php selected($val,'bottom'); ?>>Bottom</option>
        </select>
        <?php
    }

    public function preferred_amount_callback() {
        $opts = get_option('wp_fund_bar_options_general');
        $val  = isset($opts['preferred_amount']) ? esc_attr($opts['preferred_amount']) : '';
        ?>
        <input
            type="text"
            id="preferred_amount"
            name="wp_fund_bar_options_general[preferred_amount]"
            value="<?php echo $val; ?>"
            style="width:100px;"
        />
        <br><small>Highlight this amount (e.g. 15) in the bar as "preferred".</small>
        <?php
    }

    public function org_logo_callback() {
        $opts = get_option('wp_fund_bar_options_general');
        $val  = isset($opts['org_logo']) ? esc_url($opts['org_logo']) : '';
        ?>
        <div style="margin-bottom: 5px;">
            <input
                type="text"
                id="org_logo"
                name="wp_fund_bar_options_general[org_logo]"
                value="<?php echo $val; ?>"
                style="width: 50%;"
            />
            <button
                type="button"
                class="button wp-fund-bar-upload-button"
                data-target="#org_logo"
            >
                Upload
            </button>
            <p class="description">
                Upload or paste the URL of your organization’s logo (preferably a small icon, e.g. 100×100).
            </p>
            <?php if ( $val ): ?>
                <div style="margin-top:10px;">
                    <img src="<?php echo esc_url($val); ?>" alt="" style="max-height: 100px;">
                    <p class="description" style="margin-top:5px;">
                        (Preview scaled to max height: 100px)
                    </p>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    // NEW callbacks for the progress bar fields
    public function enable_progress_bar_callback() {
        $opts = get_option('wp_fund_bar_options_general');
        $checked = ! empty($opts['enable_progress_bar']) ? 'checked' : '';
        ?>
        <input
            type="checkbox"
            id="enable_progress_bar"
            name="wp_fund_bar_options_general[enable_progress_bar]"
            value="1"
            <?php echo $checked; ?>
        />
        <label for="enable_progress_bar">
            Display a “Raised so far” progress bar under the donation amounts
        </label>
        <?php
    }

    public function raised_so_far_callback() {
        $opts = get_option('wp_fund_bar_options_general');
        $val  = isset($opts['raised_so_far']) ? floatval($opts['raised_so_far']) : 0;
        ?>
        <input
            type="number"
            step="0.01"
            name="wp_fund_bar_options_general[raised_so_far]"
            value="<?php echo esc_attr($val); ?>"
            style="width:120px;"
        />
        <p class="description">How much has been raised so far (e.g. 2310).</p>
        <?php
    }

    public function goal_amount_callback() {
        $opts = get_option('wp_fund_bar_options_general');
        $val  = isset($opts['goal_amount']) ? floatval($opts['goal_amount']) : 0;
        ?>
        <input
            type="number"
            step="0.01"
            name="wp_fund_bar_options_general[goal_amount]"
            value="<?php echo esc_attr($val); ?>"
            style="width:120px;"
        />
        <p class="description">What is your goal? (e.g. 5000)</p>
        <?php
    }

    public function days_left_callback() {
        $opts = get_option('wp_fund_bar_options_general');
        $val  = isset($opts['days_left']) ? intval($opts['days_left']) : 0;
        ?>
        <input
            type="number"
            step="1"
            name="wp_fund_bar_options_general[days_left]"
            value="<?php echo esc_attr($val); ?>"
            style="width:80px;"
        />
        <p class="description">How many days remain in your fundraiser? (optional)</p>
        <?php
    }

    // NEW: Display Mode + Multi-Select
    public function display_mode_callback() {
        $opts = get_option('wp_fund_bar_options_general');
        $display_mode = isset($opts['display_mode']) ? $opts['display_mode'] : 'sitewide';
        ?>
        <select name="wp_fund_bar_options_general[display_mode]">
            <option value="sitewide" <?php selected($display_mode, 'sitewide'); ?>>Sitewide</option>
            <option value="selected" <?php selected($display_mode, 'selected'); ?>>Selected Pages/Posts</option>
        </select>
        <p class="description">
            “Sitewide” = show on every page/post.<br>
            “Selected” = only show on the pages/posts chosen below.
        </p>
        <?php
    }

    public function selected_page_ids_callback() {
        $opts = get_option('wp_fund_bar_options_general');
        $selected_ids = isset($opts['selected_page_ids']) && is_array($opts['selected_page_ids'])
            ? $opts['selected_page_ids']
            : [];

        // Example: get all pages + posts
        $args = [
            'post_type'      => ['page','post'],
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ];
        $all_posts = get_posts($args);

        if (!empty($all_posts)) {
            ?>
            <select
                name="wp_fund_bar_options_general[selected_page_ids][]"
                multiple
                style="width:300px; height:200px;"
            >
                <?php foreach ($all_posts as $p): ?>
                    <?php $selected = in_array($p->ID, $selected_ids, true) ? 'selected' : ''; ?>
                    <option value="<?php echo $p->ID; ?>" <?php echo $selected; ?>>
                        <?php echo esc_html($p->post_title . ' (ID: ' . $p->ID . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="description">
                Hold Ctrl/Cmd + click to select multiple posts/pages.
            </p>
            <?php
        } else {
            echo '<p>No pages or posts found.</p>';
        }
    }

    /*-------------------------------------------
     *  PAYMENTS TAB
     *-------------------------------------------*/
    public function page_init_payments() {
        register_setting(
            'wp_fund_bar_payments_group',
            'wp_fund_bar_options_payments',
            [ $this, 'sanitize_payments' ]
        );

        add_settings_section(
            'wp_fund_bar_payments_section',
            'Payment Settings',
            null,
            'wp-fund-bar-payments'
        );

        // Enable PayPal
        add_settings_field(
            'enable_paypal',
            'Enable PayPal',
            [ $this, 'enable_paypal_callback' ],
            'wp-fund-bar-payments',
            'wp_fund_bar_payments_section'
        );

        // PayPal Email
        add_settings_field(
            'paypal_email',
            'PayPal Email',
            [ $this, 'paypal_email_callback' ],
            'wp-fund-bar-payments',
            'wp_fund_bar_payments_section'
        );

        // Sandbox Mode
        add_settings_field(
            'enable_sandbox',
            'Enable PayPal Sandbox',
            [ $this, 'enable_sandbox_callback' ],
            'wp-fund-bar-payments',
            'wp_fund_bar_payments_section'
        );

        // Sandbox Client ID
        add_settings_field(
            'sandbox_client_id',
            'Sandbox Client ID',
            [ $this, 'sandbox_client_id_callback' ],
            'wp-fund-bar-payments',
            'wp_fund_bar_payments_section'
        );

        // Sandbox Client Secret
        add_settings_field(
            'sandbox_client_secret',
            'Sandbox Client Secret',
            [ $this, 'sandbox_client_secret_callback' ],
            'wp-fund-bar-payments',
            'wp_fund_bar_payments_section'
        );

        // Enable Stripe
        add_settings_field(
            'enable_stripe',
            'Enable Stripe',
            [ $this, 'enable_stripe_callback' ],
            'wp-fund-bar-payments',
            'wp_fund_bar_payments_section'
        );

        // Stripe Publishable Key
        add_settings_field(
            'stripe_publishable_key',
            'Stripe Publishable Key',
            [ $this, 'stripe_publishable_key_callback' ],
            'wp-fund-bar-payments',
            'wp_fund_bar_payments_section'
        );

        // Stripe Secret Key
        add_settings_field(
            'stripe_secret_key',
            'Stripe Secret Key',
            [ $this, 'stripe_secret_key_callback' ],
            'wp-fund-bar-payments',
            'wp_fund_bar_payments_section'
        );

        // Stripe Webhook Signing Secret
        add_settings_field(
            'webhook_signing_secret_key',
            'Webhook Signing Secret Key',
            [ $this, 'webhook_signing_secret_key_callback' ],
            'wp-fund-bar-payments',
            'wp_fund_bar_payments_section'
        );

        // Donation Amounts
        add_settings_field(
            'donation_amounts',
            'Donation Amounts (comma-separated)',
            [ $this, 'donation_amounts_callback' ],
            'wp-fund-bar-payments',
            'wp_fund_bar_payments_section'
        );

        // Enable Custom Amount
        add_settings_field(
            'enable_custom_amount',
            'Enable Custom Amount',
            [ $this, 'enable_custom_amount_callback' ],
            'wp-fund-bar-payments',
            'wp_fund_bar_payments_section'
        );

        // Fee Recovery
        add_settings_field(
            'fee_recovery_percentage',
            'Fee Recovery Percentage',
            [ $this, 'fee_recovery_percentage_callback' ],
            'wp-fund-bar-payments',
            'wp_fund_bar_payments_section'
        );

        // Enable Recurring
        add_settings_field(
            'enable_recurring',
            'Enable Recurring Donations',
            [ $this, 'enable_recurring_callback' ],
            'wp-fund-bar-payments',
            'wp_fund_bar_payments_section'
        );
    }

    public function sanitize_payments($input) {
        $new_input = [];

        // Enable PayPal
        $new_input['enable_paypal'] = isset($input['enable_paypal'])
            ? (bool) $input['enable_paypal']
            : false;

        // PayPal Email
        $new_input['paypal_email'] = isset($input['paypal_email'])
            ? sanitize_email($input['paypal_email'])
            : '';

        // Enable Sandbox
        $new_input['enable_sandbox'] = isset($input['enable_sandbox'])
            ? (bool) $input['enable_sandbox']
            : false;

        // If sandbox is enabled, require client ID & secret
        if ( ! empty($new_input['enable_sandbox']) ) {
            // Sandbox Client ID
            if ( empty($input['sandbox_client_id']) ) {
                add_settings_error(
                    'wp_fund_bar_options_payments',
                    'sandbox_client_id_error',
                    'Sandbox Client ID is required when Sandbox is enabled.',
                    'error'
                );
                $new_input['sandbox_client_id'] = '';
            } else {
                $new_input['sandbox_client_id'] = sanitize_text_field($input['sandbox_client_id']);
            }

            // Sandbox Client Secret
            if ( empty($input['sandbox_client_secret']) ) {
                add_settings_error(
                    'wp_fund_bar_options_payments',
                    'sandbox_client_secret_error',
                    'Sandbox Client Secret is required when Sandbox is enabled.',
                    'error'
                );
                $new_input['sandbox_client_secret'] = '';
            } else {
                $new_input['sandbox_client_secret'] = sanitize_text_field($input['sandbox_client_secret']);
            }
        } else {
            // If sandbox is not enabled, just store them or leave them blank
            $new_input['sandbox_client_id']     = isset($input['sandbox_client_id'])
                ? sanitize_text_field($input['sandbox_client_id'])
                : '';
            $new_input['sandbox_client_secret'] = isset($input['sandbox_client_secret'])
                ? sanitize_text_field($input['sandbox_client_secret'])
                : '';
        }

        // Enable Stripe
        $new_input['enable_stripe'] = isset($input['enable_stripe'])
            ? (bool) $input['enable_stripe']
            : false;

        // Stripe Publishable Key
        $new_input['stripe_publishable_key'] = isset($input['stripe_publishable_key'])
            ? sanitize_text_field($input['stripe_publishable_key'])
            : '';

        // Stripe Secret Key
        $new_input['stripe_secret_key'] = isset($input['stripe_secret_key'])
            ? sanitize_text_field($input['stripe_secret_key'])
            : '';

        // Webhook Signing Secret Key
        $new_input['webhook_signing_secret_key'] = isset($input['webhook_signing_secret_key'])
            ? sanitize_text_field($input['webhook_signing_secret_key'])
            : '';

        // Donation Amounts (required)
        if ( empty($input['donation_amounts']) ) {
            add_settings_error(
                'wp_fund_bar_options_payments',
                'donation_amounts_error',
                'The "Donation Amounts" field is required.',
                'error'
            );
            $new_input['donation_amounts'] = '';
        } else {
            $new_input['donation_amounts'] = sanitize_text_field($input['donation_amounts']);
        }

        // Enable Custom Amount
        $new_input['enable_custom_amount'] = isset($input['enable_custom_amount'])
            ? (bool) $input['enable_custom_amount']
            : false;

        // Fee Recovery
        $new_input['fee_recovery_percentage'] = isset($input['fee_recovery_percentage'])
            ? floatval($input['fee_recovery_percentage'])
            : 0;

        // Enable Recurring
        $new_input['enable_recurring'] = isset($input['enable_recurring'])
            ? (bool) $input['enable_recurring']
            : false;

        return $new_input;
    }

    // Fields: PAYMENTS

    public function enable_paypal_callback() {
        $opts    = get_option('wp_fund_bar_options_payments');
        $checked = ! empty($opts['enable_paypal']) ? 'checked' : '';
        ?>
        <input
            type="checkbox"
            id="enable_paypal"
            name="wp_fund_bar_options_payments[enable_paypal]"
            value="1"
            <?php echo $checked; ?>
        />
        <label for="enable_paypal">Use PayPal for donations</label>
        <?php
    }

    public function paypal_email_callback() {
        $opts = get_option('wp_fund_bar_options_payments');
        $val  = isset($opts['paypal_email']) ? esc_attr($opts['paypal_email']) : '';
        ?>
        <input
            type="email"
            name="wp_fund_bar_options_payments[paypal_email]"
            value="<?php echo $val; ?>"
            style="width:300px;"
        />
        <p class="description">Enter your PayPal email if using PayPal donations.</p>
        <?php
    }

    public function enable_sandbox_callback() {
        $opts    = get_option('wp_fund_bar_options_payments');
        $checked = ! empty($opts['enable_sandbox']) ? 'checked' : '';
        ?>
        <input
            type="checkbox"
            id="enable_sandbox"
            name="wp_fund_bar_options_payments[enable_sandbox]"
            value="1"
            <?php echo $checked; ?>
        />
        <label for="enable_sandbox">Use PayPal Sandbox for testing</label>
        <?php
    }

    public function sandbox_client_id_callback() {
        $opts = get_option('wp_fund_bar_options_payments');
        $val  = isset($opts['sandbox_client_id']) ? esc_attr($opts['sandbox_client_id']) : '';
        ?>
        <input
            type="text"
            name="wp_fund_bar_options_payments[sandbox_client_id]"
            value="<?php echo $val; ?>"
            style="width:300px;"
        />
        <p class="description">Required if Sandbox is enabled. Find this in your PayPal Developer Dashboard.</p>
        <?php
    }

    public function sandbox_client_secret_callback() {
        $opts = get_option('wp_fund_bar_options_payments');
        $val  = isset($opts['sandbox_client_secret']) ? esc_attr($opts['sandbox_client_secret']) : '';
        ?>
        <input
            type="text"
            name="wp_fund_bar_options_payments[sandbox_client_secret]"
            value="<?php echo $val; ?>"
            style="width:300px;"
        />
        <p class="description">Required if Sandbox is enabled. Keep it secret!</p>
        <?php
    }

    public function enable_stripe_callback() {
        $opts    = get_option('wp_fund_bar_options_payments');
        $checked = ! empty($opts['enable_stripe']) ? 'checked' : '';
        ?>
        <input
            type="checkbox"
            id="enable_stripe"
            name="wp_fund_bar_options_payments[enable_stripe]"
            value="1"
            <?php echo $checked; ?>
        />
        <label for="enable_stripe">Use Stripe for donations</label>
        <?php
    }

    public function stripe_publishable_key_callback() {
        $opts = get_option('wp_fund_bar_options_payments');
        $val  = isset($opts['stripe_publishable_key']) ? esc_attr($opts['stripe_publishable_key']) : '';
        ?>
        <input
            type="text"
            name="wp_fund_bar_options_payments[stripe_publishable_key]"
            value="<?php echo $val; ?>"
            style="width:300px;"
        />
        <p class="description">Required if Stripe is enabled. Found in your Stripe dashboard.</p>
        <?php
    }

    public function stripe_secret_key_callback() {
        $opts = get_option('wp_fund_bar_options_payments');
        $val  = isset($opts['stripe_secret_key']) ? esc_attr($opts['stripe_secret_key']) : '';
        ?>
        <input
            type="text"
            name="wp_fund_bar_options_payments[stripe_secret_key]"
            value="<?php echo $val; ?>"
            style="width:300px;"
        />
        <p class="description">Required if Stripe is enabled. Keep it secret!</p>
        <?php
    }

    public function webhook_signing_secret_key_callback() {
        $opts = get_option('wp_fund_bar_options_payments');
        $val  = isset($opts['webhook_signing_secret_key']) ? esc_attr($opts['webhook_signing_secret_key']) : '';
        ?>
        <input
            type="text"
            name="wp_fund_bar_options_payments[webhook_signing_secret_key]"
            value="<?php echo $val; ?>"
            style="width:300px;"
        />
        <p class="description">
            Retrieve the Webhook Signing Secret Key from
            <a href="https://dashboard.stripe.com/login" target="_blank">Stripe Dashboard</a>.<br>
            <b>Note:</b> The endpoint URL might be <code>https://yourdomain.com?is-fundraising-donors</code>. 
            Configure in Stripe to listen for <code>checkout.session.completed</code>.
        </p>
        <?php
    }

    public function donation_amounts_callback() {
        $opts = get_option('wp_fund_bar_options_payments');
        $val  = isset($opts['donation_amounts']) ? esc_attr($opts['donation_amounts']) : '5,10,15,20,25';
        ?>
        <input
            type="text"
            name="wp_fund_bar_options_payments[donation_amounts]"
            value="<?php echo $val; ?>"
            style="width:300px;"
        />
        <br><small>Example: 5,10,15,20,25</small>
        <?php
    }

    public function enable_custom_amount_callback() {
        $opts    = get_option('wp_fund_bar_options_payments');
        $checked = ! empty($opts['enable_custom_amount']) ? 'checked' : '';
        ?>
        <input
            type="checkbox"
            id="enable_custom_amount"
            name="wp_fund_bar_options_payments[enable_custom_amount]"
            value="1"
            <?php echo $checked; ?>
        />
        <label for="enable_custom_amount">Allow donors to enter a custom amount</label>
        <?php
    }

    public function fee_recovery_percentage_callback() {
        $opts = get_option('wp_fund_bar_options_payments');
        $val  = isset($opts['fee_recovery_percentage']) ? esc_attr($opts['fee_recovery_percentage']) : '0';
        ?>
        <input
            type="number"
            id="fee_recovery_percentage"
            name="wp_fund_bar_options_payments[fee_recovery_percentage]"
            value="<?php echo $val; ?>"
            style="width:100px;"
            step="0.1"
            min="0"
        />%
        <p class="description">If set, donors can choose to add this % to cover fees.</p>
        <?php
    }

    public function enable_recurring_callback() {
        $opts    = get_option('wp_fund_bar_options_payments');
        $checked = ! empty($opts['enable_recurring']) ? 'checked' : '';
        ?>
        <input
            type="checkbox"
            id="enable_recurring"
            name="wp_fund_bar_options_payments[enable_recurring]"
            value="1"
            <?php echo $checked; ?>
        />
        <label for="enable_recurring">Allow monthly recurring donations</label>
        <?php
    }

    public function enqueue_color_picker($hook_suffix) {
        // Only load color picker on our plugin settings page
        if ($hook_suffix !== 'settings_page_wp-fund-bar') {
            return;
        }
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        wp_enqueue_script('jquery');

        // Also ensure Media Uploader is available
        wp_enqueue_media();
    }
}

/**
 * Simple Donor List Table Example
 */
class Donor_List_Table extends WP_List_Table {

    public function prepare_items() {
        $data         = $this->wp_list_table_data();
        $per_page     = 8;
        $current_page = $this->get_pagenum();
        $total_items  = count($data);

        $this->set_pagination_args([
            'total_items' => $total_items,
            'per_page'    => $per_page,
        ]);

        $this->items           = array_slice($data, (($current_page - 1) * $per_page), $per_page);
        $columns               = $this->get_columns();
        $hidden                = $this->get_hidden_columns();
        $this->_column_headers = [$columns, $hidden];
    }

    public function wp_list_table_data() {
        global $wpdb;
        // Fetch data from the database table
        $table_name = $wpdb->prefix . 'fundraising_donors';
        $results = $wpdb->get_results(
            "SELECT id, name, email, donation_date FROM {$table_name}",
            ARRAY_A
        );
        return $results;
    }

    public function get_hidden_columns() {
        return ['id'];
    }

    public function get_columns() {
        $columns = [
            'id'            => 'ID',
            'name'          => 'Name',
            'email'         => 'Email',
            'donation_date' => 'Donation Date',
        ];
        return $columns;
    }

    public function column_default($item, $column_name) {
        switch ($column_name) {
            case 'id':
            case 'name':
            case 'email':
            case 'donation_date':
                return $item[$column_name];
            default:
                return 'N/A';
        }
    }
}
