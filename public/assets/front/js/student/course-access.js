const getAppBaseUrl = () => ($('meta[name="app-url"]').attr('content') || window.location.origin).replace(/\/+$/, '');
const appUrl = (path) => `${getAppBaseUrl()}/${String(path).replace(/^\/+/, '')}`;

$(document).ready(function() {
    if ($('.course-access-fullscreen').length) {
        $('header, footer, .breadcrumb-area, .back-to-top, .mouseCursor').hide();
        $('body').css('overflow', 'hidden');
    }

    function setMobileDrawer(open) {
        const shouldOpen = typeof open === 'boolean' ? open : !$('#course-sidebar-wrapper').hasClass('open');
        $('#course-sidebar-wrapper').toggleClass('open', shouldOpen);
        $('#mz-drawer-backdrop').toggleClass('open', shouldOpen);
    }

    $('#sidebar-toggle, #mobile-drawer-btn').on('click', function(e) {
        e.stopPropagation();
        if ($(window).width() <= 991) {
            setMobileDrawer();
        } else {
            $('#course-sidebar-wrapper').toggleClass('d-none');
        }
    });

    $('#mz-drawer-close-btn, #mz-drawer-backdrop').on('click', function() {
        setMobileDrawer(false);
    });

    $(document).on('click', function(e) {
        if ($(window).width() <= 991) {
            if (!$(e.target).closest('.course-sidebar-wrapper, #sidebar-toggle, #mobile-drawer-btn').length) {
                setMobileDrawer(false);
            }
        }
    });

    $(document).on('click', '.chapter-header', function(e) {
        if ($(e.target).hasClass('chapter-progress')) {
            return;
        }
        
        const $chapterContent = $(this).next('.chapter-content');
        const $icon = $(this).find('.chapter-toggle-icon');
        const $chapterSection = $(this).closest('.chapter-section');
        
        $chapterContent.slideToggle(300);
        $chapterSection.toggleClass('collapsed');
        
        if ($chapterSection.hasClass('collapsed')) {
            $icon.removeClass('fa-chevron-down').addClass('fa-chevron-right');
        } else {
            $icon.removeClass('fa-chevron-right').addClass('fa-chevron-down');
        }
    });

    $(document).on('click', '.lesson-item', function() {
        const itemId = $(this).data('item-id');
        const itemType = $(this).data('item-type') || 'lesson';
        const targetCourseId = $(this).data('course-id');
        // Locked (paid) lessons are still loaded: the server returns an unlock / pay-per-topic panel.
        $('.lesson-item').removeClass('active');
        $(this).addClass('active');

        loadItem(itemId, itemType, targetCourseId);
    });

    function syncActiveSidebarItem() {
        $('.lesson-item').removeClass('active');
        const $activeItem = $(`.curriculum-item.lesson-item[data-item-id="${currentItemId}"]`);
        if ($activeItem.length) {
            $activeItem.addClass('active');
            const $chapterSection = $activeItem.closest('.chapter-section');
            if ($chapterSection.length && $chapterSection.hasClass('collapsed')) {
                $chapterSection.removeClass('collapsed');
                $chapterSection.find('.chapter-content').show();
                $chapterSection.find('.chapter-toggle-icon').removeClass('fa-chevron-right').addClass('fa-chevron-down');
            }
        }
    }

    function updateProgressSummary(summary) {
        if (!summary) return;
        const pct = parseInt(summary.percentage, 10) || 0;
        const completed = parseInt(summary.completed_items, 10) || 0;
        const total = parseInt(summary.total_items, 10) || 0;

        $('#course-progress-bar')
            .css('width', pct + '%')
            .attr('aria-valuenow', pct);
        $('#course-progress-text').text(`${completed}/${total} (${pct}%)`);
    }

    function updateNavigationButtons(navigation) {
        if (!navigation) return;
        currentNavigation = navigation;

        const hasPrev = Boolean(navigation.has_previous);
        const hasNext = Boolean(navigation.has_next);
        const nextAccessible = Boolean(navigation.next_accessible);

        $('#prev-btn')
            .prop('disabled', !hasPrev)
            .toggleClass('opacity-50', !hasPrev)
            .attr('title', hasPrev ? 'Previous' : 'First item in course');

        $('#next-btn')
            .prop('disabled', !hasNext)
            .toggleClass('opacity-50', !hasNext || !nextAccessible)
            .attr('title', !hasNext ? 'Last item in course' : (nextAccessible ? 'Next' : 'Complete current item to unlock Next'));
    }

    function extractAjaxError(xhr, fallback) {
        let errorMessage = fallback;
        if (xhr && xhr.responseJSON) {
            if (xhr.responseJSON.errors) {
                const firstKey = Object.keys(xhr.responseJSON.errors)[0];
                if (firstKey && Array.isArray(xhr.responseJSON.errors[firstKey]) && xhr.responseJSON.errors[firstKey][0]) {
                    return xhr.responseJSON.errors[firstKey][0];
                }
            }
            if (xhr.responseJSON.error) {
                errorMessage = xhr.responseJSON.error;
            } else if (xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            }
        }
        return errorMessage;
    }

    function loadItem(itemId, itemType, targetCourseId) {
        const url = appUrl(`student/courses/${targetCourseId}/lesson/load`);

        const data = {
            _token: $('meta[name="csrf-token"]').attr('content'),
            lesson_id: itemId,
            course_id: targetCourseId
        };

        $.ajax({
            url: url,
            method: 'POST',
            data: data,
            success: function(response) {
                if (response.success) {
                    $('#main-content').html(response.html);
                    currentItemId = itemId;
                    currentItemType = response.type || itemType;
                    
                    $('#current-item-title').text(response.title);
                    $('.course-header-play-icon').attr('class', 'fas fa-play-circle course-header-play-icon');
                    
                    let durationHtml = '';
                    if (response.duration && currentItemType === 'lesson') {
                        const duration = parseInt(response.duration, 10);
                        const hours = Math.floor(duration / 60);
                        const minutes = duration % 60;
                        const durationFormatted = hours > 0 
                            ? hours + ':' + String(minutes).padStart(2, '0')
                            : '0:' + String(minutes).padStart(2, '0');
                        durationHtml = `(${durationFormatted} min)`;
                    }
                    if (durationHtml) {
                        $('#current-item-duration, .course-header-duration').text(durationHtml).show();
                    } else {
                        $('#current-item-duration, .course-header-duration').text('').hide();
                    }

                    if (window.history && typeof window.history.replaceState === 'function') {
                        const nextUrl = `${appUrl(`student/courses/${targetCourseId}/access`)}?item_type=${encodeURIComponent(currentItemType)}&item_id=${encodeURIComponent(currentItemId)}`;
                        window.history.replaceState(null, '', nextUrl);
                    }

                    syncActiveSidebarItem();
                    updateNavigationButtons(response.navigation);
                    
                    if ($(window).width() <= 991) {
                        setMobileDrawer(false);
                    }

                    if (response.locked) {
                        if (videoPlayer) {
                            videoPlayer.dispose();
                            videoPlayer = null;
                        }
                        $('#prev-btn, #next-btn').prop('disabled', false).removeClass('opacity-50');
                    } else {
                        setTimeout(function() {
                            initializeVideoPlayer();
                        }, 100);
                    }
                }
            },
            error: function(xhr) {
                const errorMessage = extractAjaxError(xhr, 'Failed to load content');
                
                if (window.toastMagic) {
                    if (xhr.responseJSON && xhr.responseJSON.locked) {
                        window.toastMagic.warning('Content Locked', errorMessage);
                    } else {
                        window.toastMagic.error('Error', errorMessage);
                    }
                } else {
                    if (xhr.responseJSON && xhr.responseJSON.locked) {
                        alert(errorMessage);
                    } else {
                        alert('Error: ' + errorMessage);
                    }
                }
            }
        });
    }

    let lastReportedProgressPercent = -1;

    function initializeVideoPlayer() {
        lastReportedProgressPercent = -1;
        if (videoPlayer) {
            videoPlayer.dispose();
            videoPlayer = null;
        }

        const videoElement = document.getElementById('lesson-video-player');
        if (videoElement) {
            const isHls = videoElement.getAttribute('data-is-hls') === '1';
            const hlsUrl = videoElement.getAttribute('data-hls-url') || '';
            const streamUrl = videoElement.getAttribute('data-stream-url') || '';

            const rawVideoEl = document.getElementById('lesson-video-player');
            if (rawVideoEl) {
                rawVideoEl.setAttribute('playsinline', '');
                rawVideoEl.setAttribute('webkit-playsinline', '');
                rawVideoEl.setAttribute('x5-playsinline', 'true');
                rawVideoEl.setAttribute('x5-video-player-type', 'h5');
                rawVideoEl.playsInline = true;
            }
            videoPlayer = videojs('lesson-video-player', {
                controls: true,
                playsinline: true,
                nativeControlsForTouch: false,
                responsive: true,
                fluid: true,
                liveui: true,
                playbackRates: [0.5, 0.75, 1, 1.25, 1.5, 2],
                html5: {
                    vhs: {
                        overrideNative: true,
                        enableLowInitialPlaylist: true,
                        smoothQualityChange: true,
                        fastQualityChange: true,
                        experimentalBufferBasedABR: true,
                        maxPlaylistRetries: 4,
                        xhr: {
                            beforeRequest: function(options) {
                                try {
                                    const reqUrl = new URL(options.uri, window.location.origin);
                                    options.withCredentials = (reqUrl.origin === window.location.origin);
                                } catch (e) {
                                    options.withCredentials = false;
                                }
                                return options;
                            },
                        },
                    },
                    nativeAudioTracks: false,
                    nativeVideoTracks: false,
                },
            });

            if (isHls && hlsUrl) {
                videoPlayer.src({
                    src: hlsUrl,
                    type: 'application/x-mpegURL',
                });
            }

            // Graceful fallback to protected MP4 byte-range stream if HLS fails on older browsers
            videoPlayer.on('error', function() {
                if (isHls && streamUrl && videoPlayer.currentSrc() !== streamUrl) {
                    videoPlayer.error(null);
                    videoPlayer.src({ src: streamUrl, type: 'video/mp4' });
                    videoPlayer.load();
                }
            });

            videoPlayer.ready(function() {
                const savedRate = parseFloat(localStorage.getItem('lmsout_playback_rate') || '1');
                if (savedRate && !isNaN(savedRate)) {
                    videoPlayer.playbackRate(savedRate);
                    $('#maarifazone-speed-select').val(String(savedRate));
                }

                videoPlayer.on('ratechange', function() {
                    const currentRate = videoPlayer.playbackRate();
                    localStorage.setItem('lmsout_playback_rate', currentRate);
                    $('#maarifazone-speed-select').val(String(currentRate));
                });

                videoPlayer.on('timeupdate', function() {
                    if (videoPlayer.duration()) {
                        const percentage = Math.round((videoPlayer.currentTime() / videoPlayer.duration()) * 100);
                        if (
                            percentage !== lastReportedProgressPercent &&
                            (Math.abs(percentage - lastReportedProgressPercent) >= 5 || (percentage >= 90 && lastReportedProgressPercent < 90))
                        ) {
                            lastReportedProgressPercent = percentage;
                            updateVideoProgress(percentage);
                        }
                    }
                });

                videoPlayer.on('ended', function() {
                    const lessonId = $('#mark-complete-btn').data('lesson-id');
                    const targetCourseId = $('#mark-complete-btn').data('course-id');
                    if (lessonId && targetCourseId) {
                        markComplete(lessonId, targetCourseId, true); 
                    }
                });
            });
        }
    }

    window.maarifazoneSetVideoQuality = function(targetHeight) {
        if (!videoPlayer) return;
        const tech = videoPlayer.tech && videoPlayer.tech({ IWillNotUseThisInPlugins: true });
        const vhs = tech && tech.vhs;
        if (!vhs || !vhs.representations) return;
        const reps = vhs.representations();
        const isAuto = String(targetHeight) === 'auto';
        const wanted = parseInt(targetHeight, 10);
        reps.forEach(function(rep) {
            if (isAuto) {
                rep.enabled(true);
            } else {
                rep.enabled(Number(rep.height) === wanted);
            }
        });
    };

    window.maarifazoneVideoSeek = function(seconds) {
        if (videoPlayer && typeof videoPlayer.currentTime === 'function') {
            const nextTime = Math.max(0, (videoPlayer.currentTime() || 0) + Number(seconds));
            videoPlayer.currentTime(nextTime);
        }
    };

    window.maarifazoneSetVideoSpeed = function(rate) {
        const numericRate = parseFloat(rate) || 1;
        localStorage.setItem('lmsout_playback_rate', numericRate);
        if (videoPlayer && typeof videoPlayer.playbackRate === 'function') {
            videoPlayer.playbackRate(numericRate);
        }
    };

    window.maarifazoneTogglePiP = async function() {
        try {
            const rawVideo = document.querySelector('#lesson-video-player_html5_api') || document.querySelector('video');
            if (!rawVideo) return;
            if (document.pictureInPictureElement) {
                await document.exitPictureInPicture();
            } else if (rawVideo.requestPictureInPicture) {
                await rawVideo.requestPictureInPicture();
            }
        } catch (err) {
            console.warn('PiP not supported or failed:', err);
        }
    };

    window.maarifazoneToggleTheater = function() {
        $('#course-sidebar-wrapper').toggleClass('d-none');
    };

    function updateVideoProgress(percentage) {
        const lessonId = $('#mark-complete-btn').data('lesson-id');
        const courseId = $('#mark-complete-btn').data('course-id');
        
        if (lessonId && courseId) {
            $.ajax({
                url: appUrl(`student/courses/${courseId}/lesson/progress`),
                method: 'POST',
                data: {
                    lesson_id: lessonId,
                    course_id: courseId,
                    percentage: percentage,
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.success && response.is_completed) {
                        $('#mark-complete-btn').html('<i class="fas fa-check-circle"></i> Completed').prop('disabled', true);
                    }
                }
            });
        }
    }

    function markComplete(lessonId, targetCourseId, autoNavigate = false) {
        const $btn = $('#mark-complete-btn');
        $btn.prop('disabled', true);

        $.ajax({
            url: appUrl(`student/courses/${targetCourseId}/lesson/complete`),
            method: 'POST',
            data: {
                lesson_id: lessonId,
                course_id: targetCourseId,
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    $btn.html('<i class="fas fa-check-circle"></i> Completed')
                        .prop('disabled', true)
                        .css({ opacity: '0.6', cursor: 'not-allowed' });
                    
                    updateSidebarLessonStatus(lessonId, true);
                    updateNavigationButtons(response.navigation);
                    refreshSidebarAccessibility();
                    
                    if (window.toastMagic) {
                        window.toastMagic.success('Lesson Completed', 'Great job! Lesson marked as complete.');
                    }
                    
                    if (response.course_completed) {
                        if (window.toastMagic) {
                            window.toastMagic.success('All Lessons Completed', 'You have completed all lessons in this course.');
                        }
                    } else if (autoNavigate && response.next_item) {
                        setTimeout(function() {
                            if (response.next_item.item_id && response.next_item.type) {
                                loadItem(response.next_item.item_id, response.next_item.type, targetCourseId);
                                if (window.toastMagic) {
                                    window.toastMagic.info('Moving Forward', 'Loading next item...');
                                }
                            }
                        }, 1500);
                    }
                } else {
                    $btn.prop('disabled', false);
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false);
                const msg = extractAjaxError(xhr, 'Failed to mark lesson complete');
                if (window.toastMagic) {
                    window.toastMagic.error('Error', msg);
                } else {
                    alert(msg);
                }
            }
        });
    }

    $(document).on('click', '#mark-complete-btn', function() {
        const lessonId = $(this).data('lesson-id');
        const targetCourseId = $(this).data('course-id');
        markComplete(lessonId, targetCourseId);
    });

    $('#next-btn').on('click', function() {
        navigateItem('next');
    });

    $('#prev-btn').on('click', function() {
        navigateItem('previous');
    });

    function navigateItem(direction) {
        const url = direction === 'next' 
            ? appUrl(`student/courses/${courseId}/item/${currentItemId}/next`)
            : appUrl(`student/courses/${courseId}/item/${currentItemId}/previous`);

        $.ajax({
            url: url,
            method: 'GET',
            data: {
                type: currentItemType
            },
            success: function(response) {
                const targetId = response.item_id
                    || (response.next_item && (response.next_item.id || response.next_item.item_id))
                    || (response.previous_item && (response.previous_item.id || response.previous_item.item_id));
                const targetType = response.type
                    || (response.next_item && response.next_item.type)
                    || (response.previous_item && response.previous_item.type)
                    || 'lesson';

                if (response.success && targetId) {
                    loadItem(targetId, targetType, courseId);
                } else if (response && response.message) {
                    if (window.toastMagic) {
                        window.toastMagic.info('Navigation', response.message);
                    } else {
                        alert(response.message);
                    }
                }
            },
            error: function(xhr) {
                const msg = extractAjaxError(xhr, 'Unable to navigate to the requested item.');
                if (window.toastMagic) {
                    window.toastMagic.info('Navigation', msg);
                } else {
                    alert(msg);
                }
            }
        });
    }

    function updateSidebarLessonStatus(lessonId, isCompleted) {
        const $lessonItem = $(`.curriculum-item.lesson-item[data-item-id="${lessonId}"]`);
        if ($lessonItem.length) {
            const $statusIcon = $lessonItem.find('.curriculum-item-status');
            
            if (isCompleted) {
                $lessonItem.removeClass('locked');
                $statusIcon.html('<i class="fas fa-check-circle status-completed"></i>');
                
                const $topicSection = $lessonItem.closest('.chapter-section');
                if ($topicSection.length) {
                    const $progressBadge = $topicSection.find('.chapter-progress');
                    if ($progressBadge.length) {
                        const progressText = $progressBadge.text().split('/');
                        if (progressText.length === 2) {
                            const completed = parseInt(progressText[0]) + 1;
                            const total = parseInt(progressText[1]);
                            $progressBadge.text(`${completed}/${total}`);
                        }
                    }
                }
            }
        }
    }

    function refreshSidebarAccessibility() {
        $.ajax({
            url: appUrl(`student/courses/${courseId}/sidebar/refresh`),
            method: 'GET',
            data: {
                active_type: currentItemType,
                active_id: currentItemId
            },
            success: function(response) {
                if (response.success) {
                    $('#course-sidebar').html(response.html);
                    updateProgressSummary(response.progress_summary);
                    syncActiveSidebarItem();
                    
                    if (response.accessibleItems) {
                        Object.keys(response.accessibleItems).forEach(function(key) {
                            const isAccessible = response.accessibleItems[key];
                            const parts = key.split('_');
                            const type = parts[0];
                            const itemId = parts.slice(1).join('_');
                            const $item = $(`.curriculum-item.${type}-item[data-item-id="${itemId}"]`);
                            
                            if ($item.length) {
                                if (isAccessible) {
                                    $item.removeClass('locked');
                                    $item.attr('data-accessible', '1');
                                    const $icon = $item.find('.curriculum-item-icon');
                                    if ($icon.length) {
                                        $icon.html('<i class="fas fa-play"></i>');
                                    }
                                    const $status = $item.find('.curriculum-item-status');
                                    if ($status.find('.fa-lock').length) {
                                        $status.html('<div class="status-circle"></div>');
                                    }
                                } else {
                                    $item.addClass('locked');
                                    $item.attr('data-accessible', '0');
                                    const $icon = $item.find('.curriculum-item-icon');
                                    if ($icon.length) {
                                        $icon.html('<i class="fas fa-lock"></i>');
                                    }
                                }
                            }
                        });
                    }
                }
            },
            error: function(xhr) {
            }
        });
    }

    let searchTimeout;
    $(document).on('input', '#search-input', function() {
        clearTimeout(searchTimeout);
        const query = $(this).val();

        if (query.length < 2) {
            $('#search-results').hide().empty();
            return;
        }

        searchTimeout = setTimeout(function() {
            $.ajax({
                url: appUrl(`student/courses/${courseId}/search`),
                method: 'POST',
                data: {
                    q: query,
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.success && response.results.length > 0) {
                        const resultsHtml = response.results.map(function(result) {
                            return `<div class="search-result-item p-2 border-bottom" 
                                    data-item-id="${result.id}" 
                                    data-item-type="${result.type}" 
                                    style="cursor: pointer;">
                                <strong>${result.title}</strong> (${result.type}) - ${result.topic}
                            </div>`;
                        }).join('');
                        $('#search-results').html(resultsHtml).show();
                    } else {
                        $('#search-results').html('<div class="p-2">No results found</div>').show();
                    }
                }
            });
        }, 500);
    });

    $(document).on('click', '.search-result-item', function() {
        const itemId = $(this).data('item-id');
        const itemType = $(this).data('item-type');
        loadItem(itemId, itemType, courseId);
        $('#search-results').hide();
        $('#search-input').val('');
    });

    if (typeof currentNavigation !== 'undefined') {
        updateNavigationButtons(currentNavigation);
    }

    setTimeout(function() {
        initializeVideoPlayer();
    }, 500);
});

// Global Forum State Variables
let currentForumFilter = 'all';
let currentForumSearch = '';

// Load Discussions
function loadDiscussions(filter = 'all', search = '') {
    currentForumFilter = filter;
    currentForumSearch = search;
    
    $('#forum-container').html(`
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
            <p class="mt-2">Loading discussions...</p>
        </div>
    `);

    $.ajax({
        url: appUrl(`student/courses/${courseId}/discussions`),
        method: 'GET',
        data: {
            filter: filter,
            search: search
        },
        success: function(response) {
            if (response.success) {
                $('#forum-container').html(response.html);
            } else {
                $('#forum-container').html(`<div class="alert alert-danger">${response.error || 'Failed to load discussions'}</div>`);
            }
        },
        error: function(xhr) {
            $('#forum-container').html(`<div class="alert alert-danger">Error fetching discussions. Please try again.</div>`);
        }
    });
}

// Filter and Search Triggers
function loadDiscussionsFiltered(filter) {
    loadDiscussions(filter, currentForumSearch);
}

function searchForum(event) {
    event.preventDefault();
    const searchVal = $('#forum-search-input').val();
    loadDiscussions(currentForumFilter, searchVal);
}

// Create new discussion thread
function submitNewDiscussion(event) {
    event.preventDefault();
    const form = $('#new-discussion-form');
    const submitBtn = form.find('button[type="submit"]');
    submitBtn.prop('disabled', true).text('Posting...');

    $.ajax({
        url: appUrl(`student/courses/${courseId}/discussions`),
        method: 'POST',
        data: form.serialize(),
        success: function(response) {
            if (response.success) {
                // Reset form and collapse
                form[0].reset();
                $('#askQuestionForm').removeClass('show');
                $('#forum-container').html(response.html);
                if (window.toastMagic) {
                    window.toastMagic.success('Discussion Thread Posted!', response.message);
                } else {
                    alert(response.message);
                }
            } else {
                alert(response.error || 'Failed to post discussion');
            }
        },
        error: function(xhr) {
            const err = xhr.responseJSON ? xhr.responseJSON.error : 'An error occurred';
            alert(err);
        },
        complete: function() {
            submitBtn.prop('disabled', false).text('Post Thread');
        }
    });
}

// Show a discussion thread's details
function showDiscussion(discussionId) {
    $('#forum-container').html(`
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
            <p class="mt-2">Loading discussion details...</p>
        </div>
    `);

    $.ajax({
        url: appUrl(`student/courses/${courseId}/discussions/${discussionId}`),
        method: 'GET',
        success: function(response) {
            if (response.success) {
                $('#forum-container').html(response.html);
            }
        },
        error: function() {
            $('#forum-container').html('<div class="alert alert-danger">Failed to load discussion details.</div>');
        }
    });
}

// Submit reply
function submitReply(event, discussionId) {
    event.preventDefault();
    const form = $('#new-reply-form');
    const submitBtn = form.find('button[type="submit"]');
    submitBtn.prop('disabled', true).text('Posting...');

    $.ajax({
        url: appUrl(`student/courses/${courseId}/discussions/${discussionId}/replies`),
        method: 'POST',
        data: form.serialize(),
        success: function(response) {
            if (response.success) {
                $('#forum-container').html(response.html);
                if (window.toastMagic) {
                    window.toastMagic.success('Success', response.message);
                }
            }
        },
        error: function(xhr) {
            alert('Failed to post reply. Please try again.');
        },
        complete: function() {
            submitBtn.prop('disabled', false).html('<i class="fas fa-reply me-1"></i> Post Reply');
        }
    });
}

// Toggle likes
function toggleLike(discussionId, event) {
    event.stopPropagation();
    const btn = $(event.currentTarget);
    btn.prop('disabled', true);

    $.ajax({
        url: appUrl(`student/courses/${courseId}/discussions/${discussionId}/like`),
        method: 'POST',
        data: {
            _token: $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                if (response.liked) {
                    btn.addClass('liked');
                } else {
                    btn.removeClass('liked');
                }
                btn.find('.like-count').text(response.likes_count);
            }
        },
        complete: function() {
            btn.prop('disabled', false);
        }
    });
}

function toggleReplyLike(replyId, event) {
    const btn = $(event.currentTarget);
    btn.prop('disabled', true);

    $.ajax({
        url: appUrl(`student/courses/${courseId}/discussions/replies/${replyId}/like`),
        method: 'POST',
        data: {
            _token: $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                if (response.liked) {
                    btn.addClass('liked');
                } else {
                    btn.removeClass('liked');
                }
                btn.find('.like-count').text(response.likes_count);
            }
        },
        complete: function() {
            btn.prop('disabled', false);
        }
    });
}

// Delete discussion thread
function deleteDiscussion(discussionId, event) {
    event.stopPropagation();
    if (!confirm('Are you sure you want to delete this discussion thread? All replies will be permanently deleted.')) {
        return;
    }

    $.ajax({
        url: appUrl(`student/courses/${courseId}/discussions/${discussionId}`),
        method: 'POST',
        data: {
            _method: 'DELETE',
            _token: $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                $('#forum-container').html(response.html);
                if (window.toastMagic) {
                    window.toastMagic.success('Success', response.message);
                }
            }
        },
        error: function(xhr) {
            alert('Failed to delete discussion.');
        }
    });
}

// Delete reply
function deleteReply(discussionId, replyId, event) {
    if (!confirm('Are you sure you want to delete this reply?')) {
        return;
    }

    $.ajax({
        url: appUrl(`student/courses/${courseId}/discussions/${discussionId}/replies/${replyId}`),
        method: 'POST',
        data: {
            _method: 'DELETE',
            _token: $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                $('#forum-container').html(response.html);
                if (window.toastMagic) {
                    window.toastMagic.success('Success', response.message);
                }
            }
        },
        error: function() {
            alert('Failed to delete reply.');
        }
    });
}

// AJAX Pagination Click Handler
$(document).on('click', '.forum-pagination a', function(e) {
    e.preventDefault();
    let url = $(this).attr('href');
    
    $('#forum-container').html(`
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
            <p class="mt-2">Loading discussions...</p>
        </div>
    `);

    $.ajax({
        url: url,
        method: 'GET',
        success: function(response) {
            if (response.success) {
                $('#forum-container').html(response.html);
                // Scroll to top of forum container
                $('#forum-view-wrapper').animate({ scrollTop: 0 }, 'slow');
            }
        }
    });
});


