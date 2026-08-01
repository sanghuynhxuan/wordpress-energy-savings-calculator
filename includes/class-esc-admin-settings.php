<?php
/**
 * Handles the admin settings page for the Energy Savings Calculator plugin.
 */

// Prevent direct access
if ( ! defined( 'WPINC' ) ) {
    die;
}

class ESC_Admin_Settings {

    private static $instance;
    private $options; // To store fetched options for use in callbacks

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
     * Constructor - Hooks into WordPress admin actions.
     */
    private function __construct() {
        add_action( 'admin_menu', array( $this, 'add_plugin_page' ) );
        add_action( 'admin_init', array( $this, 'page_init' ) );
    }

    /**
     * Add options page under the Settings menu in WordPress admin.
     */
    public function add_plugin_page() {
        add_options_page(
            __( 'Energy Savings Calculator Settings', 'energy-savings-calculator' ), // Page title
            __( 'Energy Calculator', 'energy-savings-calculator' ),              // Menu title
            'manage_options',                                                    // Capability required
            'esc-settings',                                                      // Menu slug
            array( $this, 'create_admin_page' )                                  // Function to display the page content
        );
    }

    /**
     * Callback function to render the options page content.
     */
    public function create_admin_page() {
        // Fetch options once to avoid multiple DB calls in callbacks
        $this->options = array(
             'states'          => get_option( 'esc_settings_states', esc_get_default_states_data() ),
             'industries'      => get_option( 'esc_settings_industries', esc_get_default_industries_data() ),
             'age_multipliers' => get_option( 'esc_settings_age_multipliers', esc_get_default_age_multipliers() ),
             'admin_email'     => get_option( 'esc_settings_admin_email', get_option('admin_email') )
        );
        ?>
        <div class="wrap">
            <h1><?php _e( 'Energy Savings Calculator Settings', 'energy-savings-calculator' ); ?></h1>
            <form method="post" action="options.php">
            <?php
                // Output security fields for the registered setting group
                settings_fields( 'esc_option_group' );
                // Output setting sections and their fields
                do_settings_sections( 'esc-setting-admin' ); // Page slug used in add_settings_section
                // Output save settings button
                submit_button();
            ?>
            </form>
        </div>
        <?php
    }

    /**
     * Register settings, sections, and fields for the options page.
     */
    public function page_init() {
        // Register setting group and individual options with sanitize callbacks
        register_setting(
            'esc_option_group',             // Option group (must match settings_fields)
            'esc_settings_states',          // Option name in wp_options table
            array( $this, 'sanitize_states' ) // Sanitize callback function
        );
        register_setting(
            'esc_option_group',
            'esc_settings_industries',
            array( $this, 'sanitize_industries' )
        );
         register_setting(
            'esc_option_group',
            'esc_settings_age_multipliers',
            array( $this, 'sanitize_age_multipliers' )
        );
         register_setting(
            'esc_option_group',
            'esc_settings_admin_email',
            'sanitize_email' // Use built-in WordPress email sanitizer
        );

        // --- General Settings Section ---
         add_settings_section(
             'esc_setting_section_general',                     // Section ID
             __( 'General Settings', 'energy-savings-calculator' ), // Section Title
             null,                                              // Optional callback for section description
             'esc-setting-admin'                                // Page slug
         );
         add_settings_field(
             'admin_email',                                          // Field ID
             __( 'Lead Notification Email', 'energy-savings-calculator' ), // Field Title
             array( $this, 'admin_email_callback' ),                 // Callback to render the field
             'esc-setting-admin',                                    // Page slug
             'esc_setting_section_general'                           // Section ID
         );


        // --- States Section ---
        add_settings_section(
            'esc_setting_section_states',                        // ID
            __( 'State Electricity Rates ($ per kWh)', 'energy-savings-calculator' ), // Title
            array( $this, 'print_section_info_states' ),        // Callback for section description
            'esc-setting-admin'                                  // Page slug
        );
        add_settings_field(
            'states_data',                                       // Field ID
            __( 'States', 'energy-savings-calculator' ),         // Title
            array( $this, 'states_data_callback' ),              // Callback to render the field
            'esc-setting-admin',                                 // Page
            'esc_setting_section_states'                         // Section
        );

        // --- Industries Section ---
        add_settings_section(
            'esc_setting_section_industries',                   // ID
            __( 'Industry Data', 'energy-savings-calculator' ), // Title
            array( $this, 'print_section_info_industries' ),    // Callback
            'esc-setting-admin'                                 // Page slug
        );
        add_settings_field(
            'industries_data',                                  // ID
            __( 'Industries', 'energy-savings-calculator' ),    // Title
            array( $this, 'industries_data_callback' ),         // Callback
            'esc-setting-admin',                                // Page
            'esc_setting_section_industries'                    // Section
        );

        // --- Age Multipliers Section ---
         add_settings_section(
             'esc_setting_section_age',                           // ID
             __( 'Building Age Multipliers', 'energy-savings-calculator' ), // Title
             array( $this, 'print_section_info_age' ),            // Callback
             'esc-setting-admin'                                  // Page slug
         );
         add_settings_field(
             'age_multiplier_data',                                // ID
             __( 'Age Ranges', 'energy-savings-calculator' ),      // Title
             array( $this, 'age_multiplier_data_callback' ),       // Callback
             'esc-setting-admin',                                  // Page
             'esc_setting_section_age'                             // Section
         );
    }

    // --- Section Description Callbacks ---

    public function print_section_info_states() {
        print __( 'Enter the 2-letter abbreviation and electricity rate for each state.', 'energy-savings-calculator' );
    }
     public function print_section_info_industries() {
        print __( 'Enter the Industry Name, typical kWh usage per square foot per year, and the estimated energy reduction percentage achievable.', 'energy-savings-calculator' );
    }
     public function print_section_info_age() {
        print __( 'Define age ranges (based on how many years old the building is) and their corresponding calculation multipliers. The system uses the first matching range based on maximum age. Ensure the last range has a high maximum age (e.g., 999) to cover all older buildings.', 'energy-savings-calculator' );
    }

    // --- Field Rendering Callbacks ---

    /** Callback for Admin Email field */
     public function admin_email_callback() {
        $email = $this->options['admin_email']; // Already fetched in create_admin_page
        printf(
            '<input type="email" id="admin_email" name="esc_settings_admin_email" value="%s" class="regular-text ltr" />',
            esc_attr( $email )
        );
        echo '<p class="description">' . __('Enter the email address where lead notifications should be sent.', 'energy-savings-calculator') . '</p>';
    }

    /** Callback for States field */
    public function states_data_callback() {
        $states = $this->options['states']; // Already fetched
        echo '<div id="esc-states-container">';
        if ( !empty($states) ) {
            // Sort states alphabetically by abbreviation for display
            ksort($states);
            foreach ( $states as $abbr => $data ) {
                printf(
                    '<div class="esc-data-row esc-state-row">'.
                    '<label>Abbr: <input type="text" size="3" name="esc_settings_states[%1$s][abbr]" value="%1$s" readonly style="background:#eee;" title="State abbreviation (cannot be changed here)" /></label> '.
                    '<label>Name: <input type="text" name="esc_settings_states[%1$s][name]" value="%2$s" placeholder="State Name (Optional)" /></label> '.
                    '<label>Rate ($/kWh): <input type="number" step="0.0001" min="0" name="esc_settings_states[%1$s][rate]" value="%3$s" required class="small-text" /></label> '.
                    '<button type="button" class="button esc-remove-row" title="Remove this state">Remove</button>'.
                    '</div>',
                    esc_attr( $abbr ),
                    esc_attr( $data['name'] ?? '' ),
                    esc_attr( $data['rate'] ?? '' )
                );
            }
        } else {
            echo '<p class="esc-no-items-message">' . __('No states defined yet.', 'energy-savings-calculator') . '</p>';
        }
        echo '</div>'; // #esc-states-container
        echo '<button type="button" class="button button-secondary" id="esc-add-state-row">'. __('Add State', 'energy-savings-calculator') . '</button>';
        echo '<p class="description">' . __('Click "Add State" to add a new entry. Enter the 2-letter abbreviation (cannot be changed after adding) and rate. State Name is optional. Click "Remove" to delete a row. Save changes to confirm.', 'energy-savings-calculator') . '</p>';
        $this->add_remove_script('state'); // Output JS for this section
    }

    /** Callback for Industries field */
    public function industries_data_callback() {
        $industries = $this->options['industries']; // Already fetched
        echo '<div id="esc-industries-container">';
        $index = 0; // Use index for form field names
        if ( !empty($industries) ) {
             // Sort industries alphabetically by name for display
            ksort($industries);
            foreach ( $industries as $name => $data ) {
                printf(
                    '<div class="esc-data-row esc-industry-row">'.
                    '<input type="hidden" name="esc_settings_industries[%1$d][original_name]" value="%2$s" />'. // Hidden field to track original name if needed for complex updates (not used in current sanitize)
                    '<label>Name: <input type="text" name="esc_settings_industries[%1$d][name]" value="%2$s" required placeholder="Industry Name" /></label> '.
                    '<label>kWh/sq ft: <input type="number" step="0.01" min="0" name="esc_settings_industries[%1$d][kwh_sqft]" value="%3$s" required class="small-text" /></label> '.
                    '<label>Reduction (%%): <input type="number" step="0.01" min="0" max="100" name="esc_settings_industries[%1$d][reduction]" value="%4$s" required class="small-text" /></label> '.
                    '<button type="button" class="button esc-remove-row" title="Remove this industry">Remove</button>'.
                    '</div>',
                     $index,
                     esc_attr( $name ),
                     esc_attr( $data['kwh_sqft'] ?? '' ),
                     esc_attr( isset($data['reduction']) ? ($data['reduction'] * 100) : '' ) // Display as percentage, handle if not set
                );
                $index++;
            }
        } else {
             echo '<p class="esc-no-items-message">' . __('No industries defined yet.', 'energy-savings-calculator') . '</p>';
        }
        echo '</div>'; // #esc-industries-container
        echo '<button type="button" class="button button-secondary" id="esc-add-industry-row">' . __('Add Industry', 'energy-savings-calculator') . '</button>';
        echo '<p class="description">' . __('Enter Industry Name, kWh/sq ft, and Reduction percentage (e.g., enter 15 for 15%). The name entered will be used in the dropdown. Click "Remove" to delete. Save changes.', 'energy-savings-calculator') . '</p>';
        $this->add_remove_script('industry', $index); // Output JS for this section
    }

    /** Callback for Age Multipliers field */
    public function age_multiplier_data_callback() {
        $multipliers = $this->options['age_multipliers']; // Already fetched
        echo '<div id="esc-age-multipliers-container">';
        $index = 0; // Use index for form field names
        if (!empty($multipliers)) {
             // Assuming multipliers are already sorted by max_age from sanitize function
             foreach ( $multipliers as $data ) {
                 printf(
                     '<div class="esc-data-row esc-age-row">'.
                     '<label>Label: <input type="text" size="30" name="esc_settings_age_multipliers[%1$d][label]" value="%2$s" required placeholder="e.g., 0-45 years" /></label> '.
                     '<label>Max Age (Years): <input type="number" step="1" min="1" name="esc_settings_age_multipliers[%1$d][max_age]" value="%3$s" required class="small-text" /></label> '.
                     '<label>Multiplier: <input type="number" step="0.01" min="0" name="esc_settings_age_multipliers[%1$d][multiplier]" value="%4$s" required class="small-text" /></label> '.
                     '<button type="button" class="button esc-remove-row" title="Remove this age range">Remove</button>'.
                     '</div>',
                     $index,
                     esc_attr( $data['label'] ?? '' ),
                     esc_attr( $data['max_age'] ?? '' ),
                     esc_attr( $data['multiplier'] ?? '' )
                 );
                 $index++;
             }
        } else {
             echo '<p class="esc-no-items-message">' . __('No age multipliers defined yet.', 'energy-savings-calculator') . '</p>';
        }
        echo '</div>'; // #esc-age-multipliers-container
        echo '<button type="button" class="button button-secondary" id="esc-add-age-row">' . __('Add Age Range', 'energy-savings-calculator') . '</button>';
        echo '<p class="description">' . __('Define labels, the maximum age (inclusive) for the range, and the cost multiplier. Rows will be automatically sorted by Max Age on save. Click "Remove" to delete. Save changes.', 'energy-savings-calculator') . '</p>';
        $this->add_remove_script('age', $index); // Output JS for this section
    }

    /**
     * Helper function to output the JavaScript for adding/removing rows.
     * Corrected container selector logic.
     *
     * @param string $type 'state', 'industry', or 'age'.
     * @param int    $startIndex Starting index for unique names in new rows (used for 'industry' and 'age').
     */
    private function add_remove_script( $type, $startIndex = 0 ) {
        // Determine the correct container ID based on type
        $container_id_selector = '';
        switch ($type) {
            case 'state':
                $container_id_selector = '#esc-states-container';
                break;
            case 'industry':
                $container_id_selector = '#esc-industries-container'; // Correct ID
                break;
            case 'age':
                $container_id_selector = '#esc-age-multipliers-container'; // Correct ID
                break;
            default:
                // Fallback guess - might need adjustment if other types are added
                $container_id_selector = '#esc-' . $type . '-container';
        }
        $js_container_selector = esc_js($container_id_selector); // Escape the final selector for JS
        $js_type = esc_js($type); // Escape type for use in JS strings

        // Using HEREDOC for cleaner JS block
        $js_script = <<<JS
jQuery(document).ready(function($) {
    // Correctly select container and button using IDs derived in PHP
    var container = $('{$js_container_selector}');
    var addBtnId = '#esc-add-{$js_type}-row';
    var rowIndex = {$startIndex}; // Use the passed start index

    // --- Add Row Handler ---
    $(addBtnId).on('click', function() {
        rowIndex++; // Ensure unique index for potential array keys
        var newRowHtml = '';
        var uniqueKey = ''; // For states

        switch ('{$js_type}') {
            case 'state':
                uniqueKey = prompt("Enter new State Abbreviation (2 uppercase letters):");
                if (!uniqueKey || !/^[A-Z]{2}$/.test(uniqueKey)) { // Validate format
                    if (uniqueKey !== null) alert('Invalid abbreviation. Please enter exactly 2 uppercase letters.');
                    rowIndex--; // Don't increment if cancelled or invalid
                    return;
                }
                // Check if abbreviation already exists (client-side check)
                if (container.find('input[name^="esc_settings_states[' + uniqueKey + ']"]').length > 0) {
                    alert('State abbreviation ' + uniqueKey + ' already exists.');
                    rowIndex--; // Don't increment if duplicate
                    return;
                }
                newRowHtml = '<div class="esc-data-row esc-state-row">' +
                             '<label>Abbr: <input type="text" size="3" name="esc_settings_states[' + uniqueKey + '][abbr]" value="' + uniqueKey + '" readonly style="background:#eee;" title="State abbreviation (cannot be changed here)" /></label> ' +
                             '<label>Name: <input type="text" name="esc_settings_states[' + uniqueKey + '][name]" value="" placeholder="State Name (Optional)" /></label> ' +
                             '<label>Rate ($/kWh): <input type="number" step="0.0001" min="0" name="esc_settings_states[' + uniqueKey + '][rate]" value="" required class="small-text" /></label> ' +
                             '<button type="button" class="button esc-remove-row" title="Remove this state">Remove</button>' +
                             '</div>';
                break;
            case 'industry':
                 newRowHtml = '<div class="esc-data-row esc-industry-row">' +
                             '<input type="hidden" name="esc_settings_industries['+rowIndex+'][original_name]" value="" />' + // Keep index-based names for industries
                             '<label>Name: <input type="text" name="esc_settings_industries['+rowIndex+'][name]" value="" required placeholder="Industry Name" /></label> ' +
                             '<label>kWh/sq ft: <input type="number" step="0.01" min="0" name="esc_settings_industries['+rowIndex+'][kwh_sqft]" value="" required class="small-text" /></label> ' +
                             '<label>Reduction (%): <input type="number" step="0.01" min="0" max="100" name="esc_settings_industries['+rowIndex+'][reduction]" value="" required class="small-text" /></label> ' +
                             '<button type="button" class="button esc-remove-row" title="Remove this industry">Remove</button>' +
                             '</div>';
                break;
            case 'age':
                newRowHtml = '<div class="esc-data-row esc-age-row">' +
                              '<label>Label: <input type="text" size="30" name="esc_settings_age_multipliers['+rowIndex+'][label]" value="" required placeholder="e.g., 0-45 years" /></label> ' +
                             '<label>Max Age (Years): <input type="number" step="1" min="1" name="esc_settings_age_multipliers['+rowIndex+'][max_age]" value="" required class="small-text" /></label> ' +
                             '<label>Multiplier: <input type="number" step="0.01" min="0" name="esc_settings_age_multipliers['+rowIndex+'][multiplier]" value="" required class="small-text" /></label> ' +
                             '<button type="button" class="button esc-remove-row" title="Remove this age range">Remove</button>' +
                             '</div>';
                break;
        }

        if (newRowHtml) {
            // Check if the container exists before appending
            if(container.length > 0) {
                 container.find('.esc-no-items-message').remove(); // Remove the 'No items' message if it exists
                 container.append(newRowHtml);
                 // Focus the first input in the new row for better UX
                 container.find('.esc-data-row:last-child input[type="text"]:not([readonly]), .esc-data-row:last-child input[type="number"]:first').first().focus();
            } else {
                console.error("ESC Plugin Error: Container '{$js_container_selector}' not found for adding row.");
                alert("Could not add row. Please check the admin settings HTML structure.");
            }
        }
    }); // End Add Row Handler

    // --- Remove Row Handler (using event delegation on the container) ---
    // Ensure container exists before attaching delegate listener
     if(container.length > 0) {
        container.on('click', '.esc-remove-row', function() {
            if (confirm('Are you sure you want to remove this row? This cannot be undone until you save changes.')) {
                $(this).closest('.esc-data-row').remove();

                // If the container is now empty, show the 'No items' message
                if (container.children('.esc-data-row').length === 0) {
                    var message = '';
                     switch ('{$js_type}') {
                        case 'state': message = '<p class="esc-no-items-message">' + 'No states defined yet.' + '</p>'; break;
                        case 'industry': message = '<p class="esc-no-items-message">' + 'No industries defined yet.' + '</p>'; break;
                        case 'age': message = '<p class="esc-no-items-message">' + 'No age multipliers defined yet.' + '</p>'; break;
                    }
                    if (message) container.html(message);
                }
            }
        }); // End Remove Row Handler
     } else {
         // Optionally log an error if the container wasn't found for attaching the remove handler either
         // console.error("ESC Plugin Error: Container '{$js_container_selector}' not found for attaching remove handler.");
     }

}); // End jQuery ready
JS;
        // Output the script block
        echo '<script type="text/javascript">' . $js_script . '</script>';
        // Add some basic CSS for alignment if needed within the admin page
        echo '<style>
            .esc-data-row { border-bottom: 1px solid #eee; padding: 10px 0; display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
            .esc-data-row label { margin-right: 0; margin-bottom: 0; display: flex; flex-direction: column; font-size: 0.9em; flex-grow: 1; min-width: 100px;}
            .esc-data-row label input[type="text"], .esc-data-row label input[type="number"] { margin-top: 3px; width: 100%; box-sizing: border-box; }
            .esc-data-row label input.small-text { max-width: 100px; } /* Limit width of small numeric inputs */
            .esc-data-row label input[readonly] { cursor: not-allowed; }
            .esc-data-row .button.esc-remove-row { margin-left: auto; padding: 3px 10px; font-size: 0.9em; line-height: 1.5; height: auto; align-self: flex-end; /* Align button to bottom of flex line */}
            .esc-no-items-message { color: #777; font-style: italic; padding: 10px 0; }
            #esc-add-state-row, #esc-add-industry-row, #esc-add-age-row { margin-top: 10px; }
        </style>';
    }


    // --- Sanitization Callbacks ---

       /**
     * Sanitize the States data before saving.
     * Ensures keys are 2-letter uppercase abbreviations.
     *
     * @param array $input The raw input from the settings form.
     * @return array The sanitized array with uppercase state abbreviations as keys.
     */
    public function sanitize_states( $input ) {
        $new_input = array();
        if ( !is_array( $input ) ) {
            // If input is somehow not an array, return empty or trigger an error
             add_settings_error(
                'esc_settings_states',
                'esc_invalid_input_type',
                __('Invalid data received for states. Settings not saved.', 'energy-savings-calculator'),
                'error'
            );
            // Return the previously saved options to prevent overwriting with bad data
            return get_option('esc_settings_states', array());
        }

        foreach ( $input as $abbr_key => $data ) {
            // 1. Get the intended key (state abbreviation) and force it to uppercase.
            //    The key from the form field name IS the abbreviation.
            $abbr = strtoupper( trim( $abbr_key ) );

            // 2. Validate the key format (must be exactly 2 letters)
             if ( strlen($abbr) !== 2 || !ctype_alpha($abbr) ) {
                add_settings_error(
                    'esc_settings_states',
                    'esc_invalid_state_abbr_format', // Use a distinct error code
                    sprintf(__('Invalid state abbreviation format skipped: "%s". Must be 2 letters.', 'energy-savings-calculator'), esc_html($abbr_key)),
                    'warning' // Use warning as we skip, not fail entirely
                );
                continue; // Skip this entry if the key format is wrong
             }

            // 3. Validate the associated data (must be an array with a numeric rate)
            if ( !is_array($data) || !isset($data['rate']) || !is_numeric($data['rate']) ) {
                 add_settings_error(
                     'esc_settings_states',
                     'esc_missing_state_rate_data', // Distinct error code
                     sprintf(__('Missing or invalid rate data for state: %s. Row skipped.', 'energy-savings-calculator'), esc_html($abbr)),
                     'warning'
                 );
                 continue; // Skip if rate data is bad
            }

            // 4. Sanitize the values (name and rate) and store using the UPPERCASE key
            $new_input[ $abbr ] = array( // Use the validated, uppercase $abbr as the key
                'name' => isset($data['name']) ? sanitize_text_field( trim($data['name']) ) : '', // Allow empty name
                'rate' => max(0, filter_var( $data['rate'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION )) // Ensure non-negative float
            );
        }

        // Optional: Sort the final array alphabetically by state abbreviation (key) before saving
         ksort($new_input);

        return $new_input;
    }

    /**
     * Sanitize the Industries data before saving.
     * Expects input like: [ 0 => ['name' => 'Office', 'kwh_sqft' => '13.29', 'reduction' => '15'], ... ]
     * Converts it to: [ 'Office' => ['kwh_sqft' => 13.29, 'reduction' => 0.15], ... ]
     */
    public function sanitize_industries( $input ) {
        $new_input = array();
        if ( !is_array( $input ) ) {
            return $new_input;
        }

        $existing_names = array(); // Keep track of names to prevent duplicates

        foreach ( $input as $index => $data ) {
             // Basic check if data is an array and has the required fields
             if ( !is_array($data) || !isset($data['name']) || !isset($data['kwh_sqft']) || !isset($data['reduction']) ) {
                 add_settings_error('esc_settings_industries', 'esc_incomplete_industry_data', sprintf(__('Incomplete data for industry at index %d. Row skipped.', 'energy-savings-calculator'), $index), 'warning');
                 continue;
             }

            $industry_name = sanitize_text_field( trim($data['name']) );

            // --- Validation ---
            if ( empty($industry_name) ) {
                 add_settings_error('esc_settings_industries', 'esc_empty_industry_name', sprintf(__('Industry name cannot be empty (index %d). Row skipped.', 'energy-savings-calculator'), $index), 'error');
                continue; // Skip rows with empty names
            }
            if ( isset($existing_names[$industry_name]) ) {
                 add_settings_error('esc_settings_industries', 'esc_duplicate_industry_name', sprintf(__('Duplicate industry name found: "%s". Only the first instance was saved.', 'energy-savings-calculator'), esc_html($industry_name)), 'warning');
                 continue; // Skip duplicate names
            }
             if ( !is_numeric($data['kwh_sqft']) || !is_numeric($data['reduction']) ) {
                 add_settings_error('esc_settings_industries', 'esc_non_numeric_industry', sprintf(__('kWh/sq ft and Reduction must be numeric for industry: "%s". Row skipped.', 'energy-savings-calculator'), esc_html($industry_name)), 'error');
                continue; // Skip if not numeric
            }

            // --- Sanitization and Formatting ---
            $kwh_sqft = max(0, filter_var( $data['kwh_sqft'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION ));
            $reduction_percent = filter_var( $data['reduction'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION );
            // Convert percentage (0-100) to decimal (0-1) and ensure it's within bounds
            $reduction_decimal = max(0, min(1, $reduction_percent / 100));

            // Add to the final array using the sanitized name as the key
            $new_input[ $industry_name ] = array(
                'kwh_sqft'  => $kwh_sqft,
                'reduction' => $reduction_decimal
            );
            $existing_names[$industry_name] = true; // Mark name as used
        }
        return $new_input;
    }

    /**
     * Sanitize the Age Multipliers data before saving.
     * Expects input like: [ 0 => ['label' => '...', 'max_age' => '45', 'multiplier' => '1.05'], ... ]
     */
     public function sanitize_age_multipliers( $input ) {
        $new_input = array();
        if ( !is_array( $input ) ) {
            return $new_input;
        }

        foreach ( $input as $index => $value ) {
             // Basic check if data is an array and has the required fields
             if ( !is_array($value) || !isset($value['label']) || !isset($value['max_age']) || !isset($value['multiplier']) ) {
                  add_settings_error('esc_settings_age_multipliers', 'esc_incomplete_age_data', sprintf(__('Incomplete data for age multiplier at index %d. Row skipped.', 'energy-savings-calculator'), $index), 'warning');
                 continue;
             }

            $label = sanitize_text_field( trim($value['label']) );

            // --- Validation ---
            if ( empty($label) ) {
                 add_settings_error('esc_settings_age_multipliers', 'esc_empty_age_label', sprintf(__('Age multiplier label cannot be empty (index %d). Row skipped.', 'energy-savings-calculator'), $index), 'error');
                continue; // Skip rows with empty labels
            }
             if ( !is_numeric($value['max_age']) || !is_numeric($value['multiplier']) || (int)$value['max_age'] < 1 ) {
                  add_settings_error('esc_settings_age_multipliers', 'esc_invalid_age_numeric', sprintf(__('Max Age and Multiplier must be numeric, and Max Age must be at least 1 for label: "%s". Row skipped.', 'energy-savings-calculator'), esc_html($label)), 'error');
                continue; // Skip if not numeric or max_age is invalid
            }

            // --- Sanitization and Formatting ---
            $new_input[] = array(
                'label'      => $label,
                'max_age'    => absint( $value['max_age'] ), // Ensure positive integer >= 1
                'multiplier' => max(0, filter_var( $value['multiplier'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION )) // Ensure positive float
            );
        }

        // Sort the final array by 'max_age' ascending to ensure correct lookup logic
        if (!empty($new_input)) {
            usort($new_input, function($a, $b) {
                return $a['max_age'] <=> $b['max_age']; // Spaceship operator for comparison
            });
        }

        return $new_input;
    }

} // End class ESC_Admin_Settings
?>