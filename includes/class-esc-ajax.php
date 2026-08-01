<?php
// Prevent direct access
if ( ! defined( 'WPINC' ) ) {
    die;
}

class ESC_Ajax {

    private static $instance;

    public static function init() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // AJAX handler for logged-in and non-logged-in users
        add_action( 'wp_ajax_esc_calculate_savings', array( $this, 'handle_calculation' ) );
        add_action( 'wp_ajax_nopriv_esc_calculate_savings', array( $this, 'handle_calculation' ) );
    }

    /**
     * Handle the AJAX request for calculation.
     */
    public function handle_calculation() {
        // 1. Verify nonce for security
        check_ajax_referer( 'esc_calculate_nonce', 'nonce' );

        // 2. Sanitize and validate input data
        $age = isset( $_POST['facility_age'] ) ? absint( $_POST['facility_age'] ) : 0;
        $sqft = isset( $_POST['square_footage'] ) ? absint( $_POST['square_footage'] ) : 0;
        $state_abbr = isset( $_POST['state'] ) ? sanitize_text_field( strtoupper( $_POST['state'] ) ) : '';
        $facility_type = isset( $_POST['facility_type'] ) ? sanitize_text_field( $_POST['facility_type'] ) : '';
        $email = isset( $_POST['email_address'] ) ? sanitize_email( $_POST['email_address'] ) : '';

        // Basic validation
        if ( $age <= 0 || $sqft <= 0 || empty( $state_abbr ) || empty( $facility_type ) || ! is_email( $email ) ) {
            wp_send_json_error( array( 'message' => __( 'Please fill in all fields correctly.', 'energy-savings-calculator' ) ) );
            wp_die();
        }

        // 3. Get data from options
        $states_data = esc_get_states();
        $industries_data = esc_get_industries();

        if ( ! isset( $states_data[ $state_abbr ] ) || ! isset( $industries_data[ $facility_type ] ) ) {
             wp_send_json_error( array( 'message' => __( 'Invalid state or facility type selected.', 'energy-savings-calculator' ) ) );
             wp_die();
        }

        $state_rate = (float) $states_data[ $state_abbr ]['rate'];
        $industry_kwh = (float) $industries_data[ $facility_type ]['kwh_sqft'];
        $industry_reduction = (float) $industries_data[ $facility_type ]['reduction'];
        $age_multiplier = esc_get_age_multiplier( $age );

        // 4. Perform calculation
        // Formula: Savings = (State $/kWh * Sq Footage * Industry kWh/sq ft * Building Age % multiplier) * Industry Energy Reduction %
        $base_cost = $state_rate * $sqft * $industry_kwh * $age_multiplier;
        $estimated_savings = $base_cost * $industry_reduction;

        // Format the result as currency
        $formatted_savings = '$' . number_format( $estimated_savings, 2 );

        // 5. Send lead notification email
        $admin_email = esc_get_admin_email();
        $subject = __( 'New Energy Savings Calculator Lead', 'energy-savings-calculator' );
        $message = "A potential lead used the Energy Savings Calculator:\n\n";
        $message .= "Email: " . $email . "\n";
        $message .= "Facility Age: " . $age . " years\n";
        $message .= "Square Footage: " . number_format($sqft) . " sq ft\n";
        $message .= "State: " . $state_abbr . " (" . ($states_data[$state_abbr]['name'] ?? '') . ")\n";
        $message .= "Facility Type: " . $facility_type . "\n";
        $message .= "Estimated Annual Savings: " . $formatted_savings . "\n\n";
        $message .= "Timestamp: " . current_time( 'mysql' ) . "\n";

        $headers = array('Content-Type: text/plain; charset=UTF-8');

        // Use wp_mail() to send the email
        wp_mail( $admin_email, $subject, $message, $headers );

        // 6. Send success response back to JavaScript
        wp_send_json_success( array(
            'savings' => $formatted_savings,
            'message' => __( 'Calculation successful!', 'energy-savings-calculator' ) // Optional success message
        ) );

        // Always die in ajax handlers
        wp_die();
    }
}
?>