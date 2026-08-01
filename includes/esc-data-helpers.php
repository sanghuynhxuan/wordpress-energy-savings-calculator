<?php
/**
 * Helper functions for retrieving and managing calculator data.
 */

// Prevent direct access
if ( ! defined( 'WPINC' ) ) {
    die;
}

/**
 * Get default state data based on the provided Excel sheet.
 *
 * @return array Associative array of states [ 'ABBR' => ['name' => 'Full Name', 'rate' => 0.xxxx] ].
 */
function esc_get_default_states_data() {
    // Data extracted from the 'State $' per kWh column (Column C)
    // Names are added for better display in dropdowns/admin.
    return array(
        'AL' => array('name' => 'Alabama', 'rate' => 0.1162),
        'AK' => array('name' => 'Alaska', 'rate' => 0.2015),
        'AZ' => array('name' => 'Arizona', 'rate' => 0.1088),
        'AR' => array('name' => 'Arkansas', 'rate' => 0.0987),
        'CA' => array('name' => 'California', 'rate' => 0.2286),
        'CO' => array('name' => 'Colorado', 'rate' => 0.1145),
        'CT' => array('name' => 'Connecticut', 'rate' => 0.2082),
        'DE' => array('name' => 'Delaware', 'rate' => 0.1023),
        'FL' => array('name' => 'Florida', 'rate' => 0.1179),
        'GA' => array('name' => 'Georgia', 'rate' => 0.1095),
        'HI' => array('name' => 'Hawaii', 'rate' => 0.3813),
        'ID' => array('name' => 'Idaho', 'rate' => 0.0876),
        'IL' => array('name' => 'Illinois', 'rate' => 0.1014),
        'IN' => array('name' => 'Indiana', 'rate' => 0.1103),
        // 'IO' seems like a typo for IA (Iowa) in the Excel, using IA
        'IA' => array('name' => 'Iowa', 'rate' => 0.0965),
        'KS' => array('name' => 'Kansas', 'rate' => 0.1072),
        'KY' => array('name' => 'Kentucky', 'rate' => 0.1019),
        // 'LO' seems like a typo for LA (Louisiana) in the Excel, using LA
        'LA' => array('name' => 'Louisiana', 'rate' => 0.0954),
        'ME' => array('name' => 'Maine', 'rate' => 0.1643),
        'MD' => array('name' => 'Maryland', 'rate' => 0.1267),
        'MA' => array('name' => 'Massachusetts', 'rate' => 0.2014),
        'MI' => array('name' => 'Michigan', 'rate' => 0.1288),
        'MN' => array('name' => 'Minnesota', 'rate' => 0.1127),
        'MS' => array('name' => 'Mississippi', 'rate' => 0.1046),
        'MO' => array('name' => 'Missouri', 'rate' => 0.0992),
        'MT' => array('name' => 'Montana', 'rate' => 0.1031),
        'NE' => array('name' => 'Nebraska', 'rate' => 0.0913),
        'NV' => array('name' => 'Nevada', 'rate' => 0.1037),
        'NH' => array('name' => 'New Hampshire', 'rate' => 0.1792),
        'NJ' => array('name' => 'New Jersey', 'rate' => 0.1456),
        'NM' => array('name' => 'New Mexico', 'rate' => 0.1148),
        'NY' => array('name' => 'New York', 'rate' => 0.1573),
        'NC' => array('name' => 'North Carolina', 'rate' => 0.1084),
        'ND' => array('name' => 'North Dakota', 'rate' => 0.0744),
        'OH' => array('name' => 'Ohio', 'rate' => 0.1062),
        'OK' => array('name' => 'Oklahoma', 'rate' => 0.0893),
        'OR' => array('name' => 'Oregon', 'rate' => 0.0985),
        'PA' => array('name' => 'Pennsylvania', 'rate' => 0.1195),
        'RI' => array('name' => 'Rhode Island', 'rate' => 0.1947),
        'SC' => array('name' => 'South Carolina', 'rate' => 0.1077),
        'SD' => array('name' => 'South Dakota', 'rate' => 0.0968),
        'TN' => array('name' => 'Tennessee', 'rate' => 0.1034),
        'TX' => array('name' => 'Texas', 'rate' => 0.0875),
        'UT' => array('name' => 'Utah', 'rate' => 0.0914),
        'VT' => array('name' => 'Vermont', 'rate' => 0.1689),
        'VA' => array('name' => 'Virginia', 'rate' => 0.1096),
        'WA' => array('name' => 'Washington', 'rate' => 0.0892),
        'WV' => array('name' => 'West Virginia', 'rate' => 0.1028),
         // 'WS' seems like a typo for WI (Wisconsin) in the Excel, using WI
        'WI' => array('name' => 'Wisconsin', 'rate' => 0.1176),
        'WY' => array('name' => 'Wyoming', 'rate' => 0.0884),
        'DC' => array('name' => 'District of Columbia', 'rate' => 0.1347),
    );
}

/**
 * Get default industry data based on the provided Excel sheet.
 *
 * @return array Associative array of industries [ 'Industry Name' => ['kwh_sqft' => x.xx, 'reduction' => 0.xx] ].
 */
function esc_get_default_industries_data() {
    // Data from columns G (kWh per sq ft) and H (Energy reductions %)
    return array(
        'Logistics'     => array('kwh_sqft' => 6.10,  'reduction' => 0.20), // 20.0%
        'Manufacturing' => array('kwh_sqft' => 95.10, 'reduction' => 0.15), // 15%
        'Office'        => array('kwh_sqft' => 13.29, 'reduction' => 0.15), // 15%
        'Retail'        => array('kwh_sqft' => 12.73, 'reduction' => 0.15), // 15%
        'Residential'   => array('kwh_sqft' => 15.05, 'reduction' => 0.09), // 9%
    );
}

/**
 * Get default building age multipliers based on the provided Excel sheet.
 * Calculates max_age dynamically based on the current year.
 *
 * @return array Array of age range definitions.
 */
 function esc_get_default_age_multipliers() {
    $current_year = date('Y');
    // Calculate ages based on build year ranges relative to the current year
    // Note: Age = Current Year - Build Year. So, built "After 1979" means built >= 1980.
    $age_after_1979 = max(0, $current_year - 1980); // Youngest possible age in this category
    $max_age_1979 = max(1, $current_year - 1979);   // Max age for "After 1979" (inclusive of 1980 builds)
    $max_age_1946 = max(1, $current_year - 1946);   // Max age for "1947-1979"
    $max_age_1920 = max(1, $current_year - 1920);   // Max age for "1921-1946"

    // Define ranges with labels and corresponding max age (years old)
    $ranges = array(
        // After 1979 (Built 1980+) -> Age <= $max_age_1979
        array(
            'label' => sprintf(__('Built After 1979 (0-%d years old)', 'energy-savings-calculator'), $max_age_1979),
            'max_age' => $max_age_1979,
            'multiplier' => 1.00 // From Column L for "After 1979"
        ),
        // 1947-1979 -> Age <= $max_age_1946
        array(
            'label' => sprintf(__('Built 1947-1979 (%d-%d years old)', 'energy-savings-calculator'), ($max_age_1979 + 1), $max_age_1946),
            'max_age' => $max_age_1946,
            'multiplier' => 1.05 // From Column L for "1947-1979"
        ),
        // 1921-1946 -> Age <= $max_age_1920
        array(
            'label' => sprintf(__('Built 1921-1946 (%d-%d years old)', 'energy-savings-calculator'), ($max_age_1946 + 1), $max_age_1920),
            'max_age' => $max_age_1920,
            'multiplier' => 1.19 // From Column L for "1921-1946"
        ),
        // Before 1921 -> Age > $max_age_1920
        array(
            'label' => sprintf(__('Built Before 1921 (%d+ years old)', 'energy-savings-calculator'), ($max_age_1920 + 1)),
            'max_age' => 9999, // Use a very large number to catch everything older
            'multiplier' => 1.22 // From Column L for "Before 1921"
        ),
    );

    // Ensure the array is sorted by max_age ascending, crucial for the lookup logic
    usort($ranges, function($a, $b) {
        return $a['max_age'] <=> $b['max_age'];
    });

    return $ranges;
}

/**
 * Get the age multiplier based on the facility age in years.
 * Iterates through the sorted age ranges defined in options or defaults.
 *
 * @param int $age_years The age of the facility in years.
 * @return float The corresponding multiplier.
 */
function esc_get_age_multiplier( $age_years ) {
    // Fetch the multipliers, using defaults if the option isn't set or is invalid
    $multipliers = get_option( 'esc_settings_age_multipliers');
    if ( empty($multipliers) || !is_array($multipliers)) {
         $multipliers = esc_get_default_age_multipliers();
    } else {
        // Ensure it's sorted correctly if retrieved from options
         usort($multipliers, function($a, $b) {
            // Check if keys exist before accessing
            $max_a = isset($a['max_age']) ? (int)$a['max_age'] : 0;
            $max_b = isset($b['max_age']) ? (int)$b['max_age'] : 0;
            return $max_a <=> $max_b;
        });
    }


    foreach ( $multipliers as $range ) {
        // Check if required keys exist in the range data
        if (isset($range['max_age']) && isset($range['multiplier'])) {
             if ( $age_years <= (int) $range['max_age'] ) {
                return (float) $range['multiplier'];
            }
        }
    }

    // Fallback: If age is older than the highest max_age (should be caught by 9999)
    // or if the multiplier data is corrupted, return the multiplier from the last valid entry or 1.0.
    $last_multiplier = end($multipliers);
    if ($last_multiplier && isset($last_multiplier['multiplier'])) {
         return (float) $last_multiplier['multiplier'];
    }

    return 1.0; // Absolute fallback
}

/**
 * Get all states data from options, falling back to defaults.
 *
 * @return array The states data array.
 */
function esc_get_states() {
    return get_option( 'esc_settings_states', esc_get_default_states_data() );
}

/**
 * Get all industries data from options, falling back to defaults.
 *
 * @return array The industries data array.
 */
function esc_get_industries() {
    return get_option( 'esc_settings_industries', esc_get_default_industries_data() );
}

/**
 * Get the email address where lead notifications should be sent.
 * Falls back to the site admin email.
 *
 * @return string The email address.
 */
function esc_get_admin_email() {
    // Get the saved option, default to false if not set
    $saved_email = get_option( 'esc_settings_admin_email', false );
    // If the saved email is empty or not a valid email, use the site admin email
    if ( empty($saved_email) || !is_email($saved_email) ) {
        return get_option('admin_email');
    }
    return $saved_email;
}


/**
 * Function called upon plugin activation to set initial default options.
 * This ensures the calculator has data to work with immediately.
 */
function esc_set_initial_options() {
    // Only set defaults if the options don't already exist
    if ( false === get_option( 'esc_settings_states', false ) ) {
        update_option( 'esc_settings_states', esc_get_default_states_data() );
    }
    if ( false === get_option( 'esc_settings_industries', false ) ) {
        update_option( 'esc_settings_industries', esc_get_default_industries_data() );
    }
     if ( false === get_option( 'esc_settings_age_multipliers', false ) ) {
        update_option( 'esc_settings_age_multipliers', esc_get_default_age_multipliers() );
    }
    // Don't overwrite admin email if it was manually set, but ensure it exists
    if ( false === get_option( 'esc_settings_admin_email', false ) ) {
        update_option( 'esc_settings_admin_email', get_option('admin_email') );
    }
}

// Hook the function to plugin activation
// Note: This should be called from the main plugin file's activation hook.
// register_activation_hook( __FILE__, 'esc_set_initial_options' ); // Move this line to energy-savings-calculator.php


// --- Sửa lỗi AJAX Handler Check (trong includes/class-esc-ajax.php) ---
// Lý do lỗi "Invalid state or facility type selected" có thể là do
// kiểm tra key trong mảng dữ liệu chưa chính xác sau khi lấy từ options.
// Đoạn code AJAX handler nên được cập nhật như sau:

/*
Trong file: includes/class-esc-ajax.php
Trong hàm: handle_calculation()

Thay thế đoạn kiểm tra này:

    if ( ! isset( $states_data[ $state_abbr ] ) || ! isset( $industries_data[ $facility_type ] ) ) {
         wp_send_json_error( array( 'message' => __( 'Invalid state or facility type selected.', 'energy-savings-calculator' ) ) );
         wp_die();
    }

Bằng đoạn kiểm tra này (an toàn hơn):

    // 3. Get data from options
    $states_data = esc_get_states(); // Returns array like ['AL' => [...], 'CA' => [...]]
    $industries_data = esc_get_industries(); // Returns array like ['Office' => [...], 'Retail' => [...]]

    // --- Sửa lỗi kiểm tra key ---
    // Kiểm tra State: đảm bảo $state_abbr là key tồn tại trong $states_data
    if ( ! array_key_exists( $state_abbr, $states_data ) ) {
        // Ghi log lỗi để debug nếu cần
        // error_log('ESC Debug: Invalid State Abbreviation received: ' . $state_abbr);
        // error_log('ESC Debug: Available states keys: ' . print_r(array_keys($states_data), true));
        wp_send_json_error( array( 'message' => __( 'Invalid state selected. Please ensure the state exists in the settings.', 'energy-savings-calculator' ) ) );
        wp_die();
    }

    // Kiểm tra Facility Type: đảm bảo $facility_type là key tồn tại trong $industries_data
    if ( ! array_key_exists( $facility_type, $industries_data ) ) {
         // Ghi log lỗi để debug nếu cần
        // error_log('ESC Debug: Invalid Facility Type received: ' . $facility_type);
        // error_log('ESC Debug: Available industry keys: ' . print_r(array_keys($industries_data), true));
        wp_send_json_error( array( 'message' => __( 'Invalid facility type selected. Please ensure the type exists in the settings.', 'energy-savings-calculator' ) ) );
        wp_die();
    }
    // --- Hết phần sửa lỗi ---

    // Proceed with getting data using the now validated keys
    $state_rate = (float) $states_data[ $state_abbr ]['rate'];
    $industry_kwh = (float) $industries_data[ $facility_type ]['kwh_sqft'];
    $industry_reduction = (float) $industries_data[ $facility_type ]['reduction'];
    $age_multiplier = esc_get_age_multiplier( $age );

    // ... phần còn lại của hàm handle_calculation ...

*/

?>