<?php
/**
 * Handles the shortcode rendering for the Energy Savings Calculator.
 */

// Prevent direct access
if ( ! defined( 'WPINC' ) ) {
    die;
}

class ESC_Shortcode {

    private static $instance;

    /**
     * Initializes the singleton instance.
     */
    public static function init() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor - Adds the shortcode handler.
     */
    private function __construct() {
        add_shortcode( 'energy_savings_calculator', array( $this, 'render_calculator' ) );
    }

    /**
     * Render the calculator HTML.
     * Modified to remove the image column.
     */
    public function render_calculator( $atts ) {
        // Extract shortcode attributes if needed (none defined yet)
        // $atts = shortcode_atts( array( 'some_attribute' => 'default_value', ), $atts, 'energy_savings_calculator' );

        // Get data for dropdowns
        $states = esc_get_states();
        $industries = esc_get_industries();

        // Start output buffering
        ob_start();
        ?>
        <div class="esc-calculator-wrapper">

            <?php /* --- IMAGE COLUMN REMOVED ---
            <div class="esc-image-column">
                 Use the image provided in the mockup
                <img src="<?php echo esc_url(ESC_PLUGIN_URL . 'assets/images/piggy-bank-lightbulb.png'); // Replace with actual image path ?>" alt="Energy Savings">
            </div>
            */ ?>

            <div class="esc-form-column"> 

                <form id="esc-calculator-form">

                    <div class="esc-form-field">
                        <label for="esc-facility-age"><?php _e( 'Age of Building (Years)', 'energy-savings-calculator' ); ?></label>
                        <div id="esc-age-slider"></div>
                        <span id="esc-age-value" class="esc-slider-value">1</span>
                        <input type="hidden" id="esc-facility-age" name="facility_age" value="1">
                    </div>

                    <div class="esc-form-field">
                        <label for="esc-square-footage"><?php _e( 'Total Square Footage', 'energy-savings-calculator' ); ?></label>
                        <div id="esc-sqft-slider"></div>
                         <span id="esc-sqft-value" class="esc-slider-value">1000</span>
                        <input type="hidden" id="esc-square-footage" name="square_footage" value="1000">
                    </div>

                    <div class="esc-form-field">
                        <label for="esc-state"><?php _e( 'State', 'energy-savings-calculator' ); ?></label>
                        <select id="esc-state" name="state" required>
                            <option value=""><?php _e( 'Select State', 'energy-savings-calculator' ); ?></option>
                            <?php
                            if (!empty($states)) {
                                // Sort states alphabetically by name for dropdown
                                uasort($states, function($a, $b) {
                                    return strcmp($a['name'] ?? '', $b['name'] ?? '');
                                });
                                foreach ( $states as $abbr => $data ) : ?>
                                    <option value="<?php echo esc_attr( $abbr ); ?>"><?php echo esc_html( ($data['name'] ? $data['name'] . ' (' . $abbr . ')' : $abbr) ); ?></option>
                            <?php endforeach;
                            }?>
                        </select>
                    </div>

                    <div class="esc-form-field">
                        <label for="esc-facility-type"><?php _e( 'Type of Facility', 'energy-savings-calculator' ); ?></label>
                        <select id="esc-facility-type" name="facility_type" required>
                             <option value=""><?php _e( 'Select Facility Type', 'energy-savings-calculator' ); ?></option>
                            <?php
                             if (!empty($industries)) {
                                 // Sort industries alphabetically by name
                                 ksort($industries);
                                 foreach ( $industries as $name => $data ) : ?>
                                    <option value="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $name ); ?></option>
                            <?php endforeach;
                             }?>
                        </select>
                    </div>

                    <div class="esc-form-field">
                        <label for="esc-email-address"><?php _e( 'Email address', 'energy-savings-calculator' ); ?></label>
                        <input type="email" id="esc-email-address" name="email_address" placeholder="<?php esc_attr_e( 'Work Email', 'energy-savings-calculator' ); ?>" required>
                         <small class="esc-email-notice"><?php _e('Enter your email to see your estimated savings.', 'energy-savings-calculator'); ?></small>
                    </div>

                    <div class="esc-form-field esc-submit-field">
                        <button type="submit" id="esc-calculate-button" class="button esc-button-calculate"><?php _e( 'Calculate my cost savings', 'energy-savings-calculator' ); ?></button>
                        <span class="esc-loader" style="display: none; vertical-align: middle; margin-left: 10px;"> <!-- Basic Loader Styling -->
                            <svg width="20" height="20" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" fill="#3498db">
                              <circle cx="50" cy="50" r="45" fill="none" stroke="#ddd" stroke-width="10" />
                              <circle cx="50" cy="50" r="45" fill="none" stroke="currentColor" stroke-width="10" stroke-dasharray="282.74" stroke-dashoffset="212.05">
                                <animateTransform attributeName="transform" type="rotate" repeatCount="indefinite" dur="1s" keyTimes="0;1" values="0 50 50;360 50 50"></animateTransform>
                                <animate attributeName="stroke-dashoffset" repeatCount="indefinite" dur="1s" keyTimes="0;0.5;1" values="0; -70.68; -282.74"></animate>
                              </circle>
                            </svg>
                        </span>
                    </div>

                </form>

                <div id="esc-results-wrapper" style="display: none; margin-top: 25px; padding: 15px; background-color: #f0f7fd; border: 1px solid #cce5ff; border-radius: 4px; text-align: center;"> <!-- Hide initially, basic styling -->
                    <h3 style="margin-top: 0; margin-bottom: 10px; font-size: 1.1em; color: #004085;"><?php _e( 'Estimated Annual Savings per Year', 'energy-savings-calculator' ); ?></h3>
                    <div id="esc-results-value" class="esc-results-amount" style="font-size: 2em; font-weight: bold; color: #155724;">#VALUE!</div>
                </div>

            </div> 
        </div> 
        <?php
        // Return the buffered output
        return ob_get_clean();
    }
} // End class ESC_Shortcode
?>