(function ($) {
    'use strict';

    function preloadMediaSelection(frame, ids) {
        var selection = frame.state().get('selection');
        selection.reset();

        ids.forEach(function (id) {
            var attachment = wp.media.attachment(id);
            attachment.fetch();
            selection.add(attachment);
        });
    }

    function initItineraryRepeater() {
        var $wrap = $('#trekking-itinerary-rows');

        if (!$wrap.length || !$('#tmpl-trekking-itinerary-row').length) {
            return;
        }

        var template = wp.template('trekking-itinerary-row');
        var factTemplate = $('#tmpl-trekking-itinerary-fact-row').length ? wp.template('trekking-itinerary-fact-row') : null;
        var imageFrame;
        var galleryFrame;

        $('#trekking-add-itinerary-row').on('click', function () {
            var index = Date.now();
            $wrap.append(template({ index: index }));
        });

        $wrap.on('click', '.trekking-remove-row', function () {
            $(this).closest('.trekking-itinerary-row').remove();
        });

        $wrap.on('click', '.trekking-add-itinerary-fact-row', function () {
            if (!factTemplate) {
                return;
            }

            var $row = $(this).closest('.trekking-itinerary-row');
            var dayIndex = $row.attr('data-index') || Date.now();
            var factIndex = Date.now();
            $row.find('.trekking-itinerary-fact-rows').append(factTemplate({
                dayIndex: dayIndex,
                factIndex: factIndex
            }));
        });

        $wrap.on('click', '.trekking-remove-itinerary-fact-row', function () {
            $(this).closest('.trekking-itinerary-fact-row').remove();
        });

        $wrap.on('click', '.trekking-select-itinerary-image', function (event) {
            event.preventDefault();

            var $row = $(this).closest('.trekking-itinerary-row');

            if (!imageFrame) {
                imageFrame = wp.media({
                    title: 'Select Itinerary Main Image',
                    button: { text: 'Use Image' },
                    multiple: false,
                    library: { type: 'image' }
                });
            }

            imageFrame.off('select').on('select', function () {
                var attachment = imageFrame.state().get('selection').first();
                if (!attachment) {
                    return;
                }

                var imageId = attachment.get('id');
                var sizes = attachment.get('sizes');
                var imageUrl = sizes && sizes.thumbnail ? sizes.thumbnail.url : attachment.get('url');
                renderItineraryImagePreview($row, imageId, imageUrl);
            });

            imageFrame.open();
        });

        $wrap.on('click', '.trekking-clear-itinerary-image', function (event) {
            event.preventDefault();
            renderItineraryImagePreview($(this).closest('.trekking-itinerary-row'), 0, '');
        });

        $wrap.on('click', '.trekking-select-itinerary-gallery', function (event) {
            event.preventDefault();

            var $row = $(this).closest('.trekking-itinerary-row');
            var $field = $row.find('.trekking-itinerary-gallery-ids');

            if (!galleryFrame) {
                galleryFrame = wp.media({
                    title: 'Select Itinerary Gallery Images',
                    button: { text: 'Use Images' },
                    multiple: true,
                    library: { type: 'image' }
                });
            }

            preloadMediaSelection(galleryFrame, parseGalleryIds($field.val()));
            galleryFrame.off('select').on('select', function () {
                var selection = galleryFrame.state().get('selection');
                var ids = [];

                selection.each(function (attachment) {
                    ids.push(attachment.get('id'));
                });

                renderItineraryGalleryPreview($row, ids);
            });

            galleryFrame.open();
        });

        $wrap.on('click', '.trekking-clear-itinerary-gallery', function (event) {
            event.preventDefault();
            renderItineraryGalleryPreview($(this).closest('.trekking-itinerary-row'), []);
        });
    }

    function renderItineraryImagePreview($row, imageId, imageUrl) {
        var $field = $row.find('.trekking-itinerary-image-id');
        var $preview = $row.find('.trekking-itinerary-image-preview');

        $field.val(imageId > 0 ? imageId : '');
        $preview.empty();

        if (imageId > 0 && imageUrl) {
            $preview.append($('<img />', { src: imageUrl, alt: '' }));
        }
    }

    function renderItineraryGalleryPreview($row, ids) {
        var $field = $row.find('.trekking-itinerary-gallery-ids');
        var $preview = $row.find('.trekking-itinerary-gallery-preview');

        $field.val(ids.join(','));
        $preview.empty();

        ids.forEach(function (id) {
            var attachment = wp.media.attachment(id);
            attachment.fetch().then(function () {
                var url = attachment.get('sizes') && attachment.get('sizes').thumbnail
                    ? attachment.get('sizes').thumbnail.url
                    : attachment.get('url');

                if (url) {
                    $preview.append($('<img />', { src: url, 'data-id': id, alt: '' }));
                }
            });
        });
    }

    function renderGalleryPreview(ids) {
        var $preview = $('#trekking-gallery-preview');
        if (!$preview.length) {
            return;
        }

        $preview.empty();

        ids.forEach(function (id) {
            var attachment = wp.media.attachment(id);
            attachment.fetch().then(function () {
                var url = attachment.get('sizes') && attachment.get('sizes').thumbnail
                    ? attachment.get('sizes').thumbnail.url
                    : attachment.get('url');

                if (!url) {
                    return;
                }

                var $item = $('<div />', {
                    class: 'trekking-slider-image-item',
                    css: {
                        position: 'relative',
                        width: '80px',
                        height: '80px'
                    }
                });

                $item.append(
                    $('<img />', {
                        src: url,
                        'data-id': id,
                        css: {
                            width: '80px',
                            height: '80px',
                            objectFit: 'cover',
                            border: '1px solid #ddd'
                        },
                        alt: ''
                    })
                );

                $item.append(
                    $('<button />', {
                        type: 'button',
                        class: 'button-link-delete trekking-remove-slider-image',
                        'data-id': id,
                        text: 'Remove',
                        css: {
                            position: 'absolute',
                            right: '2px',
                            bottom: '2px',
                            background: 'rgba(255,255,255,0.9)',
                            padding: '0 4px',
                            fontSize: '11px'
                        }
                    })
                );

                $preview.append($item);
            });
        });
    }

    function parseGalleryIds(value) {
        if (!value) {
            return [];
        }

        return value
            .split(',')
            .map(function (id) { return parseInt(id, 10); })
            .filter(function (id) { return !Number.isNaN(id) && id > 0; });
    }

    function initGalleryUploader() {
        var $field = $('#trek_gallery_ids');
        var $uploadButton = $('#trekking-gallery-upload');
        var $clearButton = $('#trekking-gallery-clear');
        var $preview = $('#trekking-gallery-preview');

        if (!$field.length || !$uploadButton.length || typeof wp === 'undefined' || !wp.media) {
            return;
        }

        renderGalleryPreview(parseGalleryIds($field.val()));

        var galleryFrame;

        function preloadSelection(frame, ids) {
            var selection = frame.state().get('selection');
            selection.reset();

            ids.forEach(function (id) {
                var attachment = wp.media.attachment(id);
                attachment.fetch();
                selection.add(attachment);
            });
        }

        $uploadButton.on('click', function (event) {
            event.preventDefault();

            if (galleryFrame) {
                preloadSelection(galleryFrame, parseGalleryIds($field.val()));
                galleryFrame.open();
                return;
            }

            galleryFrame = wp.media({
                title: 'Select Trek Slider Images',
                button: { text: 'Use Images' },
                multiple: true,
                library: { type: 'image' }
            });

            galleryFrame.on('select', function () {
                var selection = galleryFrame.state().get('selection');
                var ids = [];

                selection.each(function (attachment) {
                    ids.push(attachment.get('id'));
                });

                $field.val(ids.join(','));
                renderGalleryPreview(ids);
            });

            galleryFrame.open();
        });

        $clearButton.on('click', function (event) {
            event.preventDefault();
            $field.val('');
            renderGalleryPreview([]);
        });

        $preview.on('click', '.trekking-remove-slider-image', function (event) {
            event.preventDefault();
            var removeId = parseInt($(this).attr('data-id'), 10);
            var ids = parseGalleryIds($field.val()).filter(function (id) {
                return id !== removeId;
            });

            $field.val(ids.join(','));
            renderGalleryPreview(ids);
        });
    }

    function renderEquipmentImagePreview($row, imageId, imageUrl) {
        var $preview = $row.find('.trekking-equipment-image-preview');
        var $field = $row.find('.trekking-equipment-image-id');

        $field.val(imageId > 0 ? imageId : '');
        $preview.empty();

        if (imageId > 0 && imageUrl) {
            $preview.append($('<img />', { src: imageUrl, alt: '' }));
        }
    }

    function initEquipmentRepeater() {
        var $wrap = $('#trekking-equipment-sections');
        var $addButton = $('#trekking-add-equipment-row');

        if (!$wrap.length || !$addButton.length || !$('#tmpl-trekking-equipment-row').length) {
            return;
        }

        var template = wp.template('trekking-equipment-row');
        var imageFrame;

        $addButton.on('click', function () {
            var index = $wrap.find('.trekking-equipment-row').length;
            $wrap.append(template({ index: index }));
        });

        $wrap.on('click', '.trekking-remove-equipment-row', function () {
            $(this).closest('.trekking-equipment-row').remove();
        });

        $wrap.on('click', '.trekking-clear-equipment-image', function (event) {
            event.preventDefault();
            renderEquipmentImagePreview($(this).closest('.trekking-equipment-row'), 0, '');
        });

        $wrap.on('click', '.trekking-select-equipment-image', function (event) {
            event.preventDefault();

            var $row = $(this).closest('.trekking-equipment-row');

            if (!imageFrame) {
                imageFrame = wp.media({
                    title: 'Select Equipment Section Image',
                    button: { text: 'Use Image' },
                    multiple: false,
                    library: { type: 'image' }
                });
            }

            imageFrame.off('select').on('select', function () {
                var attachment = imageFrame.state().get('selection').first();
                if (!attachment) {
                    return;
                }

                var imageId = attachment.get('id');
                var sizes = attachment.get('sizes');
                var imageUrl = sizes && sizes.thumbnail ? sizes.thumbnail.url : attachment.get('url');
                renderEquipmentImagePreview($row, imageId, imageUrl);
            });

            imageFrame.open();
        });
    }

    function initAltitudeProfileRepeater() {
        var $wrap = $('#trekking-altitude-profile-rows');
        var $addButton = $('#trekking-add-altitude-profile-row');

        if (!$wrap.length || !$addButton.length || !$('#tmpl-trekking-altitude-profile-row').length) {
            return;
        }

        var template = wp.template('trekking-altitude-profile-row');

        $addButton.on('click', function () {
            var index = $wrap.find('.trekking-altitude-profile-row').length;
            $wrap.append(template({ index: index }));
        });

        $wrap.on('click', '.trekking-remove-altitude-profile-row', function () {
            $(this).closest('.trekking-altitude-profile-row').remove();
        });
    }

    function initGroupPricingRepeater() {
        var $wrap = $('#trekking-group-pricing-rows');
        var $addButton = $('#trekking-add-group-pricing-row');

        if (!$wrap.length || !$addButton.length || !$('#tmpl-trekking-group-pricing-row').length) {
            return;
        }

        var template = wp.template('trekking-group-pricing-row');

        $addButton.on('click', function () {
            var index = $wrap.find('.trekking-group-pricing-row').length;
            $wrap.append(template({ index: index }));
        });

        $wrap.on('click', '.trekking-remove-group-pricing-row', function () {
            $(this).closest('.trekking-group-pricing-row').remove();
        });
    }

    function initTripFactsRepeater() {
        var $wrap = $('#trekking-trip-fact-rows');
        var $addButton = $('#trekking-add-trip-fact-row');

        if (!$wrap.length || !$addButton.length || !$('#tmpl-trekking-trip-fact-row').length) {
            return;
        }

        var template = wp.template('trekking-trip-fact-row');

        $addButton.on('click', function () {
            var index = $wrap.find('.trekking-trip-fact-row').length;
            $wrap.append(template({ index: index }));
        });

        $wrap.on('click', '.trekking-remove-trip-fact-row', function () {
            $(this).closest('.trekking-trip-fact-row').remove();
        });
    }

    function initBadgesRepeater() {
        var $wrap = $('#trekking-badge-rows');
        var $addButton = $('#trekking-add-badge-row');

        if (!$wrap.length || !$addButton.length || !$('#tmpl-trekking-badge-row').length) {
            return;
        }

        var template = wp.template('trekking-badge-row');

        $addButton.on('click', function () {
            var index = $wrap.find('.trekking-badge-row').length;
            $wrap.append(template({ index: index }));
        });

        $wrap.on('click', '.trekking-remove-badge-row', function () {
            $(this).closest('.trekking-badge-row').remove();
        });
    }

    function initLinkCopy() {
        var $panel = $('.trekking-link-panel');

        if (!$panel.length) {
            return;
        }

        function fallbackCopy(input) {
            if (!input) {
                return false;
            }

            input.focus();
            input.select();

            try {
                return document.execCommand('copy');
            } catch (error) {
                return false;
            }
        }

        $panel.on('click', '.trekking-copy-button', function (event) {
            event.preventDefault();

            var $button = $(this);
            var target = $button.data('target');
            var $field = target ? $(target) : $button.prev('input');

            if (!$field.length) {
                return;
            }

            var input = $field.get(0);
            var value = $field.val() || '';

            function setStatus(label) {
                $button.text(label);
                window.setTimeout(function () {
                    $button.text('Copy');
                }, 2000);
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(value)
                    .then(function () {
                        setStatus('Copied');
                    })
                    .catch(function () {
                        setStatus(fallbackCopy(input) ? 'Copied' : 'Copy');
                    });
            } else {
                setStatus(fallbackCopy(input) ? 'Copied' : 'Copy');
            }
        });
    }

    function initFaqTopicBuilder() {
        var $wrap = $('#trekking-faq-topic-groups');
        var $addGroupButton = $('#trekking-add-faq-topic-group');

        if (
            !$wrap.length ||
            !$addGroupButton.length ||
            !$('#tmpl-trekking-faq-topic-group').length ||
            !$('#tmpl-trekking-faq-qa-row').length
        ) {
            return;
        }

        var canUseWpTemplate = typeof wp !== 'undefined' && typeof wp.template === 'function';
        var groupTemplate = canUseWpTemplate ? wp.template('trekking-faq-topic-group') : null;
        var qaTemplate = canUseWpTemplate ? wp.template('trekking-faq-qa-row') : null;

        function getGroupIndexFromName(nameAttr) {
            var match = /trekking_faq_topic_groups\[(\d+)\]/.exec(nameAttr || '');
            return match ? parseInt(match[1], 10) : 0;
        }

        $addGroupButton.on('click', function () {
            var groupIndex = Date.now();
            if (!groupTemplate) {
                return;
            }
            $wrap.append(groupTemplate({ groupIndex: groupIndex }));
        });

        $wrap.on('click', '.trekking-remove-faq-topic-group', function () {
            $(this).closest('.trekking-faq-topic-group').remove();
        });

        $wrap.on('click', '.trekking-add-faq-qa-row', function () {
            var $group = $(this).closest('.trekking-faq-topic-group');
            var nameAttr = $group.find('select[name^="trekking_faq_topic_groups["]').attr('name');
            var groupIndex = getGroupIndexFromName(nameAttr);
            var faqIndex = $group.find('.trekking-faq-qa-row').length;
            if (!qaTemplate) {
                return;
            }
            $group.find('.trekking-faq-qa-rows').append(qaTemplate({ groupIndex: groupIndex, faqIndex: faqIndex }));
        });

        $wrap.on('click', '.trekking-remove-faq-qa-row', function () {
            $(this).closest('.trekking-faq-qa-row').remove();
        });
    }

    function initAdminTabs() {
        var $wrapper = $('.trekking-admin-tabs-wrapper');
        if (!$wrapper.length) {
            return;
        }

        $wrapper.on('click', '.trekking-admin-tabs-nav a', function (event) {
            event.preventDefault();
            var $link = $(this);
            var target = $link.attr('href');

            $link.parent('li').addClass('active').siblings().removeClass('active');
            $wrapper.find(target).addClass('active').siblings().removeClass('active');
        });
    }

    $(function () {
        initItineraryRepeater();
        initGalleryUploader();
        initEquipmentRepeater();
        initAltitudeProfileRepeater();
        initGroupPricingRepeater();
        initTripFactsRepeater();
        initBadgesRepeater();
        initLinkCopy();
        initFaqTopicBuilder();
        initAdminTabs();
    });
})(jQuery);
