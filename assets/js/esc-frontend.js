jQuery(document).ready(function ($) {
    // --- Slider Setup ---
    function setupSlider(sliderId, inputId, valueDisplayId, minVal, maxVal, startVal, stepVal) {
        if ($(sliderId).length) { // Check if slider element exists
            $(sliderId).slider({
                range: "min",
                value: startVal,
                min: minVal,
                max: maxVal,
                step: stepVal,
                slide: function (event, ui) {
                    $(valueDisplayId).text(ui.value.toLocaleString()); // Format with commas if large number
                    $(inputId).val(ui.value);
                }
            });
            // Set initial display value
            $(valueDisplayId).text(startVal.toLocaleString());
             $(inputId).val(startVal); // Ensure hidden input has initial value
        }
    }

    // Age Slider (e.g., 1 to 100 years)
    setupSlider("#esc-age-slider", "#esc-facility-age", "#esc-age-value", 1, 100, 1, 1);

    // Square Footage Slider (1000 to 100,000 sq ft) - Max value updated
    setupSlider("#esc-sqft-slider", "#esc-square-footage", "#esc-sqft-value", 1000, 100000, 1000, 500); // Max set to 100,000

    // --- Form Submission (AJAX) ---
    $('#esc-calculator-form').on('submit', function (e) {
        e.preventDefault(); // Prevent traditional form submission

        var $form = $(this);
        var $button = $('#esc-calculate-button');
        var $loader = $form.find('.esc-loader');
        var $resultsWrapper = $('#esc-results-wrapper');
        var $resultsValue = $('#esc-results-value');
        var $emailField = $('#esc-email-address');
        var $emailNotice = $('.esc-email-notice');

        // Basic validation
        var email = $emailField.val();
        var state = $('#esc-state').val();
        var facilityType = $('#esc-facility-type').val();

        if (!email || !/\S+@\S+\.\S+/.test(email)) { // Simple email format check
             $emailNotice.css('color', 'red').text('Please enter a valid email address.');
             $emailField.focus();
            return;
        }
        if (!state) {
            alert('Please select a state.');
            $('#esc-state').focus();
            return;
        }
         if (!facilityType) {
            alert('Please select a facility type.');
            $('#esc-facility-type').focus();
            return;
        }


        // Show loader, disable button
        $loader.show();
        $button.prop('disabled', true).text('Calculating...');
        $resultsWrapper.slideUp(); // Hide previous results
         $emailNotice.css('color', '').text('Enter your email to see your estimated savings.'); // Reset notice


        var formData = $form.serialize(); // Collect all form data
        formData += '&action=esc_calculate_savings'; // Add WP AJAX action
        formData += '&nonce=' + esc_params.nonce;    // Add nonce

        $.ajax({
            type: 'POST',
            url: esc_params.ajax_url, // Get AJAX URL from wp_localize_script
            data: formData,
            dataType: 'json', // Expect JSON response
            success: function (response) {
                if (response.success) {
                    $resultsValue.text(response.data.savings);
                    $resultsWrapper.slideDown(); // Show results
                } else {
                    // Display error message (e.g., validation failed server-side)
                    alert('Error: ' + (response.data.message || 'Calculation failed. Please try again.'));
                     $resultsWrapper.slideUp();
                }
            },
            error: function (jqXHR, textStatus, errorThrown) {
                // Handle AJAX errors (network issue, server error)
                console.error("AJAX Error:", textStatus, errorThrown);
                alert('An error occurred while calculating. Please check your connection and try again.');
                 $resultsWrapper.slideUp();
            },
            complete: function () {
                // Hide loader, re-enable button
                $loader.hide();
                $button.prop('disabled', false).text('Calculate my cost savings');
            }
        });
    });
});