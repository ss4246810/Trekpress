jQuery(document).ready(function($) {
    'use strict';

    // ==========================================
    // 1. Accordion Toggles (Itinerary & FAQs)
    // ==========================================
    $('.trekking-accordion-header').on('click', function(e) {
        e.preventDefault();
        var $item = $(this).closest('.trekking-accordion-item');
        var $body = $item.find('.trekking-accordion-body');

        // If we want accordion style (only one open at a time):
        // $item.siblings().removeClass('active').find('.trekking-accordion-body').slideUp();

        $item.toggleClass('active');
        $body.slideToggle(250);
    });

    // ==========================================
    // 2. Sticky Navigation Tabs & Scroll Spy
    // ==========================================
    var $navbar = $('#trekking-sticky-navbar');
    if ($navbar.length > 0) {
        var navbarOffset = $navbar.offset().top;
        var sections = [];

        // Find sections pointed to by the sticky nav
        $navbar.find('.trekking-nav-links a').each(function() {
            var hash = this.hash;
            if (hash && hash !== '#booking' && $(hash).length > 0) {
                sections.push({
                    link: $(this),
                    element: $(hash)
                });
            }
        });

        // Click Handler (Smooth Scroll)
        $navbar.find('.trekking-nav-links a').on('click', function(e) {
            var hash = this.hash;
            if (hash && $(hash).length > 0) {
                e.preventDefault();
                var headerOffset = $('.site-header').outerHeight() || 0;
                var navHeight = $navbar.outerHeight() || 50;
                var targetScroll = $(hash).offset().top - navHeight - 10;

                $('html, body').animate({
                    scrollTop: targetScroll
                }, 600);

                // Add active class manually on click
                $navbar.find('.trekking-nav-links a').removeClass('active');
                $(this).addClass('active');
            }
        });

        // Scroll handler
        $(window).on('scroll', function() {
            var scrollPos = $(window).scrollTop();
            var navHeight = $navbar.outerHeight() || 50;

            // Stick/Unstick Navbar
            if (scrollPos >= navbarOffset) {
                $navbar.addClass('stuck');
            } else {
                $navbar.removeClass('stuck');
            }

            // Scroll Spy
            var activeLinkSet = false;
            for (var i = sections.length - 1; i >= 0; i--) {
                var sec = sections[i];
                var topBoundary = sec.element.offset().top - navHeight - 30;
                if (scrollPos >= topBoundary) {
                    $navbar.find('.trekking-nav-links a').removeClass('active');
                    sec.link.addClass('active');
                    activeLinkSet = true;
                    break;
                }
            }
            // Fallback to overview if at top
            if (!activeLinkSet && sections.length > 0 && scrollPos < sections[0].element.offset().top - 200) {
                $navbar.find('.trekking-nav-links a').removeClass('active');
                sections[0].link.addClass('active');
            }
        });
    }

    // ==========================================
    // 3. Dynamic Booking Form Logic
    // ==========================================
    var $bookingForm = $('#trekking-booking-ajax-form');
    if ($bookingForm.length > 0) {
        var $trekSelect = $('#booking_trek_id');
        var $departureSelect = $('#booking_departure_id');
        var $travelersInput = $('#booking_travelers');
        var $companionsContainer = $('#trekking-companions-container');
        var $companionsList = $('#trekking-companions-list');
        var $priceSummary = $('#trekking-price-summary');
        var $customDateGroup = $('#trekking-custom-date-group');

        // Initial setup on load
        var initialTrekId = $trekSelect.val();
        if (initialTrekId > 0) {
            updatePricingAndDepartures(initialTrekId, $departureSelect.val(), $travelersInput.val(), false);
        }

        // Event: Selected Trek Changed
        $trekSelect.on('change', function() {
            var trekId = $(this).val();
            var $depGroup = $('#trekking-departure-group');

            if (trekId > 0) {
                $depGroup.show();
                updatePricingAndDepartures(trekId, '', $travelersInput.val(), true);
            } else {
                $depGroup.hide();
                $customDateGroup.hide();
                $priceSummary.hide();
                $departureSelect.empty().append('<option value="">-- Choose a Date --</option>');
            }
        });

        // Event: Selected Departure Changed
        $departureSelect.on('change', function() {
            var val = $(this).val();
            if (val === 'custom') {
                $customDateGroup.slideDown(200);
            } else {
                $customDateGroup.slideUp(200);
            }
            updatePricingAndDepartures($trekSelect.val(), val, $travelersInput.val(), false);
        });

        // Event: Number of Travelers Changed (also handles companion list regeneration)
        $travelersInput.on('input change', function() {
            var travelers = parseInt($(this).val(), 10) || 1;
            if (travelers < 1) {
                travelers = 1;
                $(this).val(1);
            }
            if (travelers > 25) {
                travelers = 25;
                $(this).val(25);
            }

            // Adjust companion list
            adjustCompanionsRepeater(travelers);

            // Trigger price update
            updatePricingAndDepartures($trekSelect.val(), $departureSelect.val(), travelers, false);
        });

        // Helper: Adjust Companion Inputs dynamically without clearing typed values
        function adjustCompanionsRepeater(numTravelers) {
            var neededCompanions = numTravelers - 1;
            var $currentBlocks = $companionsList.find('.trekking-companion-block');
            var currentCount = $currentBlocks.length;

            if (neededCompanions > 0) {
                $companionsContainer.slideDown(250);

                if (currentCount < neededCompanions) {
                    // Append new blocks
                    for (var i = currentCount; i < neededCompanions; i++) {
                        var index = i + 1; // 1-based index for visual display
                        var blockHtml =
                            '<div class="trekking-companion-block" data-companion-index="' + i + '">' +
                                '<div class="trekking-companion-block-title">Companion #' + index + '</div>' +
                                '<div class="trekking-form-row">' +
                                    '<div class="trekking-form-group">' +
                                        '<label for="companion-name-' + index + '">Full Name</label>' +
                                        '<input id="companion-name-' + index + '" type="text" name="traveler_details[' + index + '][full_name]" class="trekking-input" required />' +
                                    '</div>' +
                                    '<div class="trekking-form-group">' +
                                        '<label>Age</label>' +
                                        '<input type="number" name="traveler_details[' + index + '][age]" class="trekking-input" min="1" max="120" />' +
                                    '</div>' +
                                '</div>' +
                                '<div class="trekking-form-row">' +
                                    '<div class="trekking-form-group">' +
                                        '<label>Gender</label>' +
                                        '<select name="traveler_details[' + index + '][gender]" class="trekking-select">' +
                                            '<option value="">-- Choose Gender --</option>' +
                                            '<option value="male">Male</option>' +
                                            '<option value="female">Female</option>' +
                                            '<option value="other">Other</option>' +
                                        '</select>' +
                                    '</div>' +
                                    '<div class="trekking-form-group">' +
                                        '<label>Passport Number</label>' +
                                        '<input type="text" name="traveler_details[' + index + '][passport_number]" class="trekking-input" />' +
                                    '</div>' +
                                '</div>' +
                            '</div>';
                        $companionsList.append(blockHtml);
                    }
                } else if (currentCount > neededCompanions) {
                    // Remove extra blocks from end
                    $companionsList.find('.trekking-companion-block').slice(neededCompanions).remove();
                }
            } else {
                $companionsContainer.slideUp(250, function() {
                    $companionsList.empty();
                });
            }
        }

        // Helper: Fetch Pricing and Departures from Server
        function updatePricingAndDepartures(trekId, departureId, travelers, updateDeparturesDropdown) {
            if (!trekId) {
                $priceSummary.hide();
                return;
            }

            $.ajax({
                url: trekking_ajax.ajax_url,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'trekking_get_pricing_details',
                    trek_id: trekId,
                    departure_id: departureId || 0,
                    travelers: travelers || 1
                },
                success: function(response) {
                    if (response.success && response.data) {
                        var data = response.data;

                        // 1. Update Departures Dropdown if requested
                        if (updateDeparturesDropdown) {
                            $departureSelect.empty();
                            $departureSelect.append('<option value="">-- Choose a Date --</option>');
                            if (data.departures && data.departures.length > 0) {
                                $.each(data.departures, function(idx, dep) {
                                    $departureSelect.append('<option value="' + dep.id + '" data-start-date="' + dep.start_date + '">' + dep.label + '</option>');
                                });
                            }
                            $departureSelect.append('<option value="custom">Custom Date Request</option>');
                        }

                        // 2. Update Pricing Displays
                        var basePrice = parseFloat(data.base_price) || 0;
                        var ppp = parseFloat(data.pricing.price_per_person) || 0;
                        var total = parseFloat(data.pricing.total_price) || 0;

                        if (basePrice > 0) {
                            $priceSummary.show();
                            $('#trekking-base-price-display').text('$' + Math.round(basePrice).toLocaleString());

                            // If user is getting a group rate or departure discount
                            if (ppp > 0 && ppp < basePrice) {
                                $('#trekking-group-discount-row').show();
                                $('#trekking-group-price-display').text('$' + Math.round(ppp).toLocaleString());
                            } else {
                                $('#trekking-group-discount-row').hide();
                            }

                            if (total > 0) {
                                $('#trekking-total-price-display').text('$' + Math.round(total).toLocaleString());
                            } else {
                                $('#trekking-total-price-display').text('Price on request');
                            }
                        } else {
                            $priceSummary.hide();
                        }
                    }
                }
            });
        }

        // Form Submit Handler
        $bookingForm.on('submit', function(e) {
            e.preventDefault();

            var $msgBox = $bookingForm.find('.trekking-booking-message');
            var $submitBtn = $('#trekking-booking-submit');
            var $btnText = $submitBtn.find('.trekking-btn-text');
            var $spinner = $submitBtn.find('.trekking-loading-spinner');

            // Hide/Reset message box
            $msgBox.hide().removeClass('success error').empty();

            // Disable submit
            $submitBtn.prop('disabled', true);
            $btnText.css('opacity', '0.6');
            $spinner.show();

            // Build request payload
            var formData = $bookingForm.serializeArray();
            var payload = {
                action: 'trekking_submit_booking',
                security: trekking_ajax.nonce,
                trek_id: $trekSelect.val(),
                departure_id: $departureSelect.val(),
                name: $('#booking_name').val(),
                email: $('#booking_email').val(),
                phone: $('#booking_phone').val(),
                date: $('#booking_date').val(),
                travelers: $travelersInput.val(),
                message: $('#booking_message').val() || ''
            };

            // Index zero is the lead traveler; companion fields start at one.
            payload['traveler_details[0][full_name]'] = $('#booking_name').val();

            // Add companion fields manually if needed (serializeArray takes care of standard structures, but we ensure it merges)
            $.each(formData, function(idx, obj) {
                payload[obj.name] = obj.value;
            });

            $.ajax({
                url: trekking_ajax.ajax_url,
                method: 'POST',
                data: payload,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $msgBox.addClass('success').html(response.data.message).fadeIn(300);

                        // Reset Form (except the trek selection if on detail page)
                        $bookingForm[0].reset();
                        adjustCompanionsRepeater(1);
                        $trekSelect.trigger('change');
                        $customDateGroup.hide();

                        // Scroll to message
                        $('html, body').animate({
                            scrollTop: $msgBox.offset().top - 120
                        }, 450);
                    } else {
                        $msgBox.addClass('error').html(response.data.message).fadeIn(300);
                    }
                },
                error: function() {
                    $msgBox.addClass('error').html('An error occurred while processing your request. Please try again.').fadeIn(300);
                },
                complete: function() {
                    // Re-enable submit
                    $submitBtn.prop('disabled', false);
                    $btnText.css('opacity', '1');
                    $spinner.hide();
                }
            });
        });
    }
});
