<?php
if ( ! defined('ABSPATH') ) {
    exit; // Exit if accessed directly
}

class WP_Fund_Bar_Front {

    public function __construct() {
        // Load front-end styles
        add_action('wp_enqueue_scripts', [ $this, 'enqueue_front_styles' ]);

        // Render the bar
        add_action('wp_footer', [ $this, 'render_bar' ]);
    }

    public function enqueue_front_styles() {
        // Enqueue your main CSS
        wp_enqueue_style(
            'wp-fund-bar-style',
            WP_FUND_BAR_PLUGIN_URL . 'assets/css/style.css',
            [],
            WP_FUND_BAR_VERSION
        );

        // Optionally, enqueue a front-end JS file if you like
        wp_enqueue_script(
            'wp-fund-bar-frontend',
            WP_FUND_BAR_PLUGIN_URL . 'assets/js/front.js', // if you have it
            ['jquery'],
            WP_FUND_BAR_VERSION,
            true
        );

        // Localize script so we can do AJAX calls
        wp_localize_script('wp-fund-bar-frontend', 'WPFundBarAjax', [
            'ajax_url' => admin_url('admin-ajax.php'),
        ]);
    }

    public function render_bar() {
        $general_opts  = get_option('wp_fund_bar_options_general', []);
        $payments_opts = get_option('wp_fund_bar_options_payments', []);

        // 1) CHECK "DISPLAY MODE" to see if we skip this page
        $display_mode    = $general_opts['display_mode']       ?? 'sitewide';
        $selected_page_ids = $general_opts['selected_page_ids'] ?? [];

        if ($display_mode === 'selected') {
            // Only show if we're on a singular post/page, and the ID is in the selected list
            if (is_singular()) {
                $current_id = get_the_ID();
                if (!in_array($current_id, $selected_page_ids)) {
                    return; // not in the list -> skip
                }
            } else {
                // If it's not a single post/page (archive/home, etc.), skip
                return;
            }
        }

        // Extract general
        $title        = $general_opts['title']            ?? 'Donation Amount';
        $description  = $general_opts['description']      ?? 'Donation is your Choice';
        $bg_color     = $general_opts['background_color'] ?? '#f4b400';
        $text_color   = $general_opts['text_color']       ?? '#ffffff';
        $text_size    = $general_opts['text_size']        ?? '14px';
        $position     = $general_opts['position']         ?? 'bottom';
        $preferred    = floatval($general_opts['preferred_amount'] ?? 0);
        $org_logo     = $general_opts['org_logo']         ?? '';

        // If required fields missing (title/description), skip
        if ( empty($title) || empty($description) ) {
            return;
        }

        // Extract payments
        $enable_paypal         = ! empty($payments_opts['enable_paypal']);
        $paypal_email          = $payments_opts['paypal_email']            ?? '';
        $enable_sandbox        = ! empty($payments_opts['enable_sandbox']);
        $donation_amts         = $payments_opts['donation_amounts']        ?? '5,10,15,20,25';
        $enable_custom         = ! empty($payments_opts['enable_custom_amount']);
        $fee_recovery          = floatval($payments_opts['fee_recovery_percentage'] ?? 0);
        $enable_recurring      = ! empty($payments_opts['enable_recurring']);
        $enable_stripe         = ! empty($payments_opts['enable_stripe']);
        $stripe_publishable_key= $payments_opts['stripe_publishable_key']  ?? '';

        // Decide position
        $class_position = ($position === 'top') ? 'my-donation-bar-top' : 'my-donation-bar-bottom';

        // Convert donation amounts to array
        $amounts_array = array_map('trim', explode(',', $donation_amts));

        /**
         * PROGRESS BAR FIELDS
         */
        $enable_progress_bar = ! empty($general_opts['enable_progress_bar']);
        $raised_so_far       = floatval($general_opts['raised_so_far'] ?? 0);
        $goal_amount         = floatval($general_opts['goal_amount']   ?? 0);
        $days_left           = intval($general_opts['days_left']       ?? 0);
        ?>
        <div
            class="my-donation-bar <?php echo esc_attr($class_position); ?>"
            style="background-color: <?php echo esc_attr($bg_color); ?>; color: <?php echo esc_attr($text_color); ?>;"
        >
            <div class="my-donation-bar-content" style="font-size: <?php echo esc_attr($text_size); ?>;">
                <div class="close-button">&times;</div>

                <!-- Org Logo -->
                <?php if ( ! empty($org_logo) ): ?>
                    <div class="org-logo-wrapper" style="float:left; margin-right:10px;">
                        <img
                            src="<?php echo esc_url($org_logo); ?>"
                            alt="Organization Logo"
                            style="max-height:100px;"
                        />
                    </div>
                <?php endif; ?>

                <div class="my-donation-bar-text">
                    <strong><?php echo esc_html($title); ?></strong><br>
                    <span><?php echo nl2br(esc_html($description)); ?></span>
                </div>

                <div class="my-donation-bar-form">
                    <!-- Shared donation-amount UI (for both PayPal and Stripe) -->
                    <div class="donation-buttons">
                        <?php foreach ($amounts_array as $amt_str):
                            $amt_val = floatval($amt_str);
                            $is_pref = ($preferred > 0 && abs($amt_val - $preferred) < 0.0001);
                            $btn_class = 'donation-amount';
                            if ($is_pref) {
                                $btn_class .= ' preferred-donation';
                            }
                            ?>
                            <button
                                type="button"
                                class="<?php echo esc_attr($btn_class); ?>"
                                data-amount="<?php echo esc_attr($amt_val); ?>"
                            >
                                $<?php echo esc_html($amt_str); ?>
                            </button>
                        <?php endforeach; ?>

                        <?php if ($enable_custom): ?>
                            <input
                                type="number"
                                id="custom-amount"
                                placeholder="Custom $"
                                step="0.01"
                                min="0"
                            />
                        <?php endif; ?>
                    </div>

                    <?php if ($fee_recovery > 0): ?>
                        <div class="fee-recovery">
                            <label>
                                <input type="checkbox" id="add-fee" />
                                Add <?php echo esc_html($fee_recovery); ?>% to cover fees
                            </label>
                        </div>
                    <?php endif; ?>

                    <?php if ($enable_recurring): ?>
                        <div class="recurring-option">
                            <label>
                                <input type="checkbox" id="make-monthly" />
                                Make it monthly
                            </label>
                        </div>
                    <?php endif; ?>

                    <div class="total-amount">
                        <strong>Total:</strong> $<span id="total-amount-display">0.00</span>
                        <input type="hidden" id="selected-amount" value="0" />
                    </div>

                    <!-- PayPal Form (only if enabled & PayPal email present) -->
                    <?php if ( $enable_paypal && ! empty($paypal_email) ):
                        $paypal_action = $enable_sandbox
                            ? 'https://www.sandbox.paypal.com/cgi-bin/webscr'
                            : 'https://www.paypal.com/cgi-bin/webscr';
                    ?>
                    <form
                        action="<?php echo esc_url($paypal_action); ?>"
                        method="post"
                        target="_blank"
                        id="wp-fund-bar-paypal-form"
                        style="margin-bottom:20px;"
                    >
                        <input type="hidden" name="cmd" value="_donations" id="paypal-cmd-field" />
                        <input type="hidden" name="business" value="<?php echo esc_attr($paypal_email); ?>" />
                        <input type="hidden" name="currency_code" value="USD" />

                        <!-- Recurring subscription fields -->
                        <input type="hidden" name="p3" value="1" />
                        <input type="hidden" name="t3" value="M" />
                        <input type="hidden" name="src" value="1" />
                        <input type="hidden" name="a3" value="" id="paypal-sub-a3" />

                        <!-- For one-time, we use `amount`; for recurring, we’ll set `a3`. -->
                        <input type="hidden" id="paypal-total-amount" name="amount" value="0" />

                        <input type="submit" id="paypal-donate-button" value="Donate via PayPal" class="donate-button" />
                    </form>
                    <?php endif; ?>

                    <!-- Stripe Button (only if enabled & publishable key present) -->
                    <?php if ( $enable_stripe && ! empty($stripe_publishable_key) ): ?>
                        <button
                            type="button"
                            id="stripe-donate-button"
                            class="donate-button"
                            data-publishable-key="<?php echo esc_attr($stripe_publishable_key); ?>"
                        >
                            Donate via Stripe
                        </button>
                    <?php endif; ?>

                    <!-- PROGRESS BAR (if enabled) -->
                    <?php if ( $enable_progress_bar && $goal_amount > 0 ):
                        $percent = 0;
                        if ( $raised_so_far > 0 ) {
                            $percent = ($raised_so_far / $goal_amount) * 100;
                            if ($percent > 100) {
                                $percent = 100;
                            }
                        }
                        ?>
                        <div class="fund-progress-wrapper" style="margin-top:20px;">
                            <div class="fund-progress-label">
                                <?php
                                    echo '$' . number_format($raised_so_far, 2)
                                         . ' of $' . number_format($goal_amount, 2)
                                         . ' raised';
                                ?>
                                <?php if ( $days_left > 0 ): ?>
                                    &nbsp;– <?php echo intval($days_left); ?> days left
                                <?php endif; ?>
                            </div>
                            <div class="fund-progress-bar">
                                <div class="fund-progress-fill"
                                    style="width: <?php echo round($percent, 2); ?>%;"
                                ></div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <!-- END Progress Bar -->

                </div><!-- .my-donation-bar-form -->
            </div><!-- .my-donation-bar-content -->
        </div>

        <!-- Inline JS for donation amounts, fees, recurring logic -->
        <script>
        (function(){
            var buttons         = document.querySelectorAll('.donation-amount');
            var customInput     = document.getElementById('custom-amount');
            var feeCheckbox     = document.getElementById('add-fee');
            var monthlyCheck    = document.getElementById('make-monthly');
            var displaySpan     = document.getElementById('total-amount-display');
            var selectedAmtElem = document.getElementById('selected-amount');
            var paypalForm      = document.getElementById('wp-fund-bar-paypal-form');
            var paypalAmount    = document.getElementById('paypal-total-amount');
            var subA3Field      = document.getElementById('paypal-sub-a3');
            var cmdField        = document.getElementById('paypal-cmd-field');

            var feePercent      = <?php echo json_encode($fee_recovery); ?>;
            var currentAmt      = 0;

            function updateTotal() {
                var base = currentAmt;
                if (feeCheckbox && feeCheckbox.checked && feePercent > 0) {
                    base += (currentAmt * feePercent / 100);
                }
                // Keep 2 decimals
                var total = parseFloat(base.toFixed(2));

                displaySpan.textContent = total.toFixed(2);
                selectedAmtElem.value   = total.toFixed(2);

                // If we have PayPal form, update hidden fields
                if (paypalForm) {
                    if (monthlyCheck && monthlyCheck.checked) {
                        cmdField.value     = '_xclick-subscriptions';
                        subA3Field.value   = total.toFixed(2);
                        paypalAmount.value = '0';
                    } else {
                        cmdField.value     = '_donations';
                        subA3Field.value   = '';
                        paypalAmount.value = total.toFixed(2);
                    }
                }
            }

            // Handle button clicks
            buttons.forEach(function(btn){
                btn.addEventListener('click', function(){
                    currentAmt = parseFloat(btn.dataset.amount) || 0;
                    if (customInput) customInput.value = '';
                    updateTotal();
                });
            });

            // Handle custom input
            if (customInput) {
                customInput.addEventListener('input', function(){
                    currentAmt = parseFloat(customInput.value) || 0;
                    updateTotal();
                });
            }

            // Fee coverage + monthly check
            if (feeCheckbox) {
                feeCheckbox.addEventListener('change', updateTotal);
            }
            if (monthlyCheck) {
                monthlyCheck.addEventListener('change', updateTotal);
            }

            // Init
            updateTotal();
        })();

        // Stripe logic
        (function(){
            var stripeButton = document.getElementById('stripe-donate-button');
            if (!stripeButton) return;

            stripeButton.addEventListener('click', function(){
                var publishableKey = this.getAttribute('data-publishable-key');
                var totalAmt       = document.getElementById('selected-amount').value || '0';
                var monthlyCheck   = document.getElementById('make-monthly');
                var isMonthly      = (monthlyCheck && monthlyCheck.checked) ? '1' : '0';

                // Create Checkout Session via Ajax
                var formData = new FormData();
                formData.append('action', 'create_stripe_session');
                formData.append('amount', totalAmt);
                formData.append('is_monthly', isMonthly);

                fetch(WPFundBarAjax.ajax_url, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data && data.data.session_url) {
                        window.location.href = data.data.session_url;
                    } else if (data.data && data.data.error) {
                        alert('Error: ' + data.data.error);
                    } else {
                        alert('An unknown error occurred.');
                    }
                })
                .catch(err => {
                    console.error('Fetch error:', err);
                    alert('Could not create Stripe session.');
                });
            });
        })();

        // Close button
        (function(){
            var closeBtn = document.querySelector('.my-donation-bar .close-button');
            if (closeBtn) {
                closeBtn.addEventListener('click', function(){
                    var bar = document.querySelector('.my-donation-bar');
                    if (bar) bar.style.display = 'none';
                });
            }
        })();
        </script>
        <?php
    }
}
