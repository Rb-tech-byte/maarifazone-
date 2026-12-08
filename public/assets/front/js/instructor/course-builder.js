
const appBaseUrl = ($('meta[name="app-url"]').attr('content') || window.location.origin).replace(/\/+$/, '');
let currentStep = 1;
let topics = [];
window.quillEditor = null;
let topicSortableInstance = null;
const contentSortableInstances = {};

$(document).ready(function () {
    // Initialize Quill Rich Text Editor first
    if ($('.rich-editor').length) {
        window.quillEditor = new Quill('.rich-editor', {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline'],
                    ['link'],
                    [{ 'align': [] }],
                    [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                    ['image']
                ]
            },
            placeholder: 'Describe your course...'
        });

        if (typeof courseData !== 'undefined' && courseData && courseData.description) {
            quillEditor.root.innerHTML = courseData.description;
        }

        $('.ql-toolbar').hide();

        $('.toolbar-btn').on('click', function (e) {
            e.preventDefault();
            const command = $(this).data('command');
            const value = $(this).data('value');

            if (command) {
                quillEditor.focus();
                if (value) {
                    quillEditor.format(command, value);
                } else {
                    quillEditor.format(command, !quillEditor.getFormat()[command]);
                }
            }
        });

        $('.format-select').on('change', function () {
            const format = $(this).val();
            quillEditor.format('header', format === 'Paragraph' ? false : parseInt(format.replace('Heading ', '')));
        });
    }

    const categorySelectEl = document.getElementById('course_category_id');
    const categoryLabelEl = document.getElementById('category_label');
    const languageSelectEl = document.getElementById('course_language_id');
    const languageLabelEl = document.getElementById('language_label');

    const syncTaxonomyLabels = () => {
        if (categorySelectEl && categoryLabelEl) {
            const selected = categorySelectEl.selectedOptions[0];
            if (selected && selected.value) {
                categoryLabelEl.value = selected.text.trim();
            } else if (selected && !selected.value) {
                categoryLabelEl.value = '';
            }
        }

        if (languageSelectEl && languageLabelEl) {
            const selected = languageSelectEl.selectedOptions[0];
            if (selected && selected.value) {
                languageLabelEl.value = selected.text.trim();
            } else if (selected && !selected.value) {
                languageLabelEl.value = '';
            }
        }
    };

    if (categorySelectEl && categoryLabelEl) {
        categorySelectEl.addEventListener('change', syncTaxonomyLabels);
    }

    if (languageSelectEl && languageLabelEl) {
        languageSelectEl.addEventListener('change', syncTaxonomyLabels);
    }

    syncTaxonomyLabels();

    // Initialize course data if editing
    if (typeof courseData !== 'undefined' && courseData) {

        if (categorySelectEl && courseData.course_category_id) {
            categorySelectEl.value = courseData.course_category_id;
        }

        if (languageSelectEl && courseData.course_language_id) {
            languageSelectEl.value = courseData.course_language_id;
        }

        topics = (courseData.topics || []).map(function (topic) {
            return {
                id: topic.id || Math.floor(Date.now() * 1000 + Math.random() * 1000),
                title: topic.title || '',
                description: topic.description || '',
                is_free: Boolean(topic.is_free),
                price: parseFloat(topic.price || 0) || 0,
                lessons: (topic.lessons || []).map(function (lesson) {
                    const lType = lesson.lessonType || lesson.contentType || 'video';
                    return {
                        id: lesson.id || Math.floor(Date.now() * 1000 + Math.random() * 1000),
                        title: lesson.title || '',
                        type: 'lesson',
                        lessonType: lType,
                        contentType: lType,
                        description: lesson.description || '',
                        contentText: lesson.contentText || '',
                        videoType: lesson.videoMediaAssetId ? 'vault' : (lesson.videoType === 'live' ? 'live' : 'upload'),
                        videoUrl: lesson.videoUrl || '',
                        videoFile: null,
                        videoPath: lesson.videoPath || null,
                        videoMediaAssetId: lesson.videoMediaAssetId || null,
                        videoMediaAsset: lesson.videoMediaAsset || null,
                        videoUploadProgress: null,
                        attachmentPath: lesson.attachmentPath || null,
                        attachmentName: lesson.attachmentName || (lesson.attachmentMediaAsset ? lesson.attachmentMediaAsset.original_filename : ''),
                        attachmentType: lesson.attachmentType || '',
                        attachmentMediaAssetId: lesson.attachmentMediaAssetId || null,
                        attachmentMediaAsset: lesson.attachmentMediaAsset || null,
                        materialUploadProgress: null,
                        materialFile: null,
                        duration: lesson.duration || '',
                        isPreview: Boolean(lesson.isPreview || lesson.isFree),
                        isFree: Boolean(lesson.isFree || lesson.isPreview),
                        price: parseFloat(lesson.price || 0) || 0,
                        isLive: Boolean(lesson.isLive)
                    };
                }),
                items: []
            };
        });

        if (courseData.featured_image) {
            $('#featuredImagePreview').html(`<img src="${courseData.featured_image}" alt="Featured Image">`);
        }

        if (courseData.intro_media_asset) {
            const a = courseData.intro_media_asset;
            window.mzIntroMediaAsset = a;
            $('#introMediaAssetId').val(a.id);
            $('#introVideoPreview').html(`
                <i class="fas fa-check-circle text-success"></i>
                <span>${a.original_filename || 'Intro Video'}</span>
                <small class="text-success fw-semibold">${a.status_label || 'Ready to Stream'} &bull; Click to replace</small>
            `);
        } else if (courseData.intro_video) {
            $('#introVideoPreview').html(`
                <i class="fas fa-play-circle"></i>
                <span>Current intro video</span>
                <small>Click to replace</small>
            `);
        }

        if (topics.length > 0) {
            topics.forEach(initialiseTopicItemsFromChildren);
            renderTopics();
        }
    }

    function toggleMaxStudentField() {
        const isChecked = $('#public_course').prop('checked');
        const maxStudentsField = $('#max_students');

        if (isChecked) {
            maxStudentsField.prop('disabled', true);
            maxStudentsField.css('opacity', '0.6');
            maxStudentsField.css('cursor', 'not-allowed');
        } else {
            maxStudentsField.prop('disabled', false);
            maxStudentsField.css('opacity', '1');
            maxStudentsField.css('cursor', 'text');
        }
    }

    toggleMaxStudentField();

    $('#public_course').on('change', toggleMaxStudentField);

    $('#schedule_enabled').on('change', function () {
        const isChecked = $(this).prop('checked');
        const datePicker = $('#schedule-date-picker');

        if (isChecked) {
            datePicker.slideDown(300);
        } else {
            datePicker.slideUp(300);
            $('#schedule_date').val('');
        }
    });

    $('.progress-step').on('click', function () {
        const step = $(this).data('step');
        changeStep(step);
    });

    $('.tab-btn').on('click', function () {
        const tab = $(this).data('tab');
        if (tab) {
            $('.tab-btn').removeClass('active');
            $(this).addClass('active');
            $('.tab-pane').removeClass('active');
            $(`#${tab}-tab`).addClass('active');
        }
    });

    $('input[name="pricing_model"]').on('change', function () {
        if ($(this).val() === 'paid') {
            $('#pricingFields').slideDown();
        } else {
            $('#pricingFields').slideUp();
        }
    });

    const $pricingFields = $('#pricingFields');
    if ($pricingFields.length) {
        const exchangeRate = parseFloat($pricingFields.data('exchange-rate')) || 2500;
        let lastSelectedCurrency = $('input[name="price_currency"]:checked').val() || 'TZS';

        const formatMoneyPreview = (amount, code) => {
            const num = parseFloat(amount);
            if (isNaN(num) || num <= 0) return null;
            const formatted = num.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            return code === 'USD' ? `$${formatted}` : `TZS ${formatted}`;
        };

        const refreshPriceConversionPreview = () => {
            const currentCode = $('input[name="price_currency"]:checked').val() || 'TZS';
            const targetCode = currentCode === 'USD' ? 'TZS' : 'USD';
            const symbol = currentCode === 'USD' ? '$' : 'TZS';
            $('.maarifazone-price-currency-symbol').text(symbol);

            const regVal = parseFloat($('#regularPriceInput').val());
            const saleVal = parseFloat($('#salePriceInput').val());
            const convert = (val) => currentCode === 'USD' ? (val * exchangeRate) : (val / exchangeRate);

            const parts = [];
            if (!isNaN(regVal) && regVal > 0) {
                parts.push(`Regular: <strong>${formatMoneyPreview(convert(regVal), targetCode)}</strong>`);
            }
            if (!isNaN(saleVal) && saleVal > 0) {
                parts.push(`Sale: <strong>${formatMoneyPreview(convert(saleVal), targetCode)}</strong>`);
            }

            const label = targetCode === 'USD' ? 'USD ($)' : 'TSH (TZS)';
            $('#maarifazone-price-conversion-preview').html(
                parts.length
                    ? `<i class="fas fa-exchange-alt mr-1"></i> Equivalent in ${label}: ${parts.join(' &middot; ')}`
                    : ''
            );
        };

        $('input[name="price_currency"]').on('change', function () {
            const nextCode = $(this).val();
            if (nextCode && nextCode !== lastSelectedCurrency) {
                const convertInput = ($input) => {
                    const val = parseFloat($input.val());
                    if (!isNaN(val) && val > 0) {
                        const converted = nextCode === 'TZS' ? (val * exchangeRate) : (val / exchangeRate);
                        $input.val(converted.toFixed(2));
                    }
                };
                convertInput($('#regularPriceInput'));
                convertInput($('#salePriceInput'));
                lastSelectedCurrency = nextCode;
            }
            refreshPriceConversionPreview();
        });

        $('#regularPriceInput, #salePriceInput').on('input', refreshPriceConversionPreview);
        refreshPriceConversionPreview();
    }

    $('#featuredImage').on('change', function (e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function (e) {
                $('#featuredImagePreview').html(`<img src="${e.target.result}" alt="Featured Image">`);
            };
            reader.readAsDataURL(file);
        }
    });
    $('#featuredImagePreview').on('click', function () {
        $('#featuredImage').click();
    });

    $('#introVideo').on('change', async function (e) {
        const file = e.target.files[0];
        if (!file) return;

        const $progressWrap = $('#introVideoUploadProgress');
        const $bar = $progressWrap.find('.progress-bar');
        const $status = $progressWrap.find('.intro-upload-status');
        $progressWrap.show();
        $bar.css('width', '2%');
        $status.text(`Uploading ${file.name} (0%)...`);

        $('#introVideoPreview').html(`
            <i class="fas fa-spinner fa-spin text-primary"></i>
            <span>${file.name}</span>
            <small>Uploading...</small>
        `);

        try {
            const asset = await uploadMediaAssetChunked(file, 'intro_video', {
                onProgress: (pct) => {
                    $bar.css('width', `${pct}%`);
                    $status.text(`Uploading ${file.name} (${pct}%)...`);
                },
                onStatusUpdate: (updated) => {
                    $('#introVideoPreview').html(`
                        <i class="fas fa-check-circle text-success"></i>
                        <span>${updated.original_filename || file.name}</span>
                        <small class="text-success fw-semibold">${updated.status_label || 'Ready to Stream'} &bull; Click to replace</small>
                    `);
                    $status.text(updated.status_label || 'Ready to Stream');
                }
            });
            $('#introMediaAssetId').val(asset.id);
            window.mzIntroMediaAsset = asset;
            $bar.css('width', '100%').removeClass('progress-bar-animated');
            $status.text(asset.status_label || 'Uploaded');
            $('#introVideoPreview').html(`
                <i class="fas fa-check-circle text-success"></i>
                <span>${asset.original_filename || file.name}</span>
                <small class="text-success fw-semibold">${asset.status_label || 'Ready'} &bull; Click to replace</small>
            `);
            // Clear raw file input so form submit uses intro_media_asset_id instead of re-uploading
            e.target.value = '';
            mzSaveBuilderDraftNow();
        } catch (err) {
            $progressWrap.hide();
            alert(err.message || 'Failed to upload intro video.');
            $('#introVideoPreview').html(`
                <i class="fas fa-video"></i>
                <span>Click to upload intro video</span>
                <small class="text-danger">Upload failed — please try again</small>
            `);
        }
    });
    $('#introVideoPreview').on('click', function () {
        $('#introVideo').click();
    });

    $('#courseBuilderForm').on('submit', function (e) {
        e.preventDefault();
        submitForm();
    });

    // Restore unsaved Course Builder draft after re-login or sudden logout, then start auto-save & keepalive
    mzRestoreBuilderDraftIfPresent();
    mzInitBuilderAutoSaveAndKeepalive();

});

function changeStep(step) {
    currentStep = step;
    $('.builder-step').removeClass('active');
    $(`.builder-step[data-step="${step}"]`).addClass('active');
    $('.progress-step').removeClass('active');
    $(`.progress-step[data-step="${step}"]`).addClass('active');

    if (step === 1) {
        $('.btn-prev').hide();
    } else {
        $('.btn-prev').show();
    }

    const existingStatus = ($('#courseBuilderForm').attr('data-course-status') || '').toLowerCase();

    if (step === 3) {
        if (existingStatus === 'published') {
            $('.btn-next').html('<i class="fas fa-check-circle"></i> Update &amp; Keep Published');
            $('.btn-next').attr('onclick', 'submitForm(true, false)');
            $('#publishBtn').html('<i class="fas fa-save mr-1"></i> Save Changes').show();
            if (!$('#moveToDraftBtn').length) {
                $('.btn-next').before('<button type="button" id="moveToDraftBtn" class="btn btn-sm btn-outline-secondary mr-2" onclick="submitForm(false, true)"><i class="fas fa-file-alt mr-1"></i> Save as Draft</button>');
            }
            $('#moveToDraftBtn').show();
        } else {
            $('.btn-next').html('<i class="fas fa-save"></i> Save as Draft');
            $('.btn-next').attr('onclick', 'submitForm(false, true)');
            $('#publishBtn').html('<i class="fas fa-rocket mr-1"></i> Publish').show();
            $('#moveToDraftBtn').hide();
        }
    } else {
        $('.btn-next').html('Next <i class="fas fa-chevron-right"></i>');
        $('.btn-next').attr('onclick', 'nextStep()');
        $('#publishBtn').hide();
        $('#moveToDraftBtn').hide();
    }

    if (typeof mzScheduleDraftSave === 'function') {
        mzScheduleDraftSave();
    }
}

function nextStep() {
    if (currentStep < 3) {
        changeStep(currentStep + 1);
    }
}

function previousStep() {
    if (currentStep > 1) {
        changeStep(currentStep - 1);
    }
}

$(document).on('click', '#publishBtn', function () {
    submitForm(true, false);
});

function submitForm(publish = false, explicitDraft = false) {
    const form = $('#courseBuilderForm')[0];
    const formData = new FormData();

    const csrfToken = $('input[name="_token"]').val();
    formData.append('_token', csrfToken);

    const methodInput = $('input[name="_method"]');
    if (methodInput.length > 0) {
        formData.append('_method', methodInput.val());
    }

    $(form).find('input[type="hidden"], input[type="text"], input[type="number"], input[type="email"], input[type="url"], input[type="datetime-local"], select, textarea, input[type="radio"]:checked').each(function () {
        const name = $(this).attr('name');
        const value = $(this).val();
        if (!name || name === '_token' || name === '_method' || value === null || value === undefined) {
            return;
        }
        formData.append(name, value);
    });

    $(form).find('input[type="checkbox"]:checked').each(function () {
        const name = $(this).attr('name');
        if (!name || name === 'public_course' || name === 'schedule_enabled' || name === 'is_live_course') {
            return;
        }
        formData.append(name, $(this).val() || '1');
    });

    const publicCourseCheckbox = $('#public_course');
    formData.append('public_course', publicCourseCheckbox.is(':checked') ? '1' : '0');

    const scheduleEnabledCheckbox = $('#schedule_enabled');
    formData.append('schedule_enabled', scheduleEnabledCheckbox.is(':checked') ? '1' : '0');

    const isLiveCourseCheckbox = $('#is_live_course');
    if (isLiveCourseCheckbox.length > 0) {
        formData.append('is_live_course', isLiveCourseCheckbox.is(':checked') ? '1' : '0');
    }

    const featuredImageInput = document.getElementById('featuredImage');
    if (featuredImageInput && featuredImageInput.files && featuredImageInput.files.length > 0) {
        formData.append('featured_image', featuredImageInput.files[0]);
    }

    if (window.activeMediaUploads && window.activeMediaUploads > 0) {
        alert('Please wait for your active media upload(s) to finish before saving the course.');
        return;
    }

    const introMediaAssetIdVal = $('#introMediaAssetId').val();
    if (introMediaAssetIdVal) {
        formData.set('intro_media_asset_id', introMediaAssetIdVal);
    }

    const introVideoInput = document.getElementById('introVideo');
    if (!introMediaAssetIdVal && introVideoInput && introVideoInput.files && introVideoInput.files.length > 0) {
        formData.append('intro_video', introVideoInput.files[0]);
    }

    const existingStatus = ($('#courseBuilderForm').attr('data-course-status') || '').toLowerCase();
    const shouldPublish = publish || (!explicitDraft && existingStatus === 'published');

    if (shouldPublish) {
        formData.append('status', 'published');
        formData.append('publish', '1');
        formData.set('visibility', 'public');
    } else {
        formData.append('status', 'draft');
        if (explicitDraft) {
            formData.append('explicit_draft', '1');
        }
    }

    if (quillEditor) {
        const content = quillEditor.root.innerHTML;
        $('.rich-editor-textarea').val(content);
        formData.append('description', content);
    }

    const topicsData = JSON.stringify(topics);
    formData.append('topics_json', topicsData);

    topics.forEach((topic, topicIndex) => {
        formData.append(`topics[${topicIndex}][title]`, topic.title || '');
        formData.append(`topics[${topicIndex}][description]`, topic.description || '');
        formData.append(`topics[${topicIndex}][order]`, topicIndex);
        formData.append(`topics[${topicIndex}][is_free]`, topic.is_free ? '1' : '0');
        formData.append(`topics[${topicIndex}][price]`, topic.price || 0);

        if (topic.id) {
            formData.append(`topics[${topicIndex}][id]`, topic.id);
        }

        if (topic.lessons && topic.lessons.length > 0) {
            topic.lessons.forEach((lesson, lessonIndex) => {
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][title]`, lesson.title || '');
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][description]`, lesson.description || '');
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][lesson_type]`, lesson.lessonType || lesson.contentType || 'video');
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][content_text]`, lesson.contentText || '');
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][video_type]`, lesson.videoMediaAssetId ? 'vault' : (lesson.videoType || 'upload'));
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][video_url]`, '');
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][duration]`, lesson.duration || '');
                if (lesson.videoMediaAssetId) {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][video_media_asset_id]`, lesson.videoMediaAssetId);
                } else {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][video_media_asset_id]`, '');
                }
                if (lesson.attachmentMediaAssetId) {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][attachment_media_asset_id]`, lesson.attachmentMediaAssetId);
                } else {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][attachment_media_asset_id]`, '');
                }
                if (lesson.attachmentName) {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][attachment_name]`, lesson.attachmentName);
                }
                const isPreview = lesson.isPreview === true || lesson.isPreview === 'true' || lesson.isPreview === 1 || lesson.isPreview === '1';
                const isFree = lesson.isFree === true || lesson.isFree === 'true' || lesson.isFree === 1 || isPreview;
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][is_preview]`, isPreview ? '1' : '0');
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][is_free]`, isFree ? '1' : '0');
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][price]`, lesson.price || 0);
                formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][order]`, lessonIndex);

                if (lesson.id) {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][id]`, lesson.id);
                }
                if (lesson.videoPath) {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][video_path]`, lesson.videoPath);
                }
                if (lesson.attachmentPath) {
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][attachment_path]`, lesson.attachmentPath);
                }

                if (lesson.videoType === 'upload' && lesson.videoFile && lesson.videoFile.file) {
                    const videoFile = lesson.videoFile.file;
                    if (videoFile instanceof File) {
                        formData.append(`lesson_video_${topicIndex}_${lessonIndex}`, videoFile);
                        formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][video_file]`, videoFile);
                    }
                }

                const matFile = lesson.materialFile instanceof File ? lesson.materialFile : (lesson.materialFile && lesson.materialFile.file instanceof File ? lesson.materialFile.file : null);
                if (matFile) {
                    formData.append(`lesson_material_${topicIndex}_${lessonIndex}`, matFile);
                    formData.append(`topics[${topicIndex}][lessons][${lessonIndex}][material_file]`, matFile);
                }
            });
        }
    });

    const submitBtn = $('.btn-next');
    const publishBtn = $('#publishBtn');
    const originalNextText = submitBtn.html();
    const originalPublishText = publishBtn.html();
    const isPublishing = shouldPublish;

    // Disable both buttons
    submitBtn.prop('disabled', true);
    publishBtn.prop('disabled', true);

    if (isPublishing) {
        publishBtn.html('<i class="fas fa-spinner fa-spin"></i> Publishing...');
    } else {
        submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Saving...');
    }

    $.ajax({
        url: mzSameOriginUrl(form.action),
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        xhrFields: {
            withCredentials: true
        },
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        success: function (response) {
            mzClearBuilderDraft();
            const successText = isPublishing ? '<i class="fas fa-check-circle"></i> Published &amp; Saved!' : '<i class="fas fa-check"></i> Draft Saved!';
            submitBtn.prop('disabled', false).html(successText);
            publishBtn.prop('disabled', false).html(isPublishing ? successText : originalPublishText);
            submitBtn.css('background', isPublishing ? '#f99f1e' : '#10b981');
            if (isPublishing) publishBtn.css('background', '#f99f1e');

            $('#publishBtn').hide();

            $('.course-builder-form .alert-danger').remove();

            const successMessage = isPublishing
                ? 'Course submitted successfully! It is now pending admin approval and will be published once approved.'
                : (response.message || 'Course saved as draft successfully!');

            const successHtml = `
                <div class="alert alert-success" style="background: ${isPublishing ? '#f99f1e' : '#10b981'}; color: white; border: none; border-radius: 8px; padding: 15px 20px; margin-bottom: 20px;">
                    <i class="fas fa-${isPublishing ? 'rocket' : 'check-circle'} me-2"></i>
                    <strong>Success!</strong> ${successMessage}
                </div>
            `;
            $('.course-builder-form').prepend(successHtml);

            $('html, body').animate({ scrollTop: 0 }, 500);

            setTimeout(function () {
                if (response.course && response.course.url) {
                    window.location.href = response.course.url;
                } else {
                    window.location.href = `${appBaseUrl}/instructor/courses`;
                }
            }, 2500);
        },
        error: function (xhr) {
            submitBtn.prop('disabled', false).html(originalNextText);
            publishBtn.prop('disabled', false).html(originalPublishText);

            $('.course-builder-form .alert-success').remove();

            if (xhr.status === 422) {
                const response = xhr.responseJSON;
                let errorHtml = '<div class="alert alert-danger" style="background: #ef4444; color: white; border: none; border-radius: 8px; padding: 15px 20px; margin-bottom: 20px;"><ul class="mb-0" style="padding-left: 20px;">';

                if (response && response.errors) {
                    Object.keys(response.errors).forEach(function (key) {
                        response.errors[key].forEach(function (error) {
                            errorHtml += '<li>' + error + '</li>';
                        });
                    });
                } else if (response && response.message) {
                    errorHtml += '<li>' + response.message + '</li>';
                } else {
                    errorHtml += '<li>Please check the form for errors.</li>';
                }

                errorHtml += '</ul></div>';
                $('.course-builder-form').prepend(errorHtml);
            } else {
                let errorMessage = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'An error occurred while saving the course. Please try again.';

                if (xhr.status === 401 || xhr.status === 419) {
                    mzSaveBuilderDraftNow();
                    const reloginUrl = (xhr.responseJSON && xhr.responseJSON.login_url) || mzBuildResumeLoginUrl();
                    mzShowSessionExpiredBanner(reloginUrl);
                    return;
                } else if (xhr.status === 413) {
                    errorMessage = 'The upload payload was too large for the server. Please upload videos individually before saving.';
                }

                const errorHtml = `
                    <div class="alert alert-danger" style="background: #ef4444; color: white; border: none; border-radius: 8px; padding: 15px 20px; margin-bottom: 20px;">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <strong>Error!</strong> ${errorMessage}
                    </div>
                `;
                $('.course-builder-form').prepend(errorHtml);
            }

            $('html, body').animate({ scrollTop: 0 }, 500);
        }
    });
}

function addTopic() {
    const topicId = Date.now();
    const pricingModel = $('input[name="pricing_model"]:checked').val() || 'free';
    const isCourseFree = pricingModel === 'free';
    const isFirstTopic = topics.length === 0;
    const isTopicFree = isCourseFree || isFirstTopic;

    let suggestedPrice = '';
    if (!isTopicFree) {
        const currency = $('input[name="price_currency"]:checked').val() || 'TZS';
        const saleVal = parseFloat($('input[name="sale_price"]').val() || '0') || 0;
        const regVal = parseFloat($('input[name="regular_price"]').val() || '0') || 0;
        const fullPrice = saleVal > 0 ? saleVal : regVal;
        if (fullPrice > 0) {
            const raw = fullPrice * 0.55;
            suggestedPrice = String(
                currency === 'TZS'
                    ? Math.max(1000, Math.round(raw / 1000) * 1000)
                    : Math.max(1, Math.round(raw))
            );
        }
    }

    const topic = {
        id: topicId,
        title: isFirstTopic ? 'Module 1: Introduction & Foundations' : `Module ${topics.length + 1}`,
        description: '',
        is_free: isTopicFree,
        price: suggestedPrice,
        lessons: [],
        items: []
    };
    topics.push(topic);
    renderTopics();
}

function renderTopics() {
    const container = $('#curriculumContainer');

    const expandedStates = {};
    topics.forEach(topic => {
        const topicCard = $(`.topic-card[data-topic-id="${topic.id}"]`);
        if (topicCard.length) {
            const topicBody = topicCard.find(`.topic-body[data-topic-body="${topic.id}"]`);
            expandedStates[topic.id] = topicBody.is(':visible');
        }
    });

    container.empty();

    Object.keys(contentSortableInstances).forEach(key => {
        const stillExists = topics.some(topic => String(topic.id) === key);
        if (!stillExists) {
            const instance = contentSortableInstances[key];
            if (instance && typeof instance.destroy === 'function') {
                instance.destroy();
            }
            delete contentSortableInstances[key];
        }
    });

    topics.forEach((topic, index) => {
        if (!Array.isArray(topic.items)) {
            topic.items = [];
        }

        const isFree = topic.is_free === true || topic.is_free === 'true' || topic.is_free === 1 || topic.is_free === '1';
        const isTopicExpanded = expandedStates[topic.id] !== false;
        const lessonCount = (topic.lessons || []).length;

        const topicHtml = `
            <div class="topic-card" data-topic-id="${topic.id}">
                <div class="topic-header">
                    <div class="topic-drag-handle" title="Drag to reorder topic">
                        <i class="fas fa-grip-vertical"></i>
                    </div>
                    <span class="badge rounded-pill" style="background: #0f172a; color: #ffffff; font-size: 11px; padding: 6px 10px; font-weight: 600;">
                        Topic ${index + 1}
                    </span>
                    <input type="text" class="topic-title-input" value="${topic.title || ''}" placeholder="Topic Title" onchange="updateTopic(${topic.id}, 'title', this.value)">
                    <span class="badge bg-light text-dark border" style="font-size: 11px; padding: 6px 9px; font-weight: 600;">
                        ${lessonCount} ${lessonCount === 1 ? 'Lesson' : 'Lessons'}
                    </span>
                    <div class="topic-actions">
                        <button type="button" class="topic-action-btn btn-copy" onclick="copyTopic(${topic.id})" title="Duplicate this topic">
                            <i class="fas fa-copy"></i>
                            <span>Copy</span>
                        </button>
                        <button type="button" class="topic-action-btn btn-delete" onclick="deleteTopic(${topic.id})" title="Delete this topic">
                            <i class="fas fa-trash-alt"></i>
                            <span>Delete</span>
                        </button>
                        <button type="button" class="topic-action-btn btn-toggle ${isTopicExpanded ? '' : 'is-collapsed'}" data-topic-toggle="${topic.id}" onclick="toggleTopic(${topic.id})" title="${isTopicExpanded ? 'Collapse topic' : 'Expand topic'}">
                            <i class="fas fa-chevron-${isTopicExpanded ? 'up' : 'down'}"></i>
                            <span>${isTopicExpanded ? 'Collapse' : 'Expand'}</span>
                        </button>
                    </div>
                </div>
                <div class="topic-body" data-topic-body="${topic.id}" style="display: ${isTopicExpanded ? 'block' : 'none'};">
                    <div class="topic-description" style="margin-bottom: 12px;">
                        <textarea class="form-control" rows="2" placeholder="Topic description..." onchange="updateTopic(${topic.id}, 'description', this.value)">${topic.description || ''}</textarea>
                    </div>
                    <div class="topic-pricing-row" style="display: flex; flex-wrap: wrap; gap: 16px; align-items: center; padding: 12px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 15px;">
                        <label style="display: inline-flex; align-items: center; gap: 8px; margin: 0; font-weight: 600; font-size: 13px; color: #0f172a; cursor: pointer;">
                            <input type="checkbox" ${isFree ? 'checked' : ''} onchange="updateTopic(${topic.id}, 'is_free', this.checked); renderTopics();" style="width: 17px; height: 17px; accent-color: #10b981; cursor: pointer;">
                            <span><i class="fas fa-gift text-success me-1"></i> Free Topic</span>
                        </label>
                        <div style="display: inline-flex; align-items: center; gap: 8px;">
                            <span style="font-size: 13px; font-weight: 600; color: #475569;">Standalone Price (TZS):</span>
                            <input type="number" min="0" step="1000" class="form-control form-control-sm" style="width: 160px; font-weight: 600;" placeholder="e.g. 50000" value="${topic.price || ''}" ${isFree ? 'disabled' : ''} onchange="updateTopic(${topic.id}, 'price', this.value)">
                        </div>
                        <span style="font-size: 12px; color: #64748b; flex: 1 1 200px;">
                            ${isFree ? '<span class="text-success fw-bold"><i class="fas fa-check-circle"></i> Free for all scholars</span>' : (topic.price && topic.price > 0 ? `<span class="text-primary fw-bold">TZS ${Number(topic.price).toLocaleString()}</span> (Scholars can unlock this module individually or buy the full course)` : '<span class="text-warning fw-bold"><i class="fas fa-info-circle"></i> Add a standalone module price so scholars can unlock this module or buy full course</span>')}
                        </span>
                    </div>
                    <div class="topic-actions-row" style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 15px;">
                        <button type="button" class="btn-add-content" onclick="addLesson(${topic.id}, 'video')">
                            <i class="fas fa-video text-primary"></i> Video Lecture
                        </button>
                        <button type="button" class="btn-add-content" onclick="addLesson(${topic.id}, 'text')">
                            <i class="fas fa-file-alt text-info"></i> Text / Notes
                        </button>
                        <button type="button" class="btn-add-content" onclick="addLesson(${topic.id}, 'pdf')">
                            <i class="fas fa-file-pdf text-danger"></i> PDF Document
                        </button>
                        <button type="button" class="btn-add-content" onclick="addLesson(${topic.id}, 'ppt')">
                            <i class="fas fa-file-powerpoint text-warning"></i> Presentation (PPT)
                        </button>
                        <button type="button" class="btn-add-content" onclick="addLesson(${topic.id}, 'attachment')">
                            <i class="fas fa-paperclip text-secondary"></i> Learning Material
                        </button>
                        <button type="button" class="btn-add-content" onclick="addLiveLesson(${topic.id})" style="background: rgba(229,62,62,0.1); color:#e53e3e; border-color:#e53e3e;">
                            <i class="fas fa-circle" style="font-size:0.6rem;"></i> Live Session
                        </button>
                    </div>
                    <div class="topic-content-list" data-content-list="${topic.id}">
                        <!-- Content items will be added here -->
                    </div>
                    <div class="topic-footer">
                        <button type="button" class="btn-ok" onclick="saveTopic(${topic.id})" style="background: #0f172a; color: #ffffff; border: 1px solid #0f172a; padding: 8px 18px; border-radius: 7px; font-weight: 600; font-size: 13px;">
                            <i class="fas fa-check me-1"></i> Done Editing Topic
                        </button>
                    </div>
                </div>
            </div>
        `;
        container.append(topicHtml);

        renderTopicContent(topic.id);
    });

    initialiseTopicSortable();
    if (typeof mzScheduleDraftSave === 'function') {
        mzScheduleDraftSave();
    }
}

function updateTopic(topicId, field, value) {
    const topic = topics.find(t => t.id === topicId);
    if (topic) {
        topic[field] = value;
    }
}

function deleteTopic(topicId) {
    const topic = topics.find(t => t.id === topicId);
    const label = topic && topic.title ? `"${topic.title}"` : 'this topic';
    if (!confirm(`Delete ${label} and all of its lessons?`)) {
        return;
    }
    topics = topics.filter(t => t.id !== topicId);
    renderTopics();
}

function copyTopic(topicId) {
    const topic = topics.find(t => t.id === topicId);
    if (topic) {
        const idMap = {
            lesson: {}
        };

        const cloneLessons = (collection) => {
            return (collection || []).map(item => {
                const newId = Math.floor(Date.now() * 1000 + Math.random() * 1000);
                idMap.lesson[item.id] = newId;
                return {
                    ...item,
                    id: newId,
                    type: 'lesson'
                };
            });
        };

        const newTopic = {
            id: Date.now(),
            title: `${topic.title} (Copy)`,
            description: topic.description || '',
            is_free: topic.is_free,
            price: topic.price,
            lessons: cloneLessons(topic.lessons),
            items: []
        };

        newTopic.items = (topic.items || []).map(ref => {
            const mappedId = idMap[ref.type] ? idMap[ref.type][ref.id] : null;
            if (!mappedId) {
                return null;
            }
            return {
                id: mappedId,
                type: ref.type
            };
        }).filter(Boolean);

        initialiseTopicItemsFromChildren(newTopic);
        topics.push(newTopic);
        renderTopics();
    }
}

function toggleTopic(topicId) {
    const body = $(`.topic-body[data-topic-body="${topicId}"]`);
    const btn = $(`.topic-action-btn[data-topic-toggle="${topicId}"]`);
    const willExpand = !body.is(':visible');
    body.slideToggle(200);
    if (btn.length) {
        btn.toggleClass('is-collapsed', !willExpand);
        btn.attr('title', willExpand ? 'Collapse topic' : 'Expand topic');
        btn.html(`<i class="fas fa-chevron-${willExpand ? 'up' : 'down'}"></i><span>${willExpand ? 'Collapse' : 'Expand'}</span>`);
    }
}

function addLesson(topicId, contentType = 'video') {
    const topic = topics.find(t => t.id === topicId);
    if (topic) {
        const lessonId = Date.now();
        const titles = {
            video: 'New Video Lecture',
            text: 'New Text / Article Lesson',
            pdf: 'New PDF Document',
            ppt: 'New Presentation (PPT)',
            attachment: 'New Learning Material / File'
        };
        topic.lessons.push({
            id: lessonId,
            title: titles[contentType] || 'New Lesson',
            type: 'lesson',
            lessonType: contentType,
            contentType: contentType,
            description: '',
            contentText: '',
            videoType: 'vault',
            videoUrl: '',
            videoFile: null,
            videoMediaAssetId: null,
            videoMediaAsset: null,
            videoUploadProgress: null,
            materialFile: null,
            attachmentName: '',
            attachmentPath: '',
            attachmentMediaAssetId: null,
            attachmentMediaAsset: null,
            materialUploadProgress: null,
            duration: '',
            isPreview: false,
            isFree: false,
            price: '',
            isLive: false,
        });
        topic.items.push({ id: lessonId, type: 'lesson' });
        renderTopicContent(topicId);
        setTimeout(() => toggleContentEdit(topicId, lessonId, 'lesson'), 100);
    }
}

function addLiveLesson(topicId) {
    const topic = topics.find(t => t.id === topicId);
    if (topic) {
        const lessonId = Date.now();
        topic.lessons.push({
            id: lessonId,
            title: 'New Live Interactive Session',
            type: 'lesson',
            lessonType: 'live',
            contentType: 'live',
            description: '',
            contentText: '',
            videoType: 'live',
            videoUrl: '',
            videoFile: null,
            materialFile: null,
            attachmentName: '',
            attachmentPath: '',
            duration: '',
            isPreview: false,
            isFree: false,
            price: '',
            isLive: true,
        });
        topic.items.push({ id: lessonId, type: 'lesson' });
        renderTopicContent(topicId);
        setTimeout(() => toggleContentEdit(topicId, lessonId, 'lesson'), 100);
    }
}


function renderTopicContent(topicId) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const container = $(`.topic-content-list[data-content-list="${topicId}"]`);
    container.empty();

    ensureTopicItems(topic);

    topic.items.forEach(itemReference => {
        const item = findTopicItemByReference(topic, itemReference);
        if (!item) {
            return;
        }

        const isExpanded = item.expanded || false;
        const cType = item.lessonType || item.contentType || (item.videoType === 'live' ? 'live' : (item.type === 'lesson' ? 'video' : item.type));

        let iconClass = 'fa-play-circle text-primary';
        let typeBadge = 'Video';
        if (cType === 'text') {
            iconClass = 'fa-file-alt text-info';
            typeBadge = 'Text / Notes';
        } else if (cType === 'pdf') {
            iconClass = 'fa-file-pdf text-danger';
            typeBadge = 'PDF Document';
        } else if (cType === 'ppt') {
            iconClass = 'fa-file-powerpoint text-warning';
            typeBadge = 'Presentation';
        } else if (cType === 'attachment') {
            iconClass = 'fa-paperclip text-secondary';
            typeBadge = 'Material';
        } else if (cType === 'live') {
            iconClass = 'fa-broadcast-tower text-danger';
            typeBadge = 'Live Session';
        }

        const isFree = item.isPreview === true || item.isPreview === 'true' || item.isPreview === 1 || item.isPreview === '1' || item.isFree === true || item.isFree === 'true' || item.isFree === 1 || item.isFree === '1';

        let optionsHtml = `
            <div class="content-item-options" style="display: ${isExpanded ? 'block' : 'none'}; padding: 15px; background: #ffffff; border-radius: 8px; margin-top: 10px; border-top: 1px solid #e2e8f0;">
                <div class="form-group mb-3">
                    <label style="font-weight: 600; font-size: 13px; color: #334155;">${typeBadge} Overview</label>
                    <textarea class="form-control" rows="2" placeholder="Brief summary or description..." onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'description', this.value)">${item.description || ''}</textarea>
                </div>
        `;

        if (cType === 'text') {
            optionsHtml += `
                <div class="form-group mb-3">
                    <label style="font-weight: 600; font-size: 13px; color: #334155;"><i class="fas fa-file-alt text-info me-1"></i> Text / Article Content (Full Lesson Notes)</label>
                    <textarea class="form-control" rows="8" placeholder="Type or paste lecture notes, concepts, code, or article content here..." onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'contentText', this.value)">${item.contentText || ''}</textarea>
                    <small class="text-muted">Scholars can read this content directly inside the Maarifazone learning viewer.</small>
                </div>
                <div class="form-group mb-3">
                    <label style="font-weight: 600; font-size: 13px; color: #334155;">Estimated Reading Time (minutes)</label>
                    <input type="number" class="form-control" placeholder="10" min="0" value="${item.duration || ''}" onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'duration', this.value)">
                </div>
            `;
        } else if (cType === 'pdf') {
            const hasFile = item.attachmentMediaAsset || item.materialFile || item.attachmentName || item.attachmentPath;
            const fileName = item.attachmentMediaAsset ? item.attachmentMediaAsset.original_filename : (item.materialFile ? item.materialFile.name : (item.attachmentName || (item.attachmentPath ? 'Existing PDF Document' : '')));
            const uploadPct = item.materialUploadProgress;
            optionsHtml += `
                <div class="form-group mb-3">
                    <label style="font-weight: 600; font-size: 13px; color: #334155;"><i class="fas fa-file-pdf text-danger me-1"></i> PDF Document File</label>
                    <div class="file-upload-area p-3 text-center" style="border: 2px dashed #cbd5e1; border-radius: 8px; background: #f8fafc; cursor: pointer;" onclick="document.getElementById('pdf-upload-${item.id}').click()">
                        <input type="file" id="pdf-upload-${item.id}" accept=".pdf,application/pdf" style="display: none;" onclick="event.stopPropagation()" onchange="handleLessonMaterial(${topicId}, ${item.id}, this.files, 'pdf')">
                        <i class="fas fa-file-pdf fa-2x text-danger mb-2"></i>
                        <p class="mb-1" style="font-size: 14px; font-weight: 600; color: #334155;">Click to upload PDF document</p>
                        <small class="text-muted">PDF files up to 200MB</small>
                        ${uploadPct !== null && uploadPct !== undefined ? `
                            <div class="mt-2 px-3">
                                <div class="progress" style="height: 8px;"><div class="progress-bar progress-bar-striped progress-bar-animated bg-danger" data-mat-progress-bar="${item.id}" style="width: ${uploadPct}%;"></div></div>
                                <small class="text-muted" data-mat-progress-label="${item.id}">Uploading ${uploadPct}%...</small>
                            </div>
                        ` : (hasFile ? `
                            <div class="mt-2 text-success fw-bold" style="font-size: 13px;">
                                <i class="fas fa-check-circle me-1"></i> ${fileName}
                                <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">${item.attachmentMediaAsset?.status_label || 'Ready'}</span>
                                <button type="button" class="btn btn-sm btn-link text-danger p-0 ms-2" onclick="event.stopPropagation(); removeLessonMaterial(${topicId}, ${item.id});"><i class="fas fa-times"></i> Remove</button>
                            </div>
                        ` : '')}
                    </div>
                </div>
                <div class="form-group mb-3">
                    <label style="font-weight: 600; font-size: 13px; color: #334155;">Estimated Reading Time (minutes)</label>
                    <input type="number" class="form-control" placeholder="15" min="0" value="${item.duration || ''}" onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'duration', this.value)">
                </div>
            `;
        } else if (cType === 'ppt') {
            const hasFile = item.attachmentMediaAsset || item.materialFile || item.attachmentName || item.attachmentPath;
            const fileName = item.attachmentMediaAsset ? item.attachmentMediaAsset.original_filename : (item.materialFile ? item.materialFile.name : (item.attachmentName || (item.attachmentPath ? 'Existing PPT Presentation' : '')));
            const uploadPct = item.materialUploadProgress;
            optionsHtml += `
                <div class="form-group mb-3">
                    <label style="font-weight: 600; font-size: 13px; color: #334155;"><i class="fas fa-file-powerpoint text-warning me-1"></i> Presentation Slide Deck (PPT/PPTX)</label>
                    <div class="file-upload-area p-3 text-center" style="border: 2px dashed #cbd5e1; border-radius: 8px; background: #f8fafc; cursor: pointer;" onclick="document.getElementById('ppt-upload-${item.id}').click()">
                        <input type="file" id="ppt-upload-${item.id}" accept=".ppt,.pptx,.odp,.pdf" style="display: none;" onclick="event.stopPropagation()" onchange="handleLessonMaterial(${topicId}, ${item.id}, this.files, 'ppt')">
                        <i class="fas fa-file-powerpoint fa-2x text-warning mb-2"></i>
                        <p class="mb-1" style="font-size: 14px; font-weight: 600; color: #334155;">Click to upload PowerPoint / Slide Deck</p>
                        <small class="text-muted">PPT, PPTX, ODP, PDF up to 200MB</small>
                        ${uploadPct !== null && uploadPct !== undefined ? `
                            <div class="mt-2 px-3">
                                <div class="progress" style="height: 8px;"><div class="progress-bar progress-bar-striped progress-bar-animated bg-warning" data-mat-progress-bar="${item.id}" style="width: ${uploadPct}%;"></div></div>
                                <small class="text-muted" data-mat-progress-label="${item.id}">Uploading ${uploadPct}%...</small>
                            </div>
                        ` : (hasFile ? `
                            <div class="mt-2 text-success fw-bold" style="font-size: 13px;">
                                <i class="fas fa-check-circle me-1"></i> ${fileName}
                                <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">${item.attachmentMediaAsset?.status_label || 'Ready'}</span>
                                <button type="button" class="btn btn-sm btn-link text-danger p-0 ms-2" onclick="event.stopPropagation(); removeLessonMaterial(${topicId}, ${item.id});"><i class="fas fa-times"></i> Remove</button>
                            </div>
                        ` : '')}
                    </div>
                </div>
                <div class="form-group mb-3">
                    <label style="font-weight: 600; font-size: 13px; color: #334155;">Duration / Review Time (minutes)</label>
                    <input type="number" class="form-control" placeholder="20" min="0" value="${item.duration || ''}" onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'duration', this.value)">
                </div>
            `;
        } else if (cType === 'attachment') {
            const hasFile = item.attachmentMediaAsset || item.materialFile || item.attachmentName || item.attachmentPath;
            const fileName = item.attachmentMediaAsset ? item.attachmentMediaAsset.original_filename : (item.materialFile ? item.materialFile.name : (item.attachmentName || (item.attachmentPath ? 'Existing Learning Material' : '')));
            const uploadPct = item.materialUploadProgress;
            optionsHtml += `
                <div class="form-group mb-3">
                    <label style="font-weight: 600; font-size: 13px; color: #334155;"><i class="fas fa-paperclip text-secondary me-1"></i> Learning Material / Resource File</label>
                    <div class="file-upload-area p-3 text-center" style="border: 2px dashed #cbd5e1; border-radius: 8px; background: #f8fafc; cursor: pointer;" onclick="document.getElementById('mat-upload-${item.id}').click()">
                        <input type="file" id="mat-upload-${item.id}" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.csv,.zip,.txt,.md,.epub,.mp3,.wav" style="display: none;" onclick="event.stopPropagation()" onchange="handleLessonMaterial(${topicId}, ${item.id}, this.files, 'attachment')">
                        <i class="fas fa-cloud-upload-alt fa-2x text-primary mb-2"></i>
                        <p class="mb-1" style="font-size: 14px; font-weight: 600; color: #334155;">Click to upload document, spreadsheet, audio, or ZIP archive</p>
                        <small class="text-muted">PDF, DOC, DOCX, PPT, XLS, CSV, ZIP, MP3 up to 200MB</small>
                        ${uploadPct !== null && uploadPct !== undefined ? `
                            <div class="mt-2 px-3">
                                <div class="progress" style="height: 8px;"><div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" data-mat-progress-bar="${item.id}" style="width: ${uploadPct}%;"></div></div>
                                <small class="text-muted" data-mat-progress-label="${item.id}">Uploading ${uploadPct}%...</small>
                            </div>
                        ` : (hasFile ? `
                            <div class="mt-2 text-success fw-bold" style="font-size: 13px;">
                                <i class="fas fa-check-circle me-1"></i> ${fileName}
                                <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">${item.attachmentMediaAsset?.status_label || 'Ready'}</span>
                                <button type="button" class="btn btn-sm btn-link text-danger p-0 ms-2" onclick="event.stopPropagation(); removeLessonMaterial(${topicId}, ${item.id});"><i class="fas fa-times"></i> Remove</button>
                            </div>
                        ` : '')}
                    </div>
                </div>
            `;
        } else if (cType === 'live') {
            optionsHtml += `
                <div style="padding:14px 16px;background:rgba(229,62,62,0.06);border:1px dashed #e53e3e;border-radius:8px; margin-bottom: 15px;">
                    <p style="margin:0;color:#e53e3e;font-size:13px;font-weight:700;"><i class="fas fa-broadcast-tower me-2"></i> Live Interactive Session</p>
                    <p style="margin:4px 0 0;color:#555;font-size:12px;">This is a scheduled live interactive class. Scholars will receive joining links and live broadcast in their portal.</p>
                </div>
                <div class="form-group mb-3">
                    <label style="font-weight: 600; font-size: 13px; color: #334155;">Session Duration (minutes)</label>
                    <input type="number" class="form-control" placeholder="60" min="0" value="${item.duration || ''}" onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'duration', this.value)">
                </div>
            `;
        } else {
            // Default: Native Self-Hosted Video Lecture (Zero YouTube/external links)
            const vAsset = item.videoMediaAsset;
            const vPct = item.videoUploadProgress;
            const hasVideo = Boolean(vAsset || item.videoFile || item.videoPath);
            const vName = vAsset ? vAsset.original_filename : (item.videoFile ? item.videoFile.name : (item.videoPath ? 'Uploaded Video Lecture' : ''));
            const vStatusLabel = vAsset ? (vAsset.status_label || 'Ready to Stream') : 'Ready to Stream';
            const isOptimizing = vAsset && (vAsset.status === 'transcoding' || vAsset.status === 'uploaded');
            optionsHtml += `
                <div class="form-group mb-3">
                    <label style="font-weight: 600; font-size: 13px; color: #334155;"><i class="fas fa-film text-primary me-1"></i> Video Lecture Upload</label>
                    <div class="file-upload-area p-3 text-center" style="border: 2px dashed #cbd5e1; border-radius: 8px; background: #f8fafc; cursor: pointer;" onclick="document.getElementById('lesson-video-${item.id}').click()">
                        <input type="file" class="file-upload-input" id="lesson-video-${item.id}" accept="video/mp4,video/webm,video/quicktime,.mp4,.mov,.webm,.m4v,.mkv" style="display: none;" onclick="event.stopPropagation()" onchange="handleVideoUpload(${topicId}, ${item.id}, this.files)">
                        <i class="fas fa-cloud-upload-alt fa-2x text-primary mb-2"></i>
                        <p class="mb-1" style="font-size: 14px; font-weight: 600; color: #334155;">Click to upload video lecture</p>
                        <small class="text-muted">MP4, MOV, WEBM, MKV up to 2GB</small>
                        ${vPct !== null && vPct !== undefined ? `
                            <div class="mt-3 px-3">
                                <div class="progress" style="height: 10px;">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" data-video-progress-bar="${item.id}" style="width: ${vPct}%;"></div>
                                </div>
                                <small class="text-primary fw-semibold d-block mt-1" data-video-progress-label="${item.id}">Uploading video (${vPct}%)...</small>
                            </div>
                        ` : (hasVideo ? `
                            <div class="mt-2 fw-bold d-flex align-items-center justify-content-center flex-wrap gap-2" style="font-size: 13px;">
                                <span class="text-success"><i class="fas fa-check-circle me-1"></i> ${vName}</span>
                                <span class="badge ${isOptimizing ? 'bg-warning text-dark' : 'bg-success'}">
                                    ${isOptimizing ? '<i class="fas fa-spinner fa-spin me-1"></i>' : '<i class="fas fa-shield-alt me-1"></i>'}
                                    ${vStatusLabel}
                                </span>
                                <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="event.stopPropagation(); removeLessonVideo(${topicId}, ${item.id});"><i class="fas fa-times"></i> Remove</button>
                            </div>
                        ` : '')}
                    </div>
                </div>
                <div class="form-group mb-3">
                    <label style="font-weight: 600; font-size: 13px; color: #334155;">Duration (minutes) <small class="text-muted fw-normal">(auto-detected once uploaded)</small></label>
                    <input type="number" class="form-control" placeholder="15" min="0" value="${item.duration || ''}" onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'duration', this.value)">
                </div>
            `;
        }

        // Modular Lesson Pricing & Free Preview Row (Applies to all lesson content formats)
        optionsHtml += `
                <div class="lesson-pricing-box" style="margin-top: 15px; padding: 12px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                    <div style="display: flex; flex-wrap: wrap; gap: 15px; align-items: center;">
                        <label style="display: inline-flex; align-items: center; gap: 8px; margin: 0; font-weight: 600; font-size: 13px; color: #0f172a; cursor: pointer;">
                            <input type="checkbox" ${isFree ? 'checked' : ''} onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'isPreview', this.checked); updateContentItem(${topicId}, ${item.id}, 'lesson', 'isFree', this.checked); renderTopicContent(${topicId});" style="width: 17px; height: 17px; accent-color: #10b981; cursor: pointer;">
                            <span><i class="fas fa-gift text-success me-1"></i> Free Preview (Scholars can access free)</span>
                        </label>
                        <div style="display: inline-flex; align-items: center; gap: 8px;">
                            <span style="font-size: 13px; font-weight: 600; color: #475569;">Lesson Standalone Price (TZS):</span>
                            <input type="number" min="0" step="500" class="form-control form-control-sm" style="width: 150px; font-weight: 600;" placeholder="Optional" value="${item.price || ''}" ${isFree ? 'disabled' : ''} onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'price', this.value)">
                        </div>
                        <small style="color: #64748b; font-size: 11px; flex: 1 1 200px;">
                            ${isFree ? '<span class="text-success fw-bold"><i class="fas fa-check-circle"></i> Free lesson</span>' : (item.price && item.price > 0 ? `<span class="text-primary fw-bold">TZS ${Number(item.price).toLocaleString()}</span> (scholars can purchase this lesson individually)` : 'Included in topic or full course enrollment')}
                        </small>
                    </div>
                </div>
            </div>
        `;

        const itemHtml = `
            <div class="content-item" data-item-id="${item.id}" data-item-type="lesson" style="margin-bottom: 10px; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff;">
                <div class="content-item-header" style="display: flex; flex-wrap: wrap; align-items: center; padding: 10px 14px; gap: 10px;">
                    <i class="fas fa-grip-vertical text-muted" style="cursor: move; font-size: 13px;" title="Drag to reorder lesson"></i>
                    <i class="fas ${iconClass}" style="font-size: 16px;"></i>
                    <span class="badge bg-light text-dark border" style="font-size: 11px; font-weight: 600;">${typeBadge}</span>
                    <input type="text" class="content-item-title form-control form-control-sm" style="font-weight: 600; flex: 1 1 200px; color: #0f172a;" value="${item.title || ''}" placeholder="Lesson Title" onchange="updateContentItem(${topicId}, ${item.id}, 'lesson', 'title', this.value)">
                    ${isFree ? '<span class="badge bg-success" style="font-size: 10px;">FREE</span>' : (item.price && item.price > 0 ? `<span class="badge bg-primary" style="font-size: 10px;">TZS ${Number(item.price).toLocaleString()}</span>` : '')}
                    <div class="content-item-actions" style="display: flex; align-items: center; gap: 6px;">
                        <button type="button" class="lesson-cud-btn btn-edit ${isExpanded ? 'is-expanded' : ''}" onclick="toggleContentEdit(${topicId}, ${item.id}, 'lesson')" title="${isExpanded ? 'Collapse lesson details' : 'Edit lesson details'}">
                            <i class="fas fa-${isExpanded ? 'chevron-up' : 'pen-to-square'}"></i>
                            <span>${isExpanded ? 'Collapse' : 'Edit'}</span>
                        </button>
                        <button type="button" class="lesson-cud-btn btn-delete" onclick="deleteContentItem(${topicId}, ${item.id}, 'lesson')" title="Delete this lesson">
                            <i class="fas fa-trash-alt"></i>
                            <span>Delete</span>
                        </button>
                    </div>
                </div>
                ${optionsHtml}
            </div>
        `;
        container.append(itemHtml);
    });

    initialiseContentSortable(topicId);
    if (typeof mzScheduleDraftSave === 'function') {
        mzScheduleDraftSave();
    }
}

function updateContentItem(topicId, itemId, type, field, value) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const item = (topic.lessons || []).find(l => l.id === itemId);
    if (item) {
        item[field] = value;
    }
}

function toggleContentEdit(topicId, itemId, type) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const item = (topic.lessons || []).find(l => l.id === itemId);
    if (item) {
        item.expanded = !item.expanded;
        renderTopicContent(topicId);
    }
}

function deleteContentItem(topicId, itemId, type) {
    const topic = topics.find(t => t.id === topicId);
    if (topic) {
        const target = (topic.lessons || []).find(l => l.id === itemId);
        const label = target && target.title ? `"${target.title}"` : 'this lesson';
        if (!confirm(`Delete ${label}?`)) {
            return;
        }
        topic.lessons = (topic.lessons || []).filter(l => l.id !== itemId);
        topic.items = (topic.items || []).filter(ref => ref.id !== itemId);
        renderTopicContent(topicId);
    }
}

function saveTopic(topicId) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const topicCard = $(`.topic-card[data-topic-id="${topicId}"]`);
    const topicTitleInput = topicCard.find('.topic-title-input');
    const topicTitle = topicTitleInput.val() || topic.title;

    if (!topicTitle || topicTitle.trim() === '') {
        alert('Please enter a topic title');
        topicTitleInput.focus();
        return;
    }

    topic.title = topicTitle.trim();

    topicCard.find(`.topic-body[data-topic-body="${topicId}"]`).slideUp(250);
    const toggleBtn = topicCard.find(`.topic-action-btn[data-topic-toggle="${topicId}"]`);
    if (toggleBtn.length) {
        toggleBtn.addClass('is-collapsed').attr('title', 'Expand topic')
            .html('<i class="fas fa-chevron-down"></i><span>Expand</span>');
    }

    topicCard.css('border', '2px solid var(--theme)');
    setTimeout(() => {
        topicCard.css('border', '1px solid rgba(108, 112, 111, 0.1)');
    }, 2000);
}

// Chunked Media Uploader (Same-Origin Safe + Resilient JSON Parsing)
window.activeMediaUploads = window.activeMediaUploads || 0;

function mzSameOriginUrl(rawUrl) {
    if (!rawUrl) return rawUrl;
    try {
        const parsed = new URL(rawUrl, window.location.origin);
        return parsed.pathname + parsed.search + parsed.hash;
    } catch (e) {
        return rawUrl;
    }
}

async function mzParseJsonResponse(res, fallbackMessage) {
    const rawText = await res.text();
    let data = null;

    if (rawText) {
        try {
            data = JSON.parse(rawText);
        } catch (parseErr) {
            data = null;
        }
    }

    if (res.status === 401 || res.status === 419) {
        mzSaveBuilderDraftNow();
        const reloginUrl = (data && data.login_url) || mzBuildResumeLoginUrl();
        mzShowSessionExpiredBanner(reloginUrl);
        throw new Error('Your session expired. Your progress has been saved — sign in to continue where you left off.');
    }

    if (res.status === 413) {
        throw new Error('An upload chunk exceeded the server size limit. Please refresh and try again.');
    }

    if (res.status === 404) {
        console.error('Upload endpoint returned 404:', res.url);
        throw new Error((data && data.message) || 'Upload session or endpoint was not found (404). Please refresh the page and try again.');
    }

    if (!data) {
        if (res.redirected && res.url && res.url.includes('/login')) {
            throw new Error('Your session expired. Please refresh the page and sign in again.');
        }
        if (res.status >= 500) {
            throw new Error('The server encountered a temporary error while processing your upload. Please try again.');
        }
        throw new Error(fallbackMessage || 'Unexpected server response during upload. Please refresh and try again.');
    }

    if (!res.ok) {
        let msg = data.message || fallbackMessage || 'Upload request failed.';
        if (data.errors && typeof data.errors === 'object') {
            const firstKey = Object.keys(data.errors)[0];
            if (firstKey && Array.isArray(data.errors[firstKey]) && data.errors[firstKey][0]) {
                msg = data.errors[firstKey][0];
            }
        }
        throw new Error(msg);
    }

    return data;
}

async function uploadMediaAssetChunked(file, kind, options = {}) {
    const routes = window.courseBuilderRoutes && window.courseBuilderRoutes.media;
    const csrf = (window.courseBuilderRoutes && window.courseBuilderRoutes.csrf) || $('meta[name="csrf-token"]').attr('content') || '';
    if (!routes || !routes.init) {
        throw new Error('Media upload endpoint is unavailable.');
    }

    const initUrl = mzSameOriginUrl(routes.init);
    const chunkUrl = mzSameOriginUrl(routes.chunk);
    const completeUrl = mzSameOriginUrl(routes.complete);

    const chunkSize = Number(routes.chunkSize || (1536 * 1024));
    const totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));

    window.activeMediaUploads++;
    try {
        const initRes = await fetch(initUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                kind: kind,
                filename: file.name,
                mime_type: file.type || 'application/octet-stream',
                size_bytes: file.size,
                total_chunks: totalChunks,
                course_id: routes.courseId || null,
            }),
        });
        const initData = await mzParseJsonResponse(initRes, 'Could not start upload.');
        if (!initData.success || !initData.asset) {
            throw new Error(initData.message || 'Could not start upload.');
        }

        const uuid = initData.asset.uuid;
        for (let idx = 0; idx < totalChunks; idx++) {
            const start = idx * chunkSize;
            const end = Math.min(file.size, start + chunkSize);
            const blob = file.slice(start, end);

            let chunkUploaded = false;
            let lastChunkErr = null;
            for (let attempt = 0; attempt < 2 && !chunkUploaded; attempt++) {
                try {
                    const fd = new FormData();
                    fd.append('uuid', uuid);
                    fd.append('chunk_index', String(idx));
                    fd.append('chunk', blob, `chunk_${idx}.bin`);

                    const chunkRes = await fetch(chunkUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: fd,
                    });
                    const chunkData = await mzParseJsonResponse(chunkRes, `Failed to upload part ${idx + 1} of ${totalChunks}.`);
                    if (!chunkData.success) {
                        throw new Error(chunkData.message || `Failed to upload part ${idx + 1} of ${totalChunks}.`);
                    }
                    chunkUploaded = true;
                } catch (err) {
                    lastChunkErr = err;
                    if (attempt === 0 && !/session expired|size limit/i.test(String(err.message || ''))) {
                        await new Promise((resolve) => setTimeout(resolve, 600));
                    } else {
                        throw err;
                    }
                }
            }

            if (!chunkUploaded && lastChunkErr) {
                throw lastChunkErr;
            }

            if (typeof options.onProgress === 'function') {
                const pct = Math.min(98, Math.round(((idx + 1) / totalChunks) * 98));
                options.onProgress(pct);
            }
        }

        const completeRes = await fetch(completeUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                uuid: uuid,
                total_chunks: totalChunks,
            }),
        });
        const completeData = await mzParseJsonResponse(completeRes, 'Could not finalize upload.');
        if (!completeData.success || !completeData.asset) {
            throw new Error(completeData.message || 'Could not finalize upload.');
        }

        if (typeof options.onProgress === 'function') {
            options.onProgress(100);
        }

        const asset = completeData.asset;
        if ((asset.status === 'transcoding' || asset.status === 'uploaded') && typeof options.onStatusUpdate === 'function') {
            pollMediaAssetStatus(asset.uuid, options.onStatusUpdate);
        }

        return asset;
    } finally {
        window.activeMediaUploads = Math.max(0, window.activeMediaUploads - 1);
    }
}

function pollMediaAssetStatus(uuid, onUpdate, attempt = 0) {
    const routes = window.courseBuilderRoutes && window.courseBuilderRoutes.media;
    if (!uuid || !routes || !routes.statusBase || attempt > 60) return;

    const statusBase = mzSameOriginUrl(routes.statusBase).replace(/\/+$/, '');

    setTimeout(async () => {
        try {
            const res = await fetch(`${statusBase}/${encodeURIComponent(uuid)}/status`, {
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });
            if (!res.ok) return;
            const rawText = await res.text();
            const data = rawText ? JSON.parse(rawText) : null;
            if (data && data.success && data.asset) {
                onUpdate(data.asset);
                if (data.asset.status === 'transcoding' || data.asset.status === 'uploaded') {
                    pollMediaAssetStatus(uuid, onUpdate, attempt + 1);
                }
            }
        } catch (e) {
            // Silently ignore transient polling hiccups
        }
    }, 5000);
}

// Video Upload Function (Chunked Sovereign Upload)
async function handleVideoUpload(topicId, itemId, files) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const lesson = topic.lessons.find(l => l.id === itemId);
    if (!lesson || !files || files.length === 0) return;

    const videoFile = files[0];
    if (!videoFile.name.match(/\.(mp4|mov|webm|m4v|mkv)$/i)) {
        alert('Please upload a supported video file (MP4, MOV, WEBM, M4V, MKV).');
        return;
    }

    const maxSize = 2 * 1024 * 1024 * 1024;
    if (videoFile.size > maxSize) {
        alert('Video file size must be less than 2GB.');
        return;
    }

    lesson.videoType = 'vault';
    lesson.videoUploadProgress = 2;
    lesson.expanded = true;
    renderTopicContent(topicId);

    try {
        const asset = await uploadMediaAssetChunked(videoFile, 'video', {
            onProgress: (pct) => {
                lesson.videoUploadProgress = pct;
                const barEl = document.querySelector(`[data-video-progress-bar="${itemId}"]`);
                const labelEl = document.querySelector(`[data-video-progress-label="${itemId}"]`);
                if (barEl && labelEl) {
                    barEl.style.width = `${pct}%`;
                    labelEl.textContent = `Uploading video (${pct}%)...`;
                } else {
                    renderTopicContent(topicId);
                }
            },
            onStatusUpdate: (updated) => {
                lesson.videoMediaAsset = updated;
                if ((!lesson.duration || Number(lesson.duration) === 0) && updated.duration_minutes > 0) {
                    lesson.duration = updated.duration_minutes;
                }
                renderTopicContent(topicId);
            }
        });
        lesson.videoMediaAssetId = asset.id;
        lesson.videoMediaAsset = asset;
        lesson.videoUploadProgress = null;
        lesson.videoFile = null;
        lesson.videoPath = null;
        if ((!lesson.duration || Number(lesson.duration) === 0) && asset.duration_minutes > 0) {
            lesson.duration = asset.duration_minutes;
        }
        mzSaveBuilderDraftNow();
    } catch (err) {
        lesson.videoUploadProgress = null;
        alert(err.message || 'Video upload failed. Please try again.');
    }

    lesson.expanded = true;
    renderTopicContent(topicId);
}

function removeLessonVideo(topicId, itemId) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;
    const lesson = topic.lessons.find(l => l.id === itemId);
    if (!lesson) return;
    lesson.videoMediaAssetId = null;
    lesson.videoMediaAsset = null;
    lesson.videoFile = null;
    lesson.videoPath = null;
    lesson.videoUploadProgress = null;
    renderTopicContent(topicId);
}

// Learning Material & Document Upload Function (Chunked Sovereign Upload)
async function handleLessonMaterial(topicId, itemId, files, type) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;

    const lesson = topic.lessons.find(l => l.id === itemId);
    if (!lesson || !files || files.length === 0) return;

    const file = files[0];
    const maxSize = 200 * 1024 * 1024;
    if (file.size > maxSize) {
        alert('File size must be less than 200MB.');
        return;
    }

    const uploadKind = type === 'pdf' ? 'pdf' : (type === 'ppt' ? 'ppt' : 'material');
    lesson.materialUploadProgress = 2;
    lesson.expanded = true;
    if (type) {
        lesson.lessonType = type;
        lesson.contentType = type;
    }
    renderTopicContent(topicId);

    try {
        const asset = await uploadMediaAssetChunked(file, uploadKind, {
            onProgress: (pct) => {
                lesson.materialUploadProgress = pct;
                const barEl = document.querySelector(`[data-mat-progress-bar="${itemId}"]`);
                const labelEl = document.querySelector(`[data-mat-progress-label="${itemId}"]`);
                if (barEl && labelEl) {
                    barEl.style.width = `${pct}%`;
                    labelEl.textContent = `Uploading ${pct}%...`;
                } else {
                    renderTopicContent(topicId);
                }
            }
        });
        lesson.attachmentMediaAssetId = asset.id;
        lesson.attachmentMediaAsset = asset;
        lesson.attachmentName = asset.original_filename || file.name;
        lesson.attachmentPath = null;
        lesson.materialFile = null;
        lesson.materialUploadProgress = null;
        mzSaveBuilderDraftNow();
    } catch (err) {
        lesson.materialUploadProgress = null;
        alert(err.message || 'Material upload failed. Please try again.');
    }

    lesson.expanded = true;
    renderTopicContent(topicId);
}

function removeLessonMaterial(topicId, itemId) {
    const topic = topics.find(t => t.id === topicId);
    if (!topic) return;
    const lesson = topic.lessons.find(l => l.id === itemId);
    if (!lesson) return;
    lesson.materialFile = null;
    lesson.attachmentName = '';
    lesson.attachmentPath = null;
    lesson.attachmentMediaAssetId = null;
    lesson.attachmentMediaAsset = null;
    lesson.materialUploadProgress = null;
    lesson.expanded = true;
    renderTopicContent(topicId);
}

function initialiseTopicItemsFromChildren(topic) {
    if (!topic) {
        return;
    }

    if (!Array.isArray(topic.items) || topic.items.length === 0) {
        topic.items = [];

        const lessonList = (topic.lessons || []).slice().sort(sortByOrderOrIndex);

        lessonList.forEach((lesson) => {
            topic.items.push({ id: lesson.id, type: 'lesson' });
        });
    }

    syncTopicCollections(topic);
}

function ensureTopicItems(topic) {
    if (!topic) return;

    if (!Array.isArray(topic.items)) {
        topic.items = [];
    }

    const appendIfMissing = (id, type) => {
        if (!topic.items.find(ref => ref.id === id && ref.type === type)) {
            topic.items.push({ id, type });
        }
    };

    (topic.lessons || []).forEach(lesson => appendIfMissing(lesson.id, 'lesson'));

    topic.items = topic.items.filter(ref => {
        return Boolean(findTopicItemByReference(topic, ref));
    });

    syncTopicCollections(topic);
}

function findTopicItemByReference(topic, reference) {
    if (!reference || !topic) return null;

    if (reference.type === 'lesson') {
        const found = (topic.lessons || []).find(item => item.id === reference.id);
        if (found) {
            found.type = 'lesson';
        }
        return found || null;
    }

    return null;
}

function sortByOrderOrIndex(a, b) {
    const orderA = typeof a.order !== 'undefined' ? a.order : 0;
    const orderB = typeof b.order !== 'undefined' ? b.order : 0;
    if (orderA === orderB) {
        return 0;
    }
    return orderA < orderB ? -1 : 1;
}

function initialiseTopicSortable() {
    const container = document.getElementById('curriculumContainer');
    if (!container || typeof Sortable === 'undefined') {
        return;
    }

    if (topicSortableInstance) {
        topicSortableInstance.destroy();
    }

    topicSortableInstance = Sortable.create(container, {
        handle: '.topic-drag-handle',
        animation: 200,
        onEnd: function (evt) {
            if (evt.oldIndex === evt.newIndex) {
                return;
            }
            const movedTopic = topics.splice(evt.oldIndex, 1)[0];
            topics.splice(evt.newIndex, 0, movedTopic);
            renderTopics();
        }
    });
}

function initialiseContentSortable(topicId) {
    if (typeof Sortable === 'undefined') {
        return;
    }

    const container = document.querySelector(`.topic-content-list[data-content-list="${topicId}"]`);
    if (!container) {
        return;
    }

    if (contentSortableInstances[topicId]) {
        const existing = contentSortableInstances[topicId];
        if (existing && typeof existing.destroy === 'function') {
            existing.destroy();
        }
    }

    contentSortableInstances[topicId] = Sortable.create(container, {
        handle: '.content-item-header .fa-grip-vertical',
        animation: 200,
        onEnd: function (evt) {
            if (evt.oldIndex === evt.newIndex) {
                return;
            }

            const topic = topics.find(t => t.id === topicId);
            if (!topic || !Array.isArray(topic.items)) {
                return;
            }

            const movedItem = topic.items.splice(evt.oldIndex, 1)[0];
            topic.items.splice(evt.newIndex, 0, movedItem);
            syncTopicCollections(topic);
        }
    });
}

function syncTopicCollections(topic) {
    if (!topic) return;

    const lessonMap = new Map((topic.lessons || []).map(item => [item.id, item]));
    const newLessons = [];

    (topic.items || []).forEach(ref => {
        if (ref.type === 'lesson' && lessonMap.has(ref.id)) {
            const lesson = lessonMap.get(ref.id);
            lesson.order = newLessons.length;
            newLessons.push(lesson);
            lessonMap.delete(ref.id);
        }
    });

    lessonMap.forEach(value => {
        value.order = newLessons.length;
        newLessons.push(value);
    });

    topic.lessons = newLessons;
}

// ============================================================================
// Course Builder Session Keepalive & Full Draft Auto-Save / Resume Engine
// ============================================================================
const MZ_BUILDER_DRAFT_TTL_MS = 24 * 60 * 60 * 1000; // 24 hours
let mzDraftSaveTimer = null;
let mzRestoringBuilderDraft = false;
let mzBuilderDirty = false;
let mzLastUserActivityTs = Date.now();

function mzGetBuilderDraftKey() {
    return 'mz_cb_draft::' + window.location.pathname;
}

function mzBuildResumeLoginUrl() {
    const baseLogin = (window.courseBuilderRoutes && window.courseBuilderRoutes.loginUrl) || '/login';
    const currentTarget = window.location.pathname + window.location.search;
    return `${mzSameOriginUrl(baseLogin)}?redirect=${encodeURIComponent(currentTarget)}`;
}

function mzSerializeTopicsForDraft() {
    return (topics || []).map((topic) => ({
        id: topic.id,
        title: topic.title || '',
        description: topic.description || '',
        is_free: Boolean(topic.is_free),
        price: topic.price ?? '',
        items: Array.isArray(topic.items) ? topic.items.map((ref) => ({ id: ref.id, type: ref.type })) : [],
        lessons: (topic.lessons || []).map((lesson) => ({
            id: lesson.id,
            title: lesson.title || '',
            type: 'lesson',
            lessonType: lesson.lessonType || lesson.contentType || 'video',
            contentType: lesson.contentType || lesson.lessonType || 'video',
            description: lesson.description || '',
            contentText: lesson.contentText || '',
            videoType: lesson.videoMediaAssetId ? 'vault' : (lesson.videoType || 'vault'),
            videoUrl: lesson.videoUrl || '',
            videoPath: lesson.videoPath || null,
            videoMediaAssetId: lesson.videoMediaAssetId || null,
            videoMediaAsset: lesson.videoMediaAsset || null,
            attachmentPath: lesson.attachmentPath || null,
            attachmentName: lesson.attachmentName || '',
            attachmentType: lesson.attachmentType || '',
            attachmentMediaAssetId: lesson.attachmentMediaAssetId || null,
            attachmentMediaAsset: lesson.attachmentMediaAsset || null,
            duration: lesson.duration ?? '',
            isPreview: Boolean(lesson.isPreview),
            isFree: Boolean(lesson.isFree),
            price: lesson.price ?? '',
            isLive: Boolean(lesson.isLive),
            expanded: Boolean(lesson.expanded),
        })),
    }));
}

function mzSaveBuilderDraftNow(force = false) {
    if (mzRestoringBuilderDraft) return;
    if (!force && !mzBuilderDirty) return;

    const form = document.getElementById('courseBuilderForm');
    if (!form) return;

    const fields = {};
    const checkboxes = {};
    const radios = {};

    Array.from(form.elements).forEach((el) => {
        if (!el.name || el.name === '_token' || el.name === '_method' || el.type === 'file' || el.type === 'password') {
            return;
        }
        if (el.name.startsWith('topics[')) {
            return;
        }
        if (el.type === 'checkbox') {
            checkboxes[el.name] = Boolean(el.checked);
        } else if (el.type === 'radio') {
            if (el.checked) {
                radios[el.name] = el.value;
            }
        } else {
            fields[el.name] = el.value;
        }
    });

    const payload = {
        version: 1,
        savedAt: Date.now(),
        expiresAt: Date.now() + MZ_BUILDER_DRAFT_TTL_MS,
        currentStep: Number(currentStep || 1),
        fields,
        checkboxes,
        radios,
        descriptionHtml: window.quillEditor ? window.quillEditor.root.innerHTML : (fields.description || ''),
        introMediaAssetId: $('#introMediaAssetId').val() || '',
        introMediaAsset: window.mzIntroMediaAsset || null,
        topics: mzSerializeTopicsForDraft(),
    };

    try {
        localStorage.setItem(mzGetBuilderDraftKey(), JSON.stringify(payload));
    } catch (e) {
        // Ignore storage quota errors
    }
}

function mzScheduleDraftSave() {
    if (mzRestoringBuilderDraft) return;
    mzBuilderDirty = true;
    mzLastUserActivityTs = Date.now();
    clearTimeout(mzDraftSaveTimer);
    mzDraftSaveTimer = setTimeout(() => mzSaveBuilderDraftNow(false), 500);
}

function mzClearBuilderDraft() {
    mzBuilderDirty = false;
    clearTimeout(mzDraftSaveTimer);
    try {
        localStorage.removeItem(mzGetBuilderDraftKey());
    } catch (e) {}
}

function mzShowSessionExpiredBanner(loginUrl) {
    const safeUrl = loginUrl || mzBuildResumeLoginUrl();
    $('.course-builder-form .mz-session-expired-banner').remove();
    const html = `
        <div class="alert alert-warning mz-session-expired-banner d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: #fffbeb; color: #92400e; border: 1px solid #f59e0b; border-radius: 10px; padding: 14px 18px; margin-bottom: 18px;">
            <div>
                <i class="fas fa-history me-2"></i>
                <strong>Your session ended.</strong> All your course details, curriculum, and uploaded media are saved — sign in to continue right where you left off.
            </div>
            <a href="${safeUrl}" class="btn btn-sm btn-warning fw-bold text-dark">
                <i class="fas fa-sign-in-alt me-1"></i> Sign in &amp; Resume
            </a>
        </div>
    `;
    $('.course-builder-form').prepend(html);
    $('html, body').animate({ scrollTop: 0 }, 400);
}

function mzRestoreBuilderDraftIfPresent() {
    const form = document.getElementById('courseBuilderForm');
    if (!form) return;

    let draft = null;
    try {
        const raw = localStorage.getItem(mzGetBuilderDraftKey());
        if (!raw) return;
        draft = JSON.parse(raw);
    } catch (e) {
        return;
    }

    if (!draft || !draft.expiresAt || draft.expiresAt < Date.now()) {
        mzClearBuilderDraft();
        return;
    }

    mzRestoringBuilderDraft = true;
    try {
        if (draft.fields && typeof draft.fields === 'object') {
            Object.keys(draft.fields).forEach((name) => {
                const el = form.querySelector(`[name="${CSS.escape(name)}"]`);
                if (el && el.type !== 'file' && el.type !== 'checkbox' && el.type !== 'radio') {
                    el.value = draft.fields[name] ?? '';
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        }

        if (draft.checkboxes && typeof draft.checkboxes === 'object') {
            Object.keys(draft.checkboxes).forEach((name) => {
                const el = form.querySelector(`input[type="checkbox"][name="${CSS.escape(name)}"]`);
                if (el) {
                    el.checked = Boolean(draft.checkboxes[name]);
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        }

        if (draft.radios && typeof draft.radios === 'object') {
            Object.keys(draft.radios).forEach((name) => {
                const val = String(draft.radios[name] ?? '');
                const el = form.querySelector(`input[type="radio"][name="${CSS.escape(name)}"][value="${CSS.escape(val)}"]`);
                if (el) {
                    el.checked = true;
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        }

        if (draft.descriptionHtml && window.quillEditor) {
            window.quillEditor.root.innerHTML = draft.descriptionHtml;
            $('.rich-editor-textarea').val(draft.descriptionHtml);
        }

        if (draft.introMediaAssetId) {
            $('#introMediaAssetId').val(draft.introMediaAssetId);
            if (draft.introMediaAsset) {
                window.mzIntroMediaAsset = draft.introMediaAsset;
                $('#introVideoPreview').html(`
                    <i class="fas fa-check-circle text-success"></i>
                    <span>${draft.introMediaAsset.original_filename || 'Intro Video'}</span>
                    <small class="text-success fw-semibold">${draft.introMediaAsset.status_label || 'Ready to Stream'} &bull; Click to replace</small>
                `);
            }
        }

        if (Array.isArray(draft.topics) && draft.topics.length > 0) {
            topics = draft.topics.map((topic) => ({
                ...topic,
                lessons: (topic.lessons || []).map((lesson) => ({
                    ...lesson,
                    videoFile: null,
                    materialFile: null,
                    videoUploadProgress: null,
                    materialUploadProgress: null,
                })),
            }));
            topics.forEach(initialiseTopicItemsFromChildren);
            renderTopics();
        }

        if (draft.currentStep && [1, 2, 3].includes(Number(draft.currentStep))) {
            changeStep(Number(draft.currentStep));
        }

        const savedLabel = draft.savedAt ? new Date(draft.savedAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : 'earlier';
        $('.course-builder-form .mz-draft-restored-banner').remove();
        $('.course-builder-form').prepend(`
            <div class="alert alert-info mz-draft-restored-banner d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: #eff6ff; color: #1e3a8a; border: 1px solid #bfdbfe; border-radius: 10px; padding: 12px 16px; margin-bottom: 18px;">
                <div class="small">
                    <i class="fas fa-undo me-1"></i>
                    <strong>Resumed where you left off</strong> (auto-saved at ${savedLabel}).
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="mzDiscardBuilderDraftBtn">
                    Discard draft
                </button>
            </div>
        `);

        $('#mzDiscardBuilderDraftBtn').on('click', function () {
            mzClearBuilderDraft();
            window.location.reload();
        });
    } finally {
        mzRestoringBuilderDraft = false;
    }
}

function mzInitBuilderAutoSaveAndKeepalive() {
    const form = document.getElementById('courseBuilderForm');
    if (form) {
        form.addEventListener('input', mzScheduleDraftSave);
        form.addEventListener('change', mzScheduleDraftSave);
    }

    if (window.quillEditor && typeof window.quillEditor.on === 'function') {
        window.quillEditor.on('text-change', mzScheduleDraftSave);
    }

    window.addEventListener('beforeunload', () => {
        if (mzBuilderDirty) {
            mzSaveBuilderDraftNow(true);
        }
    });

    ['keydown', 'mousedown', 'touchstart'].forEach((evt) => {
        document.addEventListener(evt, () => {
            mzLastUserActivityTs = Date.now();
        }, { passive: true });
    });

    // Silent session keepalive every 3 minutes while actively editing or uploading
    const keepaliveUrl = window.courseBuilderRoutes && window.courseBuilderRoutes.media && window.courseBuilderRoutes.media.keepalive;
    if (keepaliveUrl) {
        setInterval(async () => {
            const recentlyActive = (Date.now() - mzLastUserActivityTs) < (4 * 60 * 1000);
            const hasActiveUploads = Boolean(window.activeMediaUploads && window.activeMediaUploads > 0);
            if (!recentlyActive && !hasActiveUploads) {
                return;
            }
            try {
                const res = await fetch(mzSameOriginUrl(keepaliveUrl), {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });
                if (res.status === 401 || res.status === 419) {
                    mzSaveBuilderDraftNow(true);
                    let data = null;
                    try { data = await res.json(); } catch (e) {}
                    mzShowSessionExpiredBanner((data && data.login_url) || mzBuildResumeLoginUrl());
                    return;
                }
                if (res.ok) {
                    const data = await res.json();
                    if (data && data.csrf) {
                        window.courseBuilderRoutes.csrf = data.csrf;
                        $('meta[name="csrf-token"]').attr('content', data.csrf);
                        $('#courseBuilderForm input[name="_token"]').val(data.csrf);
                    }
                }
            } catch (e) {
                // Ignore transient network drops
            }
        }, 180 * 1000);
    }
}
