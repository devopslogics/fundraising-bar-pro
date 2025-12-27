<?php
if ( ! defined('ABSPATH') ) {
    exit; // Exit if accessed directly
}

class WP_Fund_Bar_Stripe {

    // Function to create a Stripe session
    public static function create_stripe_session() {
        // Retrieve settings
        $payments_opts = get_option('wp_fund_bar_options_payments', []);
        $secret_key    = $payments_opts['stripe_secret_key'] ?? '';

        // Basic checks
        if ( empty($secret_key) ) {
            wp_send_json_error(['error' => 'Stripe is not configured (no secret key).']);
        }

        // Grab data from request
        $amount     = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
        $is_monthly = ! empty($_POST['is_monthly']);

        if ($amount <= 0) {
            wp_send_json_error(['error' => 'Invalid amount.']);
        }

        // Convert $ to cents
        $amount_cents = intval(round($amount * 100));

        try {
            // Initialize Stripe with the secret key
            \Stripe\Stripe::setApiKey($secret_key);

            // Build the line item
            if ($is_monthly) {
                // Subscriptions require 'recurring' in price_data
                $line_item = [
                    'price_data' => [
                        'currency'     => 'usd',
                        'unit_amount'  => $amount_cents,
                        'product_data' => [
                            'name' => 'Monthly Donation',
                        ],
                        'recurring' => [
                            'interval' => 'day'
                        ]
                    ],
                    'quantity' => 1,
                ];
                $mode = 'subscription';
            } else {
                // One-time
                $line_item = [
                    'price_data' => [
                        'currency'     => 'usd',
                        'unit_amount'  => $amount_cents,
                        'product_data' => [
                            'name' => 'One-Time Donation',
                        ],
                    ],
                    'quantity' => 1,
                ];
                $mode = 'payment';
            }

            // Create the checkout session
            $session = \Stripe\Checkout\Session::create([
                'payment_method_types' => ['card'],
                'mode'                 => $mode,
                'line_items'           => [$line_item],
                'success_url'          => home_url('/?payment=success'), // Adjust to your success page
                'cancel_url'           => home_url('/?payment=cancel'),  // Adjust to your cancel page
            ]);

            // Return JSON with the session URL
            wp_send_json_success(['session_url' => $session->url]);

        } catch (\Exception $e) {
            wp_send_json_error(['error' => $e->getMessage()]);
        }
    }


public static function handle_stripe_webhook() {

	 $file_path = plugin_dir_path(__FILE__) . 'data.txt';
    if (isset($_GET['is-fundraising-donors'])) { 
        $payments_opts = get_option('wp_fund_bar_options_payments', []); 
        $secret_key    = $payments_opts['stripe_secret_key'] ?? '';  
        $webhook_key    = $payments_opts['webhook_signing_secret_key'] ?? '';

  \Stripe\Stripe::setApiKey($secret_key);
  //$endpoint_secret = 'whsec_qaWPdh7WEk49NdQOeCzr1fkCOm51z0mW'; // Replace with your endpoint secret
  $payload = @file_get_contents('php://input');
  $event = null;

  try {
      $event = \Stripe\Event::constructFrom(
          json_decode($payload, true)
      );
  } catch (\UnexpectedValueException $e) {
      $error_message = 'Webhook error while parsing basic request.';
      http_response_code(400);
      exit();
  }

  if ($webhook_key) {
      $sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
      try {
          $event = \Stripe\Webhook::constructEvent(
              $payload, $sig_header, $webhook_key
          );
      } catch (\Stripe\Exception\SignatureVerificationException $e) {
          $error_message = 'Webhook error while validating signature.';
          http_response_code(400);
          exit();
      }
  }

  switch ($event->type) {
      case 'checkout.session.completed':
          $session = $event->data->object; 
          $message = 'Webhook event: checkout.session.completed' . PHP_EOL;
		  $customer_name = $session->customer_details->name;
          $customer_email = $session->customer_details->email;
		  global $wpdb;
          $table_name = $wpdb->prefix . 'fundraising_donors';  // Assuming the table is 'eGtbt_donors'

          $inserted = $wpdb->insert(
                    $table_name,
                    array(
                        'name' => $customer_name,
                        'email' => $customer_email
                    )
                );

                if ($inserted) {
                    file_put_contents($file_path, "Donor inserted successfully: $customer_name ($customer_email)" . PHP_EOL, FILE_APPEND);
                } else {
                    file_put_contents($file_path, "Failed to insert donor: $customer_name ($customer_email)" . PHP_EOL, FILE_APPEND);
                }
             
          break;

      default:
          $message = 'Received unknown event type: ' . $event->type . PHP_EOL;
  }

  http_response_code(200); // Acknowledge receipt of the event
}

}

}

add_action('init', 'check_stripe_webhook_query_param');

function check_stripe_webhook_query_param() {

        WP_Fund_Bar_Stripe::handle_stripe_webhook();
       
}
