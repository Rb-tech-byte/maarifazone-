@extends(!empty($isAdminBuilder) ? 'layouts.admin' : 'layouts.instructor')

@if(!empty($isAdminBuilder))
@section('title', isset($course) ? 'Edit Course' : 'Create Course')
@section('breadcrumb')
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item active"><a href="{{ route('admin.dashboard') }}">Dashboard</a></div>
        <div class="breadcrumb-item"><a href="{{ route('admin.courses.index') }}">Courses</a></div>
        <div class="breadcrumb-item">{{ isset($course) ? 'Edit Course' : 'Create Course' }}</div>
    </div>
@endsection
@endif

@section(!empty($isAdminBuilder) ? 'main-content' : 'content')
    <section class="section-bg fix">
        <div class="container">
            <div class="course-builder-layout">
                <div class="course-builder-main">
                    <!-- Course Builder Header -->
                    <div class="course-builder-header">
                        <div class="builder-title">
                            <i class="fas fa-arrow-left" onclick="window.history.back()"
                                style="cursor: pointer; margin-right: 14px;"></i>
                            <h2>
                                @isset($course)
                                    Edit Course
                                @else
                                    Course Builder
                                @endisset
                            </h2>
                        </div>
                        <div class="builder-progress">
                            <div class="progress-step active" data-step="1">
                                <span class="step-number">1</span>
                                <span class="step-label">Basics</span>
                            </div>
                            <div class="progress-step" data-step="2">
                                <span class="step-number">2</span>
                                <span class="step-label">Curriculum</span>
                            </div>
                            <div class="progress-step" data-step="3">
                                <span class="step-number">3</span>
                                <span class="step-label">Additional</span>
                            </div>
                        </div>
                        <div class="builder-actions d-flex flex-wrap gap-2 align-items-center">
                            <button type="button" class="btn btn-sm btn-primary mz-ai-toggle-btn" id="toggleCreateCourseAiBtn" onclick="toggleCreateCourseAiCard()">
                                <i class="fas fa-magic mr-1"></i> Create Course with AI
                            </button>
                            <button type="button" class="btn-publish" id="publishBtn" style="display: none;">
                                <i class="fas fa-rocket mr-1"></i>
                                Publish
                            </button>
                        </div>
                    </div>

                    <!-- Unified Native Card: Create Course with AI (Course Builder + Studio merged) -->
                    <div id="createCourseWithAiCard" class="card mz-ai-unified-card mb-4" style="display: none;">
                        <div class="card-header d-flex flex-wrap align-items-center justify-content-between py-2 px-3">
                            <div class="d-flex align-items-center" style="gap: 8px;">
                                <span class="mz-ai-icon-badge"><i class="fas fa-magic"></i></span>
                                <div>
                                    <h6 class="mb-0 font-weight-bold" style="font-size: 0.92rem; color: #0f172a;">Create Course with AI</h6>
                                    <small class="text-muted" id="aiContextSummary" style="font-size: 0.75rem;">Reads your course title, category, language &amp; level automatically</small>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-light border mz-cud-icon-btn" onclick="toggleCreateCourseAiCard(false)" title="Close AI assistant">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div class="card-body p-3">
                            <div class="mz-ai-mode-pills mb-3" role="tablist" aria-label="AI generation modes">
                                <button type="button" class="mz-ai-pill is-active" data-ai-mode="full_course" onclick="selectCreateCourseAiMode('full_course')">
                                    <i class="fas fa-layer-group mr-1"></i> Full Course Draft
                                </button>
                                <button type="button" class="mz-ai-pill" data-ai-mode="outline" onclick="selectCreateCourseAiMode('outline')">
                                    <i class="fas fa-list-ol mr-1"></i> Curriculum Outline
                                </button>
                                <button type="button" class="mz-ai-pill" data-ai-mode="lesson_text" onclick="selectCreateCourseAiMode('lesson_text')">
                                    <i class="fas fa-file-alt mr-1"></i> Lesson Notes
                                </button>
                                <button type="button" class="mz-ai-pill" data-ai-mode="learning_materials" onclick="selectCreateCourseAiMode('learning_materials')">
                                    <i class="fas fa-book-open mr-1"></i> Reading Materials
                                </button>
                                <button type="button" class="mz-ai-pill" data-ai-mode="slide_deck_outline" onclick="selectCreateCourseAiMode('slide_deck_outline')">
                                    <i class="fas fa-chalkboard mr-1"></i> Slide Deck
                                </button>
                                <button type="button" class="mz-ai-pill" data-ai-mode="faqs" onclick="selectCreateCourseAiMode('faqs')">
                                    <i class="fas fa-question-circle mr-1"></i> Course FAQs
                                </button>
                                <button type="button" class="mz-ai-pill" data-ai-mode="marketing_copy" onclick="selectCreateCourseAiMode('marketing_copy')">
                                    <i class="fas fa-bullhorn mr-1"></i> Marketing &amp; SEO
                                </button>
                            </div>
                            <input type="hidden" id="createCourseAiMode" value="full_course">

                            <div class="row">
                                <div class="col-md-8 mb-2">
                                    <label for="createCourseAiPrompt" class="small font-weight-bold text-dark mb-1">Course Topic or Prompt</label>
                                    <textarea id="createCourseAiPrompt" class="form-control form-control-sm" rows="2"
                                        placeholder="Describe the course subject, target learners, or leave blank to use your Course Title..."></textarea>
                                </div>
                                <div class="col-md-4 mb-2">
                                    <label for="createCourseAiDoc" class="small font-weight-bold text-dark mb-1">Reference Doc <span class="text-muted font-weight-normal">(Optional)</span></label>
                                    <input type="file" id="createCourseAiDoc" class="form-control form-control-sm" accept=".txt,.md,.csv,.html,.json">
                                    <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">.txt, .md, .csv, .html, .json (max 2MB)</small>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between mt-2" style="gap: 8px;">
                                <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                    <button type="button" class="btn btn-sm btn-primary" id="runCreateCourseAiBtn" onclick="runCreateCourseWithAi()">
                                        <i class="fas fa-magic mr-1"></i> Generate with AI
                                    </button>
                                    <button type="button" class="btn btn-sm btn-success" id="applyCreateCourseAiBtn" disabled onclick="applyCreateCourseWithAi()">
                                        <i class="fas fa-check mr-1"></i> Apply to Course
                                    </button>
                                </div>
                                <span id="createCourseAiStatus" class="small text-muted"></span>
                            </div>

                            <div id="createCourseAiPreview" class="mt-3" style="display: none;"></div>
                        </div>
                    </div>

                    @php
                        $rawFormAction = isset($course) ? route('admin.courses.update', $course->id) : route('admin.courses.store');
                        $formAction = parse_url($rawFormAction, PHP_URL_PATH) ?: $rawFormAction;
                    @endphp
                    <form id="courseBuilderForm" class="course-builder-form" method="POST"
                        action="{{ $formAction }}"
                        data-no-draft="1"
                        data-course-status="{{ isset($course) ? $course->status : 'new' }}"
                        enctype="multipart/form-data">
                        @csrf
                        @isset($course)
                            @method('PUT')
                        @endisset

                        <!-- Step 1: Basics -->
                        <div class="builder-step active" data-step="1">
                            <div class="step-content">
                                <div class="step-left">
                                    <!-- Title -->
                                    <div class="form-group">
                                        <label>
                                            Title
                                            <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" name="title" class="form-control"
                                            placeholder="Enter course title"
                                            value="@isset($course){{ old('title', $course->title) }}@else{{ old('title') }}@endisset"
                                            required>
                                    </div>

                                    <!-- Description -->
                                    <div class="form-group">
                                        <label class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                                            <span>Description</span>
                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                id="generateDescriptionBtn" style="font-size: 0.75rem; padding: 2px 10px;">
                                                <i class="fas fa-magic mr-1"></i> Generate with AI
                                            </button>
                                        </label>
                                        <div class="rich-editor-toolbar">
                                            <div class="toolbar-group">
                                                <select class="format-select">
                                                    <option value="Paragraph">Paragraph</option>
                                                    <option value="Heading 1">Heading 1</option>
                                                    <option value="Heading 2">Heading 2</option>
                                                    <option value="Heading 3">Heading 3</option>
                                                </select>
                                                <button type="button" class="toolbar-btn" data-command="bold"
                                                    title="Bold"><i class="fas fa-bold"></i></button>
                                                <button type="button" class="toolbar-btn" data-command="italic"
                                                    title="Italic"><i class="fas fa-italic"></i></button>
                                                <button type="button" class="toolbar-btn" data-command="underline"
                                                    title="Underline"><i class="fas fa-underline"></i></button>
                                                <button type="button" class="toolbar-btn" data-command="link"
                                                    title="Link"><i class="fas fa-link"></i></button>
                                            </div>
                                            <div class="toolbar-group">
                                                <button type="button" class="toolbar-btn" data-command="align" data-value=""
                                                    title="Align Left"><i class="fas fa-align-left"></i></button>
                                                <button type="button" class="toolbar-btn" data-command="align"
                                                    data-value="center" title="Align Center"><i
                                                        class="fas fa-align-center"></i></button>
                                                <button type="button" class="toolbar-btn" data-command="align"
                                                    data-value="right" title="Align Right"><i
                                                        class="fas fa-align-right"></i></button>
                                                <button type="button" class="toolbar-btn" data-command="align"
                                                    data-value="justify" title="Justify"><i
                                                        class="fas fa-align-justify"></i></button>
                                            </div>
                                            <div class="toolbar-group">
                                                <button type="button" class="toolbar-btn" data-command="list"
                                                    data-value="bullet" title="Bullet List"><i
                                                        class="fas fa-list-ul"></i></button>
                                                <button type="button" class="toolbar-btn" data-command="list"
                                                    data-value="ordered" title="Numbered List"><i
                                                        class="fas fa-list-ol"></i></button>

                                            </div>
                                        </div>
                                        <div class="rich-editor-wrapper">
                                            <div class="rich-editor"></div>
                                            <textarea name="description" class="rich-editor-textarea"
                                                style="display: none;"></textarea>
                                        </div>

                                    </div>

                                    <!-- Options Tabs -->
                                    <div class="options-tabs">
                                        <div class="tab-header">
                                            <button type="button" class="tab-btn active" data-tab="general">
                                                <i class="fas fa-cog"></i>
                                                General
                                            </button>
                                        </div>
                                        <div class="tab-content">
                                            <div class="tab-pane active" id="general-tab">
                                                <div class="form-row">
                                                    <div class="form-group">
                                                        <label>Maximum Student</label>
                                                        <input type="number" name="max_students" id="max_students"
                                                            class="form-control"
                                                            value="@isset($course){{ old('max_students', $course->max_students) }}@else{{ old('max_students', '20') }}@endisset"
                                                            min="1">
                                                    </div>
                                                    <div class="form-group">
                                                        <label>Difficulty Level</label>
                                                        <select name="difficulty" class="form-control">
                                                            <option value="beginner"
                                                                @isset($course){{ old('difficulty', $course->difficulty) === 'beginner' ? 'selected' : '' }}@else{{ old('difficulty') === 'beginner' ? 'selected' : '' }}@endisset>
                                                                Beginner</option>
                                                            <option value="intermediate"
                                                                @isset($course){{ old('difficulty', $course->difficulty) === 'intermediate' ? 'selected' : '' }}@else{{ old('difficulty') === 'intermediate' ? 'selected' : '' }}@endisset>
                                                                Intermediate</option>
                                                            <option value="advanced"
                                                                @isset($course){{ old('difficulty', $course->difficulty) === 'advanced' ? 'selected' : '' }}@else{{ old('difficulty') === 'advanced' ? 'selected' : '' }}@endisset>
                                                                Advanced</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="form-group">
                                                    @php
                                                        $isPublicCourseChecked = (bool) old(
                                                            'public_course',
                                                            isset($course)
                                                                ? ($course->public_course || $course->status === 'published' || $course->visibility === 'public')
                                                                : true
                                                        );
                                                    @endphp
                                                    <label class="custom-control custom-control--checkbox">
                                                        <input type="checkbox" name="public_course" id="public_course"
                                                            {{ $isPublicCourseChecked ? 'checked' : '' }}>
                                                        <span class="control-indicator"></span>
                                                        <span class="control-label">Public Course</span>
                                                    </label>
                                                </div>
                                                <div class="form-group mt-4">
                                                    <label class="custom-control custom-control--checkbox">
                                                        <input type="checkbox" name="is_live_course" id="is_live_course"
                                                            @isset($course){{ old('is_live_course', $course->is_live_course) ? 'checked' : '' }}@else{{ old('is_live_course') ? 'checked' : '' }}@endisset>
                                                        <span class="control-indicator"></span>
                                                        <span class="control-label">
                                                            Live Course
                                                            <span style="display:inline-block;background:#e53e3e;color:#fff;font-size:0.65rem;font-weight:700;padding:1px 6px;border-radius:4px;margin-left:5px;letter-spacing:0.5px;vertical-align:middle;">LIVE</span>
                                                        </span>
                                                    </label>
                                                    <small class="text-muted d-block mt-1" style="font-size:0.75rem;">Show a Live badge on course cards in the frontend and app.</small>
                                                </div>

                                                <hr class="my-3">
                                                <input type="hidden" name="delivery_mode" value="online">
                                                <input type="hidden" name="course_type" value="course">
                                                <input type="hidden" name="drip_enabled" value="0">
                                                <input type="hidden" name="co_instructors_synced" value="1">

                                                @php
                                                    $approvedCoInstructors = collect($instructorsList ?? [])->filter(fn ($i) => !empty($i->is_approved))->values();
                                                    $existingCos = old('co_instructors', $courseDataArray['co_instructors'] ?? []);
                                                    $initialCoShare = collect($existingCos)->sum(fn ($c) => (float) ($c['revenue_share'] ?? 0));
                                                    $initialPrimaryShare = max(0, round(100 - $initialCoShare, 1));
                                                @endphp

                                                <!-- Unified Teaching Team & Revenue Split Card -->
                                                @php
                                                    $allInstructorsPayload = collect($instructorsList ?? [])->map(fn ($inst) => [
                                                        'id' => (int) $inst->id,
                                                        'name' => (string) $inst->name,
                                                        'email' => (string) $inst->email,
                                                        'approved' => !empty($inst->is_approved),
                                                    ])->values();
                                                    $selectedPrimaryId = (int) old('instructor_id', $course->instructor_id ?? 0);
                                                    $selectedAssistantId = (int) old('assistant_instructor_id', $course->assistant_instructor_id ?? 0);
                                                    $selectedPrimary = $allInstructorsPayload->firstWhere('id', $selectedPrimaryId);
                                                    $selectedAssistant = $allInstructorsPayload->firstWhere('id', $selectedAssistantId);
                                                @endphp
                                                <style>
                                                    .mz-inst-picker { position: relative; }
                                                    .mz-inst-trigger {
                                                        width: 100%;
                                                        display: flex;
                                                        align-items: center;
                                                        justify-content: space-between;
                                                        gap: 10px;
                                                        padding: 8px 12px;
                                                        background: #ffffff;
                                                        border: 1px solid #cbd5e1;
                                                        border-radius: 8px;
                                                        cursor: pointer;
                                                        text-align: left;
                                                        transition: border-color 0.15s ease, box-shadow 0.15s ease;
                                                        min-height: 46px;
                                                    }
                                                    .mz-inst-trigger:hover { border-color: #94a3b8; }
                                                    .mz-inst-picker.is-open .mz-inst-trigger {
                                                        border-color: #0f172a;
                                                        box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.1);
                                                    }
                                                    .mz-inst-picker.is-invalid .mz-inst-trigger {
                                                        border-color: #dc2626;
                                                        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12);
                                                    }
                                                    .mz-inst-trigger.is-disabled {
                                                        background: #f1f5f9;
                                                        cursor: not-allowed;
                                                        opacity: 0.8;
                                                    }
                                                    .mz-inst-avatar {
                                                        width: 30px;
                                                        height: 30px;
                                                        border-radius: 50%;
                                                        background: #0f172a;
                                                        color: #ffffff;
                                                        font-size: 0.72rem;
                                                        font-weight: 700;
                                                        display: inline-flex;
                                                        align-items: center;
                                                        justify-content: center;
                                                        flex-shrink: 0;
                                                        letter-spacing: 0.3px;
                                                    }
                                                    .mz-inst-avatar.is-empty {
                                                        background: #e2e8f0;
                                                        color: #64748b;
                                                    }
                                                    .mz-inst-meta { min-width: 0; flex: 1; line-height: 1.25; }
                                                    .mz-inst-name {
                                                        font-size: 0.84rem;
                                                        font-weight: 600;
                                                        color: #0f172a;
                                                        white-space: nowrap;
                                                        overflow: hidden;
                                                        text-overflow: ellipsis;
                                                    }
                                                    .mz-inst-email {
                                                        font-size: 0.73rem;
                                                        color: #64748b;
                                                        white-space: nowrap;
                                                        overflow: hidden;
                                                        text-overflow: ellipsis;
                                                    }
                                                    .mz-inst-actions {
                                                        display: inline-flex;
                                                        align-items: center;
                                                        gap: 6px;
                                                        flex-shrink: 0;
                                                    }
                                                    .mz-inst-clear {
                                                        border: 0;
                                                        background: transparent;
                                                        color: #94a3b8;
                                                        padding: 2px 4px;
                                                        line-height: 1;
                                                        border-radius: 4px;
                                                        cursor: pointer;
                                                    }
                                                    .mz-inst-clear:hover { color: #dc2626; background: #fee2e2; }
                                                    .mz-inst-chevron {
                                                        color: #64748b;
                                                        font-size: 0.75rem;
                                                        transition: transform 0.15s ease;
                                                    }
                                                    .mz-inst-picker.is-open .mz-inst-chevron { transform: rotate(180deg); color: #0f172a; }
                                                    .mz-inst-menu {
                                                        display: none;
                                                        position: absolute;
                                                        left: 0;
                                                        right: 0;
                                                        top: calc(100% + 6px);
                                                        z-index: 1060;
                                                        background: #ffffff;
                                                        border: 1px solid #cbd5e1;
                                                        border-radius: 10px;
                                                        box-shadow: 0 14px 32px rgba(15, 23, 42, 0.16);
                                                        overflow: hidden;
                                                    }
                                                    .mz-inst-picker.is-open .mz-inst-menu { display: block; }
                                                    .mz-inst-search-wrap {
                                                        position: relative;
                                                        padding: 8px 10px;
                                                        background: #f8fafc;
                                                        border-bottom: 1px solid #e2e8f0;
                                                    }
                                                    .mz-inst-search-wrap i {
                                                        position: absolute;
                                                        left: 20px;
                                                        top: 50%;
                                                        transform: translateY(-50%);
                                                        color: #94a3b8;
                                                        font-size: 0.78rem;
                                                        pointer-events: none;
                                                    }
                                                    .mz-inst-search {
                                                        width: 100%;
                                                        padding: 6px 10px 6px 30px;
                                                        font-size: 0.82rem;
                                                        border: 1px solid #cbd5e1;
                                                        border-radius: 6px;
                                                        background: #ffffff;
                                                        color: #0f172a;
                                                        outline: none;
                                                    }
                                                    .mz-inst-search:focus { border-color: #0f172a; }
                                                    .mz-inst-list {
                                                        max-height: 204px;
                                                        overflow-y: auto;
                                                        padding: 4px;
                                                    }
                                                    .mz-inst-option {
                                                        width: 100%;
                                                        border: 0;
                                                        background: transparent;
                                                        display: flex;
                                                        align-items: center;
                                                        gap: 10px;
                                                        padding: 8px 10px;
                                                        border-radius: 7px;
                                                        text-align: left;
                                                        cursor: pointer;
                                                        transition: background 0.12s ease;
                                                    }
                                                    .mz-inst-option:hover { background: #f1f5f9; }
                                                    .mz-inst-option.is-selected { background: #eff6ff; }
                                                    .mz-inst-status {
                                                        font-size: 0.66rem;
                                                        font-weight: 600;
                                                        padding: 2px 7px;
                                                        border-radius: 999px;
                                                        flex-shrink: 0;
                                                    }
                                                    .mz-inst-status.is-approved { background: #ecfdf5; color: #047857; }
                                                    .mz-inst-status.is-pending { background: #fef3c7; color: #b45309; }
                                                    .mz-inst-footer {
                                                        padding: 6px 12px;
                                                        background: #f8fafc;
                                                        border-top: 1px solid #e2e8f0;
                                                        font-size: 0.72rem;
                                                        color: #64748b;
                                                        display: flex;
                                                        align-items: center;
                                                        justify-content: space-between;
                                                    }
                                                    .mz-inst-picker.is-compact .mz-inst-trigger { min-height: 38px; padding: 5px 10px; }
                                                    .mz-inst-picker.is-compact .mz-inst-avatar { width: 24px; height: 24px; font-size: 0.65rem; }
                                                </style>

                                                <div class="rounded-3 my-3" style="border: 1px solid #e2e8f0; background: #ffffff; overflow: visible;">
                                                    <div class="px-3 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2"
                                                        style="background: #0f172a; color: #ffffff; border-radius: 7px 7px 0 0;">
                                                        <div class="d-flex align-items-center gap-2">
                                                            <i class="fas fa-chalkboard-teacher" style="color: #f99f1e;"></i>
                                                            <span class="fw-semibold" style="font-size: 0.9rem;">Course Teaching Team</span>
                                                        </div>
                                                        <span id="primaryShareBadge" class="badge rounded-pill px-3 py-1"
                                                            style="background: rgba(249, 159, 30, 0.16); color: #fbbf24; border: 1px solid rgba(249, 159, 30, 0.35); font-size: 0.75rem; font-weight: 600;">
                                                            Primary Share: <span id="primaryShareValue">{{ $initialPrimaryShare }}</span>%
                                                        </span>
                                                    </div>

                                                    <div class="p-3">
                                                        <div class="row g-3">
                                                            <div class="col-md-6">
                                                                <label class="fw-semibold mb-1 d-block" style="font-size: 0.84rem; color: #0f172a;">
                                                                    Primary Instructor <span class="text-danger">*</span>
                                                                </label>
                                                                <div class="mz-inst-picker" data-picker-type="id" data-approved-only="0" data-allow-clear="0" data-required="1" data-placeholder="Select primary instructor">
                                                                    <input type="hidden" name="instructor_id" id="primaryInstructorInput" value="{{ $selectedPrimary ? $selectedPrimary['id'] : '' }}">
                                                                    <button type="button" class="mz-inst-trigger" onclick="toggleInstructorPicker(this)">
                                                                        <span class="mz-inst-avatar {{ $selectedPrimary ? '' : 'is-empty' }}" data-slot="avatar">
                                                                            {{ $selectedPrimary ? strtoupper(substr($selectedPrimary['name'], 0, 2)) : '?' }}
                                                                        </span>
                                                                        <span class="mz-inst-meta">
                                                                            <span class="mz-inst-name d-block" data-slot="name">{{ $selectedPrimary ? $selectedPrimary['name'] : 'Select primary instructor' }}</span>
                                                                            <span class="mz-inst-email d-block" data-slot="email">{{ $selectedPrimary ? $selectedPrimary['email'] : 'Search registered instructors...' }}</span>
                                                                        </span>
                                                                        <span class="mz-inst-actions">
                                                                            <i class="fas fa-chevron-down mz-inst-chevron"></i>
                                                                        </span>
                                                                    </button>
                                                                    <div class="mz-inst-menu">
                                                                        <div class="mz-inst-search-wrap">
                                                                            <i class="fas fa-search"></i>
                                                                            <input type="text" class="mz-inst-search" placeholder="Search by name or email..." oninput="renderInstructorPickerOptions(this.closest('.mz-inst-picker'), this.value)">
                                                                        </div>
                                                                        <div class="mz-inst-list"></div>
                                                                        <div class="mz-inst-footer"></div>
                                                                    </div>
                                                                </div>
                                                                <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">Lead educator for live classes, Q&amp;A, and reviews.</small>
                                                            </div>

                                                            <div class="col-md-6">
                                                                <label class="fw-semibold mb-1 d-block" style="font-size: 0.84rem; color: #0f172a;">
                                                                    Assistant Instructor <span class="text-muted fw-normal">(Optional)</span>
                                                                </label>
                                                                <div class="mz-inst-picker" data-picker-type="id" data-approved-only="0" data-allow-clear="1" data-required="0" data-placeholder="None (Optional)">
                                                                    <input type="hidden" name="assistant_instructor_id" id="assistantInstructorInput" value="{{ $selectedAssistant ? $selectedAssistant['id'] : '' }}">
                                                                    <button type="button" class="mz-inst-trigger" onclick="toggleInstructorPicker(this)">
                                                                        <span class="mz-inst-avatar {{ $selectedAssistant ? '' : 'is-empty' }}" data-slot="avatar">
                                                                            {{ $selectedAssistant ? strtoupper(substr($selectedAssistant['name'], 0, 2)) : '—' }}
                                                                        </span>
                                                                        <span class="mz-inst-meta">
                                                                            <span class="mz-inst-name d-block" data-slot="name">{{ $selectedAssistant ? $selectedAssistant['name'] : 'None (Optional)' }}</span>
                                                                            <span class="mz-inst-email d-block" data-slot="email">{{ $selectedAssistant ? $selectedAssistant['email'] : 'Click to assign a support tutor' }}</span>
                                                                        </span>
                                                                        <span class="mz-inst-actions">
                                                                            <span class="mz-inst-clear {{ $selectedAssistant ? '' : 'd-none' }}" data-slot="clear" title="Clear selection" onclick="event.stopPropagation(); clearInstructorPicker(this.closest('.mz-inst-picker'))">
                                                                                <i class="fas fa-times"></i>
                                                                            </span>
                                                                            <i class="fas fa-chevron-down mz-inst-chevron"></i>
                                                                        </span>
                                                                    </button>
                                                                    <div class="mz-inst-menu">
                                                                        <div class="mz-inst-search-wrap">
                                                                            <i class="fas fa-search"></i>
                                                                            <input type="text" class="mz-inst-search" placeholder="Search by name or email..." oninput="renderInstructorPickerOptions(this.closest('.mz-inst-picker'), this.value)">
                                                                        </div>
                                                                        <div class="mz-inst-list"></div>
                                                                        <div class="mz-inst-footer"></div>
                                                                    </div>
                                                                </div>
                                                                <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">Optional support tutor for discussions and live sessions.</small>
                                                            </div>
                                                        </div>

                                                        <div class="pt-3 mt-3" style="border-top: 1px dashed #cbd5e1;">
                                                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                                                <div>
                                                                    <strong class="d-inline-flex align-items-center gap-1" style="font-size: 0.84rem; color: #0f172a;">
                                                                        <i class="fas fa-users" style="color: #475569;"></i>
                                                                        Co-Instructors &amp; Revenue Share
                                                                    </strong>
                                                                    <small class="text-muted d-block" style="font-size: 0.74rem;">
                                                                        Optional approved co-instructors share instructor earnings; “Can edit” permits curriculum &amp; live class updates only (never pricing or deletion).
                                                                    </small>
                                                                </div>
                                                                @if(!empty($canManagePricingAndTeam))
                                                                    <button type="button" class="btn btn-sm px-3 py-1 fw-semibold"
                                                                        style="background: #0f172a; color: #ffffff; border-radius: 6px; font-size: 0.78rem;"
                                                                        onclick="addCoInstructorRow()">
                                                                        <i class="fas fa-plus me-1"></i>Add Co-Instructor
                                                                    </button>
                                                                @endif
                                                            </div>

                                                            <div id="coInstructorsEmpty" class="text-muted text-center py-2 px-3 rounded-2 {{ count($existingCos) > 0 ? 'd-none' : '' }}"
                                                                style="background: #f8fafc; border: 1px dashed #cbd5e1; font-size: 0.78rem;">
                                                                No co-instructors assigned — Primary Instructor retains <strong>100%</strong> of instructor earnings.
                                                            </div>

                                                            <div id="coInstructorsHeader" class="row g-2 mb-1 px-1 text-uppercase fw-semibold text-muted {{ count($existingCos) === 0 ? 'd-none' : '' }}" style="font-size: 0.68rem; letter-spacing: 0.4px;">
                                                                <div class="col-md-6">Approved Instructor</div>
                                                                <div class="col-md-2">Share (%)</div>
                                                                <div class="col-md-3">Access</div>
                                                                <div class="col-md-1"></div>
                                                            </div>

                                                            <div id="coInstructorsList">
                                                                @foreach($existingCos as $idx => $co)
                                                                    @php
                                                                        $coEmail = (string) ($co['email'] ?? '');
                                                                        $matchedCo = $allInstructorsPayload->first(fn ($i) => strtolower($i['email']) === strtolower($coEmail));
                                                                        $coDisplayName = $matchedCo ? $matchedCo['name'] : ($coEmail !== '' ? $coEmail : 'Select approved instructor');
                                                                        $coDisplaySub = $matchedCo ? $matchedCo['email'] : ($coEmail !== '' ? 'Approved co-instructor' : 'Search by name or email...');
                                                                    @endphp
                                                                    <div class="row g-2 align-items-center mb-2 co-instructor-row p-2 rounded-2" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                                                        <div class="col-md-6">
                                                                            <div class="mz-inst-picker is-compact" data-picker-type="email" data-approved-only="1" data-allow-clear="1" data-required="0" data-placeholder="Select approved instructor">
                                                                                <input type="hidden" name="co_instructors[{{ $idx }}][email]" value="{{ $coEmail }}">
                                                                                <button type="button" class="mz-inst-trigger {{ empty($canManagePricingAndTeam) ? 'is-disabled' : '' }}" {{ empty($canManagePricingAndTeam) ? 'disabled' : '' }} onclick="toggleInstructorPicker(this)">
                                                                                    <span class="mz-inst-avatar {{ $coEmail !== '' ? '' : 'is-empty' }}" data-slot="avatar">
                                                                                        {{ $coEmail !== '' ? strtoupper(substr($coDisplayName, 0, 2)) : '+' }}
                                                                                    </span>
                                                                                    <span class="mz-inst-meta">
                                                                                        <span class="mz-inst-name d-block" data-slot="name">{{ $coDisplayName }}</span>
                                                                                        <span class="mz-inst-email d-block" data-slot="email">{{ $coDisplaySub }}</span>
                                                                                    </span>
                                                                                    <span class="mz-inst-actions">
                                                                                        <i class="fas fa-chevron-down mz-inst-chevron"></i>
                                                                                    </span>
                                                                                </button>
                                                                                <div class="mz-inst-menu">
                                                                                    <div class="mz-inst-search-wrap">
                                                                                        <i class="fas fa-search"></i>
                                                                                        <input type="text" class="mz-inst-search" placeholder="Search approved instructor..." oninput="renderInstructorPickerOptions(this.closest('.mz-inst-picker'), this.value)">
                                                                                    </div>
                                                                                    <div class="mz-inst-list"></div>
                                                                                    <div class="mz-inst-footer"></div>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                        <div class="col-md-2">
                                                                            <div class="input-group input-group-sm">
                                                                                <input type="number" name="co_instructors[{{ $idx }}][revenue_share]" class="form-control co-share-input" min="0" max="100" step="0.5" value="{{ $co['revenue_share'] ?? 0 }}" oninput="updatePrimaryShareDisplay()" {{ empty($canManagePricingAndTeam) ? 'readonly' : '' }}>
                                                                                <span class="input-group-text">%</span>
                                                                            </div>
                                                                        </div>
                                                                        <div class="col-md-3">
                                                                            <label class="form-check-label small d-flex align-items-center gap-2 mb-0" style="font-size: 0.78rem; color: #334155;">
                                                                                <input type="checkbox" name="co_instructors[{{ $idx }}][can_edit]" value="1" class="form-check-input mt-0" {{ !empty($co['can_edit']) ? 'checked' : '' }} {{ empty($canManagePricingAndTeam) ? 'disabled' : '' }}>
                                                                                Can edit
                                                                            </label>
                                                                        </div>
                                                                        @if(!empty($canManagePricingAndTeam))
                                                                            <div class="col-md-1 text-end">
                                                                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" title="Remove co-instructor" onclick="removeCoInstructorRow(this)">
                                                                                    <i class="fas fa-times"></i>
                                                                                </button>
                                                                            </div>
                                                                        @endif
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="step-right">
                                    <!-- Visibility -->
                                    <div class="form-group">
                                        <label>Visibility</label>
                                        <select name="visibility" class="form-control">
                                            <option value="public"
                                                @isset($course){{ old('visibility', $course->visibility) === 'public' ? 'selected' : '' }}@else{{ old('visibility', 'public') === 'public' ? 'selected' : '' }}@endisset>
                                                Public
                                            </option>
                                            <option value="private"
                                                @isset($course){{ old('visibility', $course->visibility) === 'private' ? 'selected' : '' }}@else{{ old('visibility', 'public') === 'private' ? 'selected' : '' }}@endisset>
                                                Private</option>
                                            <option value="draft"
                                                @isset($course){{ old('visibility', $course->visibility) === 'draft' ? 'selected' : '' }}@else{{ old('visibility', 'public') === 'draft' ? 'selected' : '' }}@endisset>
                                                Draft</option>
                                        </select>
                                    </div>

                                    <!-- Schedule -->
                                    <div class="form-group">
                                        <label class="custom-control custom-control--checkbox">
                                            <input type="checkbox" name="schedule_enabled" id="schedule_enabled"
                                                @isset($course){{ old('schedule_enabled', $course->schedule_enabled) ? 'checked' : '' }}@else{{ old('schedule_enabled') ? 'checked' : '' }}@endisset>
                                            <span class="control-indicator"></span>
                                            <span class="control-label">Schedule</span>
                                        </label>
                                        @php
                                            $scheduleDisplayStyle = 'none';
                                            $scheduleDateValue = old('schedule_date', '');
                                            if (isset($course)) {
                                                $scheduleEnabled = old('schedule_enabled', $course->schedule_enabled);
                                                $scheduleDisplayStyle = $scheduleEnabled ? 'block' : 'none';
                                                if ($course->schedule_date) {
                                                    $scheduleDateValue = old(
                                                        'schedule_date',
                                                        $course->schedule_date->format('Y-m-d\TH:i'),
                                                    );
                                                }
                                            } else {
                                                $scheduleEnabled = old('schedule_enabled', false);
                                                $scheduleDisplayStyle = $scheduleEnabled ? 'block' : 'none';
                                            }
                                        @endphp
                                        <div id="schedule-date-picker"
                                            style="display: {{ $scheduleDisplayStyle }}; margin-top: 12px;">
                                            <label
                                                style="font-size: 14px; font-weight: 600; color: var(--header); margin-bottom: 8px; display: block;">Select
                                                Date & Time</label>
                                            <input type="datetime-local" name="schedule_date" id="schedule_date"
                                                class="form-control" style="width: 100%;" value="{{ $scheduleDateValue }}">
                                        </div>
                                    </div>

                                    <!-- Featured Image -->
                                    <div class="form-group">
                                        <label>
                                            Featured Image
                                        </label>
                                        <div class="image-upload-area">
                                            <input type="file" name="featured_image" id="featuredImage" accept="image/*"
                                                style="display: none;">
                                            <div class="image-preview" id="featuredImagePreview">
                                                <i class="fas fa-image"></i>
                                                <span>Click to upload</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Intro Video -->
                                    <div class="form-group">
                                        <label>Intro Video</label>
                                        <div class="video-upload-area">
                                            <input type="file" name="intro_video" id="introVideo" accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov,.m4v,.mkv"
                                                style="display: none;">
                                            <input type="hidden" name="intro_media_asset_id" id="introMediaAssetId"
                                                value="{{ old('intro_media_asset_id', isset($course) ? $course->intro_media_asset_id : '') }}">
                                            <div class="video-preview" id="introVideoPreview">
                                                <i class="fas fa-video"></i>
                                                <span>Click to upload intro video</span>
                                                <small class="text-muted">MP4, MOV, WEBM (Max 2GB)</small>
                                            </div>
                                            <div id="introVideoUploadProgress" class="mt-2" style="display: none;">
                                                <div class="progress" style="height: 8px;">
                                                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar" style="width: 0%;"></div>
                                                </div>
                                                <small class="text-muted d-block mt-1 intro-upload-status">Uploading...</small>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Pricing Model -->
                                    <div class="form-group">
                                        <label>Pricing Model</label>
                                        <div class="pricing-options">
                                            <label class="custom-control custom-control--radio">
                                                <input type="radio" name="pricing_model" value="free"
                                                    @isset($course){{ old('pricing_model', $course->pricing_model) === 'free' ? 'checked' : '' }}@else{{ old('pricing_model', 'free') === 'free' ? 'checked' : '' }}@endisset>
                                                <span class="control-indicator"></span>
                                                <span class="control-label">Free</span>
                                            </label>
                                            <label class="custom-control custom-control--radio">
                                                <input type="radio" name="pricing_model" value="paid"
                                                    @isset($course){{ old('pricing_model', $course->pricing_model) === 'paid' ? 'checked' : '' }}@else{{ old('pricing_model') === 'paid' ? 'checked' : '' }}@endisset>
                                                <span class="control-indicator"></span>
                                                <span class="control-label">Paid</span>
                                            </label>
                                        </div>
                                        @php
                                            $selectedPriceCurrency = normalize_currency_code(
                                                old('price_currency', isset($course) ? $course->getPriceCurrencyCode() : currency_code()),
                                                base_currency_code()
                                            );
                                            if (! in_array($selectedPriceCurrency, ['TZS', 'USD'], true)) {
                                                $selectedPriceCurrency = 'TZS';
                                            }
                                            $usdToTzsRate = usd_to_tzs_rate();
                                        @endphp
                                        <div class="pricing-fields" id="pricingFields" data-exchange-rate="{{ $usdToTzsRate }}"
                                            style="display: @isset($course){{ old('pricing_model', $course->pricing_model) === 'paid' ? 'block' : 'none' }}@else{{ old('pricing_model') === 'paid' ? 'block' : 'none' }}@endisset;">
                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 p-2 rounded border bg-light">
                                                <div class="d-flex align-items-center gap-3 flex-wrap">
                                                    <span class="font-weight-bold text-dark" style="font-size: 13px;">
                                                        <i class="fas fa-coins mr-1 text-primary"></i> Price Currency:
                                                    </span>
                                                    <label class="mb-0 d-inline-flex align-items-center" style="cursor: pointer; gap: 6px; font-size: 13px; font-weight: 600;">
                                                        <input type="radio" name="price_currency" value="TZS" {{ $selectedPriceCurrency === 'TZS' ? 'checked' : '' }}>
                                                        <span>TSH (TZS)</span>
                                                    </label>
                                                    <label class="mb-0 d-inline-flex align-items-center" style="cursor: pointer; gap: 6px; font-size: 13px; font-weight: 600;">
                                                        <input type="radio" name="price_currency" value="USD" {{ $selectedPriceCurrency === 'USD' ? 'checked' : '' }}>
                                                        <span>USD ($)</span>
                                                    </label>
                                                </div>
                                                <small class="text-muted">
                                                    Exchange rate: <strong>1 USD = {{ number_format($usdToTzsRate, 0) }} TZS</strong>
                                                </small>
                                            </div>
                                            <div class="form-row">
                                                <div class="form-group">
                                                    <label>Regular Price</label>
                                                    <div class="price-input-wrapper">
                                                        <span class="currency maarifazone-price-currency-symbol">{{ $selectedPriceCurrency === 'USD' ? '$' : 'TZS' }}</span>
                                                        <input type="number" name="regular_price" id="regularPriceInput" class="form-control"
                                                            step="0.01" min="0" placeholder="0.00"
                                                            value="@isset($course){{ old('regular_price', $course->regular_price) }}@else{{ old('regular_price') }}@endisset">
                                                    </div>
                                                </div>
                                                <div class="form-group">
                                                    <label>Sale Price</label>
                                                    <div class="price-input-wrapper">
                                                        <span class="currency maarifazone-price-currency-symbol">{{ $selectedPriceCurrency === 'USD' ? '$' : 'TZS' }}</span>
                                                        <input type="number" name="sale_price" id="salePriceInput" class="form-control"
                                                            step="0.01" min="0" placeholder="0.00"
                                                            value="@isset($course){{ old('sale_price', $course->sale_price) }}@else{{ old('sale_price') }}@endisset">
                                                    </div>
                                                </div>
                                            </div>
                                            <div id="maarifazone-price-conversion-preview" class="small text-muted mt-1"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Step 2: Curriculum -->
                        <div class="builder-step" data-step="2">
                            <div class="step-header">
                                <i class="fas fa-arrow-left" onclick="changeStep(1)"
                                    style="cursor: pointer; margin-right: 10px;"></i>
                                <h3>Curriculum</h3>
                            </div>

                            <div class="alert alert-light border d-flex align-items-center gap-2 py-2 px-3 mb-3 text-muted small" style="border-radius: 8px;">
                                <i class="fas fa-info-circle text-primary fs-6"></i>
                                <div>
                                    <strong>Modular Online Curriculum:</strong> Add video lectures, reading notes, PDF documents, PowerPoint slide decks, and downloadable materials. Topics and lessons unlock immediately once a scholar enrolls or pays for a specific topic or the full course.
                                </div>
                            </div>

                            <div class="curriculum-container" id="curriculumContainer">
                                <!-- Topics will be added here dynamically -->
                            </div>

                            <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mt-3">
                                <button type="button" class="btn-add-topic" onclick="addTopic()">
                                    <i class="fas fa-plus"></i>
                                    Add Topic
                                </button>
                                <span class="text-muted small">
                                    <i class="fas fa-shield-alt text-success me-1"></i>
                                    All videos, PDFs, slides, and materials are securely hosted &amp; streamed natively by Maarifazone.
                                </span>
                            </div>
                        </div>

                        <!-- Step 3: Additional -->
                        <div class="builder-step" data-step="3">
                            <div class="step-header">
                                <i class="fas fa-arrow-left" onclick="changeStep(2)"
                                    style="cursor: pointer; margin-right: 10px;"></i>
                                <h3>Additional Settings</h3>
                            </div>

                            <div class="additional-settings">
                                <div class="form-group">
                                    <label>Course Tags</label>
                                    <input type="text" name="tags" id="course_tags_input" class="form-control"
                                        placeholder="Enter tags separated by commas"
                                        value="@isset($course){{ old('tags', $course->tags) }}@else{{ old('tags') }}@endisset">
                                    <small class="form-hint">Separate tags with commas</small>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label>SEO Title</label>
                                        <input type="text" name="seo_title" id="seo_title_input" class="form-control"
                                            value="{{ old('seo_title', $course->seo_title ?? '') }}" placeholder="Search engine title">
                                    </div>
                                    <div class="form-group">
                                        <label>SEO Tags</label>
                                        <input type="text" name="seo_tags" id="seo_tags_input" class="form-control"
                                            value="{{ old('seo_tags', $course->seo_tags ?? '') }}" placeholder="keyword1, keyword2">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>SEO Description</label>
                                    <textarea name="seo_description" id="seo_description_input" class="form-control" rows="2" placeholder="Concise search meta description">{{ old('seo_description', $course->seo_description ?? '') }}</textarea>
                                </div>

                                <div class="form-group border rounded p-3 bg-light">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="mb-0"><i class="fas fa-question-circle me-1 text-primary"></i>Course FAQs</label>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="addFaqRow()">
                                            <i class="fas fa-plus me-1"></i>Add FAQ
                                        </button>
                                    </div>
                                    <div id="courseFaqsList">
                                        @php $existingFaqs = old('faqs', $courseDataArray['faqs'] ?? []); @endphp
                                        @foreach($existingFaqs as $fIdx => $faq)
                                            <div class="border rounded bg-white p-2 mb-2 faq-row">
                                                <div class="d-flex justify-content-between gap-2 mb-1">
                                                    <input type="text" name="faqs[{{ $fIdx }}][question]" class="form-control form-control-sm" placeholder="Question" value="{{ $faq['question'] ?? '' }}">
                                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="this.closest('.faq-row').remove()"><i class="fas fa-times"></i></button>
                                                </div>
                                                <textarea name="faqs[{{ $fIdx }}][answer]" class="form-control form-control-sm" rows="2" placeholder="Answer">{{ $faq['answer'] ?? '' }}</textarea>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Course Category</label>
                                    <select name="course_category_id" id="course_category_id" class="form-control">
                                        <option value="">Select Category</option>
                                        @foreach ($categoryOptions as $option)
                                            <option value="{{ $option->id }}"
                                                {{ (string) $selectedCategoryId === (string) $option->id ? 'selected' : '' }}>
                                                @if ($option->parent)
                                                    &nbsp;&nbsp;&rdsh; {{ $option->parent->name }} &rsaquo; {{ $option->name }}
                                                @else
                                                    {{ $option->name }}
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    @if ($selectedCategoryLabel && !$selectedCategoryId)
                                        <small class="text-muted d-block mt-1">Current:
                                            {{ $selectedCategoryLabel }}</small>
                                    @endif
                                    @if ($categoryOptions->isEmpty())
                                        <small class="text-muted d-block mt-1">No categories available yet. Please contact
                                            the administrator.</small>
                                    @endif
                                    <input type="hidden" name="category_label" id="category_label"
                                        value="{{ $selectedCategoryLabel }}">
                                </div>

                                <div class="form-group">
                                    <label>Course Language</label>
                                    <select name="course_language_id" id="course_language_id" class="form-control">
                                        <option value="">Select Language</option>
                                        @foreach ($languageOptions as $option)
                                            <option value="{{ $option->id }}"
                                                {{ (string) $selectedLanguageId === (string) $option->id ? 'selected' : '' }}>
                                                {{ $option->name }}@if ($option->native_name)
                                                    ({{ $option->native_name }})
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    @if ($selectedLanguageLabel && !$selectedLanguageId)
                                        <small class="text-muted d-block mt-1">Current:
                                            {{ $selectedLanguageLabel }}</small>
                                    @endif
                                    @if ($languageOptions->isEmpty())
                                        <small class="text-muted d-block mt-1">No languages available yet. Please contact
                                            the administrator.</small>
                                    @endif
                                    <input type="hidden" name="language_label" id="language_label"
                                        value="{{ $selectedLanguageLabel }}">
                                </div>

                                <div class="form-group">
                                    <label>Course Requirements</label>
                                    <textarea name="requirements" class="form-control" rows="4"
                                        placeholder="List any prerequisites or requirements...">
                            @isset($course)
                            {{ old('requirements', $course->requirements) }}@else{{ old('requirements') }}
                            @endisset
                            </textarea>
                                </div>

                                <div class="form-group">
                                    <label>Learning Objectives</label>
                                    <textarea name="objectives" class="form-control" rows="4"
                                        placeholder="What will students learn?">
                            @isset($course)
                            {{ old('objectives', $course->objectives) }}@else{{ old('objectives') }}
                            @endisset
                            </textarea>
                                    <small class="form-hint">Separate objectives with new lines</small>
                                </div>
                            </div>
                        </div>

                        <!-- Navigation Buttons -->
                        <div class="builder-navigation">
                            <button type="button" class="btn-nav btn-prev" onclick="previousStep()" style="display: none;">
                                <i class="fas fa-chevron-left"></i>
                                Previous
                            </button>
                            <button type="button" class="btn-nav btn-next" onclick="nextStep()">
                                Next
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    @push('styles')
        @if(!empty($isAdminBuilder))
            <link rel="stylesheet" href="{{ asset('assets/front/css/instructor/style.css') }}?v={{ file_exists(public_path('assets/front/css/instructor/style.css')) ? filemtime(public_path('assets/front/css/instructor/style.css')) : time() }}">
            <style>
                /* Admin Bootstrap 4 + Stisla native card styling & crisp CRUD icons */
                .section-bg { background: transparent; padding: 0; }
                .course-builder-layout { padding: 0; margin: 0; }
                .course-builder-main { width: 100%; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px 22px; box-shadow: 0 2px 8px rgba(15,23,42,0.04); }
                .course-builder-header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid #e2e8f0; }
                .gap-2 { gap: 0.5rem !important; }
                .me-1 { margin-right: 0.25rem !important; }
                .ms-1 { margin-left: 0.25rem !important; }
                .btn-close { background: transparent; border: 0; font-size: 1.25rem; line-height: 1; opacity: .6; cursor: pointer; }
                .btn-close::before { content: "\00d7"; }
                .form-select { display: block; width: 100%; height: calc(1.5em + .75rem + 2px); padding: .375rem .75rem; font-size: .875rem; color: #495057; background-color: #fff; border: 1px solid #ced4da; border-radius: .25rem; }
                .form-select-sm { height: calc(1.5em + .5rem + 2px); padding: .25rem .5rem; font-size: .8125rem; }

                /* Unified Create Course with AI native card */
                .mz-ai-unified-card { border: 1px solid #cbd5e1; border-radius: 10px; background: #ffffff; box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05); }
                .mz-ai-unified-card > .card-header { background: #f8fafc; border-bottom: 1px solid #e2e8f0; border-radius: 10px 10px 0 0; min-height: auto; }
                .mz-ai-icon-badge { width: 32px; height: 32px; border-radius: 8px; background: #eff6ff; color: #2563eb; display: inline-flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
                .mz-ai-mode-pills { display: flex; flex-wrap: wrap; gap: 6px; }
                .mz-ai-pill { border: 1px solid #cbd5e1; background: #ffffff; color: #334155; font-size: 12px; font-weight: 600; padding: 5px 11px; border-radius: 999px; cursor: pointer; transition: all 0.15s ease; display: inline-flex; align-items: center; }
                .mz-ai-pill:hover { border-color: #2563eb; color: #1d4ed8; background: #eff6ff; }
                .mz-ai-pill.is-active { background: #0f172a; border-color: #0f172a; color: #ffffff; }
                .mz-ai-preview-box { border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; padding: 12px 14px; font-size: 13px; color: #1e293b; max-height: 280px; overflow-y: auto; }

                /* Clean, crisp, always-visible CUD buttons for Topics & Lessons */
                .topic-card { border: 1px solid #cbd5e1 !important; border-radius: 10px !important; background: #ffffff !important; box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04); margin-bottom: 14px; }
                .topic-header { background: #f8fafc !important; border-bottom: 1px solid #e2e8f0; border-radius: 10px 10px 0 0; padding: 10px 14px !important; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
                .topic-drag-handle { color: #64748b; padding: 4px 6px; border-radius: 6px; cursor: move; display: inline-flex; align-items: center; justify-content: center; }
                .topic-drag-handle:hover { background: #e2e8f0; color: #0f172a; }
                .topic-actions, .content-item-actions { display: inline-flex !important; align-items: center; gap: 6px !important; flex-shrink: 0; }
                .topic-action-btn, .lesson-cud-btn {
                    display: inline-flex !important;
                    align-items: center !important;
                    justify-content: center !important;
                    gap: 5px !important;
                    padding: 5px 10px !important;
                    font-size: 12px !important;
                    font-weight: 600 !important;
                    line-height: 1.2 !important;
                    border-radius: 6px !important;
                    border: 1px solid #cbd5e1 !important;
                    background: #ffffff !important;
                    color: #334155 !important;
                    cursor: pointer !important;
                    transition: all 0.15s ease !important;
                    white-space: nowrap !important;
                }
                .topic-action-btn i, .lesson-cud-btn i { font-size: 12px !important; display: inline-block !important; opacity: 1 !important; }
                .topic-action-btn.btn-copy:hover, .lesson-cud-btn.btn-edit:hover { background: #eff6ff !important; border-color: #3b82f6 !important; color: #1d4ed8 !important; }
                .lesson-cud-btn.btn-edit.is-expanded { background: #eff6ff !important; border-color: #93c5fd !important; color: #1d4ed8 !important; }
                .topic-action-btn.btn-delete, .lesson-cud-btn.btn-delete { border-color: #fecaca !important; color: #dc2626 !important; background: #fff5f5 !important; }
                .topic-action-btn.btn-delete:hover, .lesson-cud-btn.btn-delete:hover { background: #dc2626 !important; border-color: #dc2626 !important; color: #ffffff !important; }
                .topic-action-btn.btn-toggle:hover { background: #0f172a !important; border-color: #0f172a !important; color: #ffffff !important; }
                .mz-cud-icon-btn { width: 30px; height: 30px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 6px; }
            </style>
        @endif
        <style>
            .rich-editor-wrapper {
                position: relative;
            }

            .rich-editor-loading-overlay {
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(229, 70, 192, 0.15);
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                z-index: 10;
                backdrop-filter: blur(2px);
                border-radius: 8px;
            }

            .ai-spinner {
                width: 40px;
                height: 40px;
                border: 4px solid #f3f3f3;
                border-top: 4px solid #e0860a;
                /* Using the theme secondary color */
                border-radius: 50%;
                animation: spin 1s linear infinite;
                margin-bottom: 15px;
            }

            @keyframes spin {
                0% {
                    transform: rotate(0deg);
                }

                100% {
                    transform: rotate(360deg);
                }
            }

            .ai-loading-text {
                color: #333;
                font-weight: 500;
                font-size: 14px;
                animation: pulse 1.5s infinite;
            }

            @keyframes pulse {
                0% {
                    opacity: 0.6;
                }

                50% {
                    opacity: 1;
                }

                100% {
                    opacity: 0.6;
                }
            }
        </style>
    @endpush

    @push('scripts')
        <script src="{{ asset('assets/front/js/quill.js') }}"></script>
        <link href="{{ asset('assets/front/css/quill.snow.css') }}" rel="stylesheet">
        <script src="{{ asset('assets/front/js/sortable.min.js') }}"></script>
        @isset($courseDataArray)
            <script>
                const courseData = {!! json_encode($courseDataArray) !!};
            </script>
        @endisset
        <script src="{{ asset('assets/front/js/instructor/course-builder.js') }}?v={{ file_exists(public_path('assets/front/js/instructor/course-builder.js')) ? filemtime(public_path('assets/front/js/instructor/course-builder.js')) : time() }}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const categorySelect = document.getElementById('course_category_id');
                const categoryLabel = document.getElementById('category_label');
                const languageSelect = document.getElementById('course_language_id');
                const languageLabel = document.getElementById('language_label');

                if (categorySelect && categoryLabel) {
                    categorySelect.addEventListener('change', function () {
                        const selected = this.selectedOptions[0];
                        categoryLabel.value = selected ? selected.text.trim() : '';
                    });
                }

                if (languageSelect && languageLabel) {
                    languageSelect.addEventListener('change', function () {
                        const selected = this.selectedOptions[0];
                        languageLabel.value = selected ? selected.text.trim() : '';
                    });
                }

                // Collect rich live course context so Wolinet AI understands the title, domain & language
                window.getBuilderCourseAiContext = function () {
                    const title = (document.querySelector('input[name="title"]')?.value || '').trim();
                    const catSel = document.getElementById('course_category_id');
                    const catRaw = catSel && catSel.selectedIndex > 0 ? catSel.options[catSel.selectedIndex].text.trim() : '';
                    let category = catRaw;
                    let subcategory = '';
                    if (catRaw.includes('›')) {
                        const parts = catRaw.replace(/^[\s↳]+/, '').split('›').map(s => s.trim());
                        category = parts[0] || '';
                        subcategory = parts[1] || '';
                    }
                    const langSel = document.getElementById('course_language_id');
                    const language = langSel && langSel.selectedIndex > 0 ? langSel.options[langSel.selectedIndex].text.trim() : '';
                    const difficulty = (document.querySelector('select[name="difficulty"]')?.value || '').trim();
                    const existingDescription = window.quillEditor
                        ? (window.quillEditor.root.innerText || '').trim()
                        : (document.querySelector('textarea[name="description"]')?.value || '').trim();
                    const topicTitles = (typeof topics !== 'undefined' && Array.isArray(topics))
                        ? topics.map(t => (t && t.title ? String(t.title).trim() : '')).filter(Boolean)
                        : [];

                    return { title, category, subcategory, language, difficulty, existingDescription, topics: topicTitles };
                };

                // AI Description Generation (title-aware, domain-specific)
                const generateBtn = document.getElementById('generateDescriptionBtn');
                if (generateBtn) {
                    generateBtn.addEventListener('click', function () {
                        const ctx = window.getBuilderCourseAiContext();
                        const titleInput = document.querySelector('input[name="title"]');

                        if (!ctx.title) {
                            alert('Please enter a course title first so AI understands your course topic.');
                            titleInput?.focus();
                            return;
                        }

                        const originalText = generateBtn.innerHTML;
                        generateBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Analyzing title...';
                        generateBtn.disabled = true;

                        const editorWrapper = document.querySelector('.rich-editor-wrapper');
                        let overlay = editorWrapper.querySelector('.rich-editor-loading-overlay');
                        if (!overlay) {
                            overlay = document.createElement('div');
                            overlay.className = 'rich-editor-loading-overlay';
                            overlay.innerHTML = `
                                <div class="ai-spinner"></div>
                                <div class="ai-loading-text">Writing a unique description for this course...</div>
                            `;
                            editorWrapper.appendChild(overlay);
                        }
                        overlay.style.display = 'flex';

                        fetch('{{ parse_url(route('admin.courses.generate-description'), PHP_URL_PATH) ?: route('admin.courses.generate-description') }}', {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                title: ctx.title,
                                category: ctx.category || null,
                                subcategory: ctx.subcategory || null,
                                language: ctx.language || null,
                                difficulty: ctx.difficulty || null,
                                existing_description: ctx.existingDescription || null,
                                topics: ctx.topics
                            })
                        })
                            .then(async response => {
                                const data = await response.json().catch(() => ({}));
                                if (!response.ok || !data.success) {
                                    throw new Error(data.message || 'Failed to generate description.');
                                }
                                return data;
                            })
                            .then(data => {
                                if (window.quillEditor) {
                                    window.quillEditor.setText('');
                                    window.quillEditor.clipboard.dangerouslyPasteHTML(data.description);
                                } else {
                                    const quill = document.querySelector('.ql-editor');
                                    if (quill) {
                                        quill.innerHTML = data.description;
                                    }
                                }

                                const textarea = document.querySelector('textarea[name="description"]');
                                if (textarea) {
                                    textarea.value = data.description;
                                }
                                if (typeof mzScheduleDraftSave === 'function') {
                                    mzScheduleDraftSave();
                                }
                            })
                            .catch(error => {
                                console.error('AI description error:', error);
                                alert(error.message || 'An error occurred while generating the description.');
                            })
                            .finally(() => {
                                generateBtn.innerHTML = originalText;
                                generateBtn.disabled = false;
                                if (overlay) {
                                    overlay.style.display = 'none';
                                }
                            });
                    });
                }
            });

            window.courseBuilderRoutes = {
                aiBuilder: "{{ parse_url(route('admin.courses.ai-builder'), PHP_URL_PATH) ?: route('admin.courses.ai-builder') }}",
                aiStudio: "{{ parse_url(route('admin.courses.ai-studio'), PHP_URL_PATH) ?: route('admin.courses.ai-studio') }}",
                loginUrl: "{{ parse_url(route('login'), PHP_URL_PATH) ?: '/login' }}",
                media: {
                    keepalive: "{{ parse_url(route('media.upload.keepalive'), PHP_URL_PATH) ?: '/admin/media/session-keepalive' }}",
                    init: "{{ parse_url(route('media.upload.init'), PHP_URL_PATH) ?: route('media.upload.init') }}",
                    chunk: "{{ parse_url(route('media.upload.chunk'), PHP_URL_PATH) ?: route('media.upload.chunk') }}",
                    complete: "{{ parse_url(route('media.upload.complete'), PHP_URL_PATH) ?: route('media.upload.complete') }}",
                    statusBase: "{{ parse_url(url('/admin/media'), PHP_URL_PATH) ?: '/admin/media' }}",
                    chunkSize: {{ (int) config('media.chunk_size_bytes', 1536 * 1024) }},
                    courseId: {{ isset($course) ? (int) $course->id : 'null' }}
                },
                csrf: "{{ csrf_token() }}"
            };

            function openBuilderModal(id) {
                const el = document.getElementById(id);
                if (!el) return;
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    bootstrap.Modal.getOrCreateInstance(el).show();
                } else if (window.jQuery && typeof jQuery(el).modal === 'function') {
                    jQuery(el).modal('show');
                }
            }

            function closeBuilderModal(id) {
                const el = document.getElementById(id);
                if (!el) return;
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    bootstrap.Modal.getInstance(el)?.hide();
                } else if (window.jQuery && typeof jQuery(el).modal === 'function') {
                    jQuery(el).modal('hide');
                }
            }

            const MZ_INSTRUCTORS = @json($allInstructorsPayload);
            const MZ_DEFAULT_VISIBLE_INSTRUCTORS = 3;

            function mzEscapeHtml(str) {
                return String(str ?? '').replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
            }

            function mzInitials(name) {
                const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
                if (parts.length === 0) return '?';
                if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
                return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
            }

            function closeAllInstructorPickers(exceptPicker = null) {
                document.querySelectorAll('.mz-inst-picker.is-open').forEach((p) => {
                    if (p !== exceptPicker) p.classList.remove('is-open');
                });
            }

            function toggleInstructorPicker(triggerBtn) {
                if (triggerBtn.disabled || triggerBtn.classList.contains('is-disabled')) return;
                const picker = triggerBtn.closest('.mz-inst-picker');
                if (!picker) return;
                const willOpen = !picker.classList.contains('is-open');
                closeAllInstructorPickers(willOpen ? picker : null);
                if (willOpen) {
                    picker.classList.add('is-open');
                    const searchInput = picker.querySelector('.mz-inst-search');
                    if (searchInput) {
                        searchInput.value = '';
                        renderInstructorPickerOptions(picker, '');
                        setTimeout(() => searchInput.focus(), 20);
                    } else {
                        renderInstructorPickerOptions(picker, '');
                    }
                }
            }

            function renderInstructorPickerOptions(picker, rawQuery = '') {
                const listEl = picker.querySelector('.mz-inst-list');
                const footerEl = picker.querySelector('.mz-inst-footer');
                const hiddenInput = picker.querySelector('input[type="hidden"]');
                if (!listEl || !hiddenInput) return;

                const type = picker.dataset.pickerType || 'id';
                const approvedOnly = picker.dataset.approvedOnly === '1';
                const allowClear = picker.dataset.allowClear === '1';
                const currentVal = String(hiddenInput.value || '').toLowerCase();
                const query = String(rawQuery || '').trim().toLowerCase();

                const pool = approvedOnly ? MZ_INSTRUCTORS.filter((i) => i.approved) : MZ_INSTRUCTORS;
                let filtered = query === ''
                    ? pool
                    : pool.filter((i) =>
                        i.name.toLowerCase().includes(query) ||
                        i.email.toLowerCase().includes(query)
                    );

                let visible = filtered;
                if (query === '' && filtered.length > MZ_DEFAULT_VISIBLE_INSTRUCTORS) {
                    const selectedItem = filtered.find((i) => String(type === 'email' ? i.email : i.id).toLowerCase() === currentVal);
                    const topThree = filtered.slice(0, MZ_DEFAULT_VISIBLE_INSTRUCTORS);
                    if (selectedItem && !topThree.includes(selectedItem)) {
                        visible = [selectedItem, ...filtered.filter((i) => i !== selectedItem).slice(0, MZ_DEFAULT_VISIBLE_INSTRUCTORS - 1)];
                    } else {
                        visible = topThree;
                    }
                }

                const itemsHtml = [];
                if (allowClear && query === '') {
                    itemsHtml.push(`
                        <button type="button" class="mz-inst-option ${currentVal === '' ? 'is-selected' : ''}" data-select-value="">
                            <span class="mz-inst-avatar is-empty">—</span>
                            <span class="mz-inst-meta">
                                <span class="mz-inst-name d-block">${mzEscapeHtml(picker.dataset.placeholder || 'None')}</span>
                                <span class="mz-inst-email d-block">Leave unassigned</span>
                            </span>
                            ${currentVal === '' ? '<i class="fas fa-check text-primary small"></i>' : ''}
                        </button>
                    `);
                }

                if (visible.length === 0) {
                    itemsHtml.push(`
                        <div class="text-center text-muted py-3 px-2" style="font-size: 0.78rem;">
                            <i class="fas fa-user-slash d-block mb-1 opacity-50"></i>
                            No instructor matched "${mzEscapeHtml(rawQuery)}"
                        </div>
                    `);
                } else {
                    visible.forEach((inst) => {
                        const val = String(type === 'email' ? inst.email : inst.id);
                        const isSel = val.toLowerCase() === currentVal;
                        itemsHtml.push(`
                            <button type="button" class="mz-inst-option ${isSel ? 'is-selected' : ''}"
                                data-select-value="${mzEscapeHtml(val)}"
                                data-select-name="${mzEscapeHtml(inst.name)}"
                                data-select-email="${mzEscapeHtml(inst.email)}">
                                <span class="mz-inst-avatar">${mzEscapeHtml(mzInitials(inst.name))}</span>
                                <span class="mz-inst-meta">
                                    <span class="mz-inst-name d-block">${mzEscapeHtml(inst.name)}</span>
                                    <span class="mz-inst-email d-block">${mzEscapeHtml(inst.email)}</span>
                                </span>
                                <span class="mz-inst-status ${inst.approved ? 'is-approved' : 'is-pending'}">${inst.approved ? 'Approved' : 'Pending'}</span>
                                ${isSel ? '<i class="fas fa-check text-primary small ms-1"></i>' : ''}
                            </button>
                        `);
                    });
                }

                listEl.innerHTML = itemsHtml.join('');
                listEl.querySelectorAll('.mz-inst-option').forEach((optBtn) => {
                    optBtn.addEventListener('click', () => {
                        const val = optBtn.getAttribute('data-select-value') || '';
                        if (val === '') {
                            clearInstructorPicker(picker);
                        } else {
                            selectInstructorPickerItem(
                                picker,
                                val,
                                optBtn.getAttribute('data-select-name') || '',
                                optBtn.getAttribute('data-select-email') || ''
                            );
                        }
                    });
                });

                if (footerEl) {
                    if (query === '' && pool.length > MZ_DEFAULT_VISIBLE_INSTRUCTORS) {
                        footerEl.innerHTML = `<span>Showing ${visible.length} of ${pool.length} instructors</span><span>Type to search all</span>`;
                    } else if (query !== '') {
                        footerEl.innerHTML = `<span>${filtered.length} match${filtered.length === 1 ? '' : 'es'} found</span><span>${pool.length} total</span>`;
                    } else {
                        footerEl.innerHTML = `<span>${pool.length} registered instructor${pool.length === 1 ? '' : 's'}</span><span>Search enabled</span>`;
                    }
                }
            }

            function selectInstructorPickerItem(picker, value, name, email) {
                const hiddenInput = picker.querySelector('input[type="hidden"]');
                if (hiddenInput) hiddenInput.value = value;
                picker.classList.remove('is-invalid', 'is-open');

                const avatar = picker.querySelector('[data-slot="avatar"]');
                const nameEl = picker.querySelector('[data-slot="name"]');
                const emailEl = picker.querySelector('[data-slot="email"]');
                const clearEl = picker.querySelector('[data-slot="clear"]');

                if (avatar) {
                    avatar.textContent = mzInitials(name);
                    avatar.classList.remove('is-empty');
                }
                if (nameEl) nameEl.textContent = name;
                if (emailEl) emailEl.textContent = email;
                if (clearEl) clearEl.classList.remove('d-none');
            }

            function clearInstructorPicker(picker) {
                const hiddenInput = picker.querySelector('input[type="hidden"]');
                if (hiddenInput) hiddenInput.value = '';
                picker.classList.remove('is-open');

                const avatar = picker.querySelector('[data-slot="avatar"]');
                const nameEl = picker.querySelector('[data-slot="name"]');
                const emailEl = picker.querySelector('[data-slot="email"]');
                const clearEl = picker.querySelector('[data-slot="clear"]');
                const isCompact = picker.classList.contains('is-compact');

                if (avatar) {
                    avatar.textContent = isCompact ? '+' : '—';
                    avatar.classList.add('is-empty');
                }
                if (nameEl) nameEl.textContent = picker.dataset.placeholder || 'None (Optional)';
                if (emailEl) emailEl.textContent = isCompact ? 'Search by name or email...' : 'Click to assign a support tutor';
                if (clearEl) clearEl.classList.add('d-none');
            }

            document.addEventListener('click', (e) => {
                if (!e.target.closest('.mz-inst-picker')) {
                    closeAllInstructorPickers();
                }
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeAllInstructorPickers();
            });

            document.getElementById('courseBuilderForm')?.addEventListener('submit', (e) => {
                const primaryInput = document.getElementById('primaryInstructorInput');
                if (primaryInput && !String(primaryInput.value || '').trim()) {
                    e.preventDefault();
                    const picker = primaryInput.closest('.mz-inst-picker');
                    if (picker) {
                        picker.classList.add('is-invalid');
                        picker.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        const btn = picker.querySelector('.mz-inst-trigger');
                        if (btn && !picker.classList.contains('is-open')) toggleInstructorPicker(btn);
                    }
                }
            });

            let coInstructorIdx = document.querySelectorAll('.co-instructor-row').length;

            function updatePrimaryShareDisplay() {
                const inputs = document.querySelectorAll('#coInstructorsList .co-share-input');
                let totalCo = 0;
                inputs.forEach(inp => {
                    const val = parseFloat(inp.value);
                    if (!Number.isNaN(val) && val > 0) totalCo += val;
                });
                const remaining = Math.max(0, Math.round((100 - totalCo) * 10) / 10);
                const valEl = document.getElementById('primaryShareValue');
                const badgeEl = document.getElementById('primaryShareBadge');
                if (valEl) valEl.textContent = remaining;
                if (badgeEl) {
                    if (totalCo > 100) {
                        badgeEl.style.background = 'rgba(239, 68, 68, 0.22)';
                        badgeEl.style.color = '#fecaca';
                        badgeEl.style.borderColor = 'rgba(239, 68, 68, 0.5)';
                    } else {
                        badgeEl.style.background = 'rgba(249, 159, 30, 0.16)';
                        badgeEl.style.color = '#fbbf24';
                        badgeEl.style.borderColor = 'rgba(249, 159, 30, 0.35)';
                    }
                }
                const rowCount = document.querySelectorAll('#coInstructorsList .co-instructor-row').length;
                document.getElementById('coInstructorsEmpty')?.classList.toggle('d-none', rowCount > 0);
                document.getElementById('coInstructorsHeader')?.classList.toggle('d-none', rowCount === 0);
            }

            function addCoInstructorRow() {
                const container = document.getElementById('coInstructorsList');
                if (!container) return;
                const row = document.createElement('div');
                row.className = 'row g-2 align-items-center mb-2 co-instructor-row p-2 rounded-2';
                row.style.cssText = 'background: #f8fafc; border: 1px solid #e2e8f0;';
                row.innerHTML = `
                    <div class="col-md-6">
                        <div class="mz-inst-picker is-compact" data-picker-type="email" data-approved-only="1" data-allow-clear="1" data-required="0" data-placeholder="Select approved instructor">
                            <input type="hidden" name="co_instructors[${coInstructorIdx}][email]" value="">
                            <button type="button" class="mz-inst-trigger" onclick="toggleInstructorPicker(this)">
                                <span class="mz-inst-avatar is-empty" data-slot="avatar">+</span>
                                <span class="mz-inst-meta">
                                    <span class="mz-inst-name d-block" data-slot="name">Select approved instructor</span>
                                    <span class="mz-inst-email d-block" data-slot="email">Search by name or email...</span>
                                </span>
                                <span class="mz-inst-actions">
                                    <i class="fas fa-chevron-down mz-inst-chevron"></i>
                                </span>
                            </button>
                            <div class="mz-inst-menu">
                                <div class="mz-inst-search-wrap">
                                    <i class="fas fa-search"></i>
                                    <input type="text" class="mz-inst-search" placeholder="Search approved instructor..." oninput="renderInstructorPickerOptions(this.closest('.mz-inst-picker'), this.value)">
                                </div>
                                <div class="mz-inst-list"></div>
                                <div class="mz-inst-footer"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="input-group input-group-sm">
                            <input type="number" name="co_instructors[${coInstructorIdx}][revenue_share]" class="form-control co-share-input" min="0" max="100" step="0.5" value="0" oninput="updatePrimaryShareDisplay()">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-check-label small d-flex align-items-center gap-2 mb-0" style="font-size: 0.78rem; color: #334155;">
                            <input type="checkbox" name="co_instructors[${coInstructorIdx}][can_edit]" value="1" class="form-check-input mt-0">
                            Can edit
                        </label>
                    </div>
                    <div class="col-md-1 text-end">
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" title="Remove co-instructor" onclick="removeCoInstructorRow(this)">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
                container.appendChild(row);
                coInstructorIdx++;
                updatePrimaryShareDisplay();
            }

            function removeCoInstructorRow(btn) {
                btn.closest('.co-instructor-row')?.remove();
                updatePrimaryShareDisplay();
            }

            let faqIdx = document.querySelectorAll('.faq-row').length;
            function addFaqRow(q = '', a = '') {
                const container = document.getElementById('courseFaqsList');
                if (!container) return;
                const row = document.createElement('div');
                row.className = 'border rounded bg-white p-2 mb-2 faq-row';
                row.innerHTML = `
                    <div class="d-flex justify-content-between gap-2 mb-1">
                        <input type="text" name="faqs[${faqIdx}][question]" class="form-control form-control-sm" placeholder="Question" value="${q.replace(/"/g, '&quot;')}">
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="this.closest('.faq-row').remove()"><i class="fas fa-times"></i></button>
                    </div>
                    <textarea name="faqs[${faqIdx}][answer]" class="form-control form-control-sm" rows="2" placeholder="Answer">${a}</textarea>
                `;
                container.appendChild(row);
                faqIdx++;
            }

            let lastUnifiedAiResult = null;

            function escapeAiPreviewHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function refreshCreateCourseAiContextBadge() {
                const summaryEl = document.getElementById('aiContextSummary');
                if (!summaryEl || typeof window.getBuilderCourseAiContext !== 'function') return;
                const ctx = window.getBuilderCourseAiContext();
                const parts = [];
                if (ctx.title) parts.push(`Title: "${ctx.title}"`);
                if (ctx.category) parts.push(ctx.subcategory ? `${ctx.category} › ${ctx.subcategory}` : ctx.category);
                if (ctx.language) parts.push(ctx.language);
                if (ctx.difficulty) parts.push(ctx.difficulty);
                summaryEl.textContent = parts.length
                    ? parts.join(' • ')
                    : 'Enter a Course Title or describe your topic below — Wolinet AI tailors output to your subject.';
            }

            function toggleCreateCourseAiCard(forceState) {
                const card = document.getElementById('createCourseWithAiCard');
                if (!card) return;
                const willOpen = typeof forceState === 'boolean' ? forceState : card.style.display === 'none';
                card.style.display = willOpen ? 'block' : 'none';
                if (willOpen) {
                    refreshCreateCourseAiContextBadge();
                    const promptEl = document.getElementById('createCourseAiPrompt');
                    const ctx = typeof window.getBuilderCourseAiContext === 'function' ? window.getBuilderCourseAiContext() : { title: '' };
                    if (promptEl && !promptEl.value.trim() && ctx.title) {
                        promptEl.value = ctx.title;
                    }
                    card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            }

            function selectCreateCourseAiMode(mode) {
                const modeInput = document.getElementById('createCourseAiMode');
                if (modeInput) modeInput.value = mode;
                document.querySelectorAll('.mz-ai-pill').forEach(btn => {
                    btn.classList.toggle('is-active', btn.getAttribute('data-ai-mode') === mode);
                });
                const applyBtn = document.getElementById('applyCreateCourseAiBtn');
                if (applyBtn) applyBtn.disabled = true;
                lastUnifiedAiResult = null;
            }

            function renderUnifiedAiPreview(mode, data) {
                if (mode === 'full_course') {
                    const topicsList = (data.topics || []).map((t, idx) =>
                        `<li><strong>${escapeAiPreviewHtml(t.title || ('Module ' + (idx + 1)))}</strong> (${(t.lessons || []).length} lessons)</li>`
                    ).join('');
                    return `
                        <div class="mz-ai-preview-box">
                            <div class="font-weight-bold mb-1">${escapeAiPreviewHtml(data.title || '')}</div>
                            ${data.subtitle ? `<div class="text-muted small mb-2">${escapeAiPreviewHtml(data.subtitle)}</div>` : ''}
                            ${topicsList ? `<div class="small font-weight-bold mb-1">Curriculum (${(data.topics || []).length} modules):</div><ul class="pl-3 mb-2 small">${topicsList}</ul>` : ''}
                            ${data.seo_tags ? `<div class="small text-muted"><strong>Tags:</strong> ${escapeAiPreviewHtml(data.seo_tags)}</div>` : ''}
                        </div>`;
                }

                if (mode === 'outline') {
                    const items = (data.topics || []).map((t, idx) => {
                        const lessons = (t.lessons || []).map(l => `<li>${escapeAiPreviewHtml(l.title)} (${l.duration_minutes || 10}m)</li>`).join('');
                        return `<div class="mb-2"><strong>${idx + 1}. ${escapeAiPreviewHtml(t.title)}</strong><ul class="pl-3 mb-0 small">${lessons}</ul></div>`;
                    }).join('');
                    return `<div class="mz-ai-preview-box">${items || 'Outline generated.'}</div>`;
                }

                if (mode === 'faqs') {
                    const items = (data.faqs || []).map(f =>
                        `<div class="mb-2"><strong>Q: ${escapeAiPreviewHtml(f.question)}</strong><div class="small text-muted">${escapeAiPreviewHtml(f.answer)}</div></div>`
                    ).join('');
                    return `<div class="mz-ai-preview-box">${items || 'FAQs generated.'}</div>`;
                }

                if (mode === 'marketing_copy') {
                    return `
                        <div class="mz-ai-preview-box small">
                            ${data.seo_title ? `<div class="mb-1"><strong>SEO Title:</strong> ${escapeAiPreviewHtml(data.seo_title)}</div>` : ''}
                            ${data.seo_description ? `<div class="mb-1"><strong>SEO Description:</strong> ${escapeAiPreviewHtml(data.seo_description)}</div>` : ''}
                            ${data.seo_tags ? `<div class="mb-1"><strong>SEO Tags:</strong> ${escapeAiPreviewHtml(data.seo_tags)}</div>` : ''}
                            ${data.social ? `<div class="mt-2"><strong>Social Post:</strong><div class="text-muted">${escapeAiPreviewHtml(data.social)}</div></div>` : ''}
                        </div>`;
                }

                if (mode === 'slide_deck_outline') {
                    const slides = (data.slides || []).map(s =>
                        `<div class="mb-2"><strong>Slide ${escapeAiPreviewHtml(s.slide_number)}: ${escapeAiPreviewHtml(s.headline)}</strong><ul class="pl-3 mb-0 small">${(s.talking_points || []).map(p => `<li>${escapeAiPreviewHtml(p)}</li>`).join('')}</ul></div>`
                    ).join('');
                    return `<div class="mz-ai-preview-box">${slides || 'Slide outline generated.'}</div>`;
                }

                if (mode === 'lesson_text' || mode === 'learning_materials') {
                    const bodyText = data.content_text || data.reading_notes || data.summary || '';
                    return `
                        <div class="mz-ai-preview-box">
                            <div class="font-weight-bold mb-1">${escapeAiPreviewHtml(data.title || '')}</div>
                            <div class="small">${bodyText}</div>
                        </div>`;
                }

                return `<div class="mz-ai-preview-box"><pre class="mb-0 small">${escapeAiPreviewHtml(JSON.stringify(data, null, 2))}</pre></div>`;
            }

            async function runCreateCourseWithAi() {
                const mode = document.getElementById('createCourseAiMode')?.value || 'full_course';
                const promptEl = document.getElementById('createCourseAiPrompt');
                const docEl = document.getElementById('createCourseAiDoc');
                const previewEl = document.getElementById('createCourseAiPreview');
                const statusEl = document.getElementById('createCourseAiStatus');
                const runBtn = document.getElementById('runCreateCourseAiBtn');
                const applyBtn = document.getElementById('applyCreateCourseAiBtn');

                const ctx = typeof window.getBuilderCourseAiContext === 'function' ? window.getBuilderCourseAiContext() : { title: '' };
                const prompt = (promptEl?.value.trim()) || ctx.title;

                if (!prompt) {
                    alert('Enter a course title or topic prompt for AI.');
                    promptEl?.focus();
                    return;
                }

                const fd = new FormData();
                fd.append('prompt', prompt);
                if (ctx.title) fd.append('course_title', ctx.title);
                if (ctx.category) fd.append('category', ctx.category);
                if (ctx.subcategory) fd.append('subcategory', ctx.subcategory);
                if (ctx.language) fd.append('language', ctx.language);
                if (ctx.difficulty) fd.append('difficulty', ctx.difficulty);
                if (docEl?.files?.[0]) fd.append('document', docEl.files[0]);

                let endpoint = window.courseBuilderRoutes.aiBuilder;
                if (mode !== 'full_course') {
                    endpoint = window.courseBuilderRoutes.aiStudio;
                    fd.append('mode', mode);
                }

                runBtn.disabled = true;
                applyBtn.disabled = true;
                statusEl.innerHTML = '<i class="fas fa-spinner fa-spin mr-1 text-primary"></i> Understanding course context &amp; drafting with Wolinet AI...';
                previewEl.style.display = 'none';

                try {
                    const res = await fetch(endpoint, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-CSRF-TOKEN': window.courseBuilderRoutes.csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: fd
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        throw new Error(data.message || 'Wolinet AI could not complete this request.');
                    }

                    const payload = mode === 'full_course' ? data.draft : data.data;
                    lastUnifiedAiResult = { mode, data: payload };
                    previewEl.innerHTML = renderUnifiedAiPreview(mode, payload);
                    previewEl.style.display = 'block';
                    statusEl.innerHTML = '<span class="text-success"><i class="fas fa-check-circle mr-1"></i> Ready — review and click Apply to Course.</span>';
                    applyBtn.disabled = false;
                } catch (e) {
                    statusEl.innerHTML = `<span class="text-danger"><i class="fas fa-exclamation-circle mr-1"></i> ${escapeAiPreviewHtml(e.message || 'Error connecting to Wolinet AI.')}</span>`;
                } finally {
                    runBtn.disabled = false;
                }
            }

            function buildModularAiTopics(rawTopics) {
                const pricingModel = document.querySelector('input[name="pricing_model"]:checked')?.value || 'free';
                const isCourseFree = pricingModel === 'free';
                const currency = document.querySelector('input[name="price_currency"]:checked')?.value || 'TZS';
                const saleVal = parseFloat(document.querySelector('input[name="sale_price"]')?.value || '0') || 0;
                const regVal = parseFloat(document.querySelector('input[name="regular_price"]')?.value || '0') || 0;
                const fullPrice = saleVal > 0 ? saleVal : regVal;

                const paidIndexes = [];
                rawTopics.forEach((t, idx) => {
                    const topicFree = isCourseFree || (typeof t.is_free === 'boolean' ? t.is_free : idx === 0);
                    if (!topicFree) paidIndexes.push(idx);
                });

                const totalWeight = paidIndexes.reduce((sum, idx) => {
                    const w = parseFloat(rawTopics[idx]?.price_weight);
                    return sum + (w > 0 ? w : 1);
                }, 0) || 1;

                // Standalone module prices sum to ~115% of full course price (each strictly < fullPrice when 2+ paid modules)
                const pool = fullPrice > 0 ? (paidIndexes.length > 1 ? fullPrice * 1.15 : fullPrice) : 0;

                return rawTopics.map((t, idx) => {
                    const tid = Date.now() + idx;
                    const topicFree = isCourseFree || (typeof t.is_free === 'boolean' ? t.is_free : idx === 0);
                    let topicPrice = '';

                    if (!topicFree && pool > 0) {
                        const w = parseFloat(t.price_weight);
                        const share = (w > 0 ? w : 1) / totalWeight;
                        let computed = pool * share;
                        if (currency === 'TZS') {
                            computed = Math.max(1000, Math.round(computed / 1000) * 1000);
                            if (paidIndexes.length > 1 && computed >= fullPrice) {
                                computed = Math.max(1000, Math.floor((fullPrice * 0.65) / 1000) * 1000);
                            }
                        } else {
                            computed = Math.max(1, Math.round(computed));
                            if (paidIndexes.length > 1 && computed >= fullPrice) {
                                computed = Math.max(1, Math.floor(fullPrice * 0.65));
                            }
                        }
                        topicPrice = String(computed);
                    }

                    return {
                        id: tid,
                        title: t.title || ('Module ' + (idx + 1)),
                        description: t.description || '',
                        is_free: topicFree,
                        price: topicPrice,
                        lessons: (t.lessons || []).map((l, lIdx) => ({
                            id: tid * 100 + lIdx + 1,
                            title: l.title || ('Lesson ' + (lIdx + 1)),
                            description: l.content_text || '',
                            lessonType: 'video',
                            videoType: 'vault',
                            videoUrl: '',
                            duration: Number(l.duration_minutes) || 10,
                            isPreview: topicFree || !!l.is_preview,
                            isFree: topicFree || !!l.is_preview,
                            is_live: false
                        })),
                        items: []
                    };
                });
            }

            function applyCreateCourseWithAi() {
                if (!lastUnifiedAiResult) return;
                const { mode, data } = lastUnifiedAiResult;

                if (mode === 'full_course') {
                    const titleInput = document.querySelector('input[name="title"]');
                    if (titleInput && data.title) titleInput.value = data.title;
                    if (window.quillEditor && data.description) {
                        window.quillEditor.setText('');
                        window.quillEditor.clipboard.dangerouslyPasteHTML(data.description);
                    }
                    const descArea = document.querySelector('textarea[name="description"]');
                    if (descArea && data.description) descArea.value = data.description;
                    const reqArea = document.querySelector('textarea[name="requirements"]');
                    if (reqArea && Array.isArray(data.requirements)) reqArea.value = data.requirements.join('\n');
                    const objArea = document.querySelector('textarea[name="objectives"]');
                    if (objArea && Array.isArray(data.outcomes)) objArea.value = data.outcomes.join('\n');
                    if (document.getElementById('seo_title_input') && data.seo_title) document.getElementById('seo_title_input').value = data.seo_title;
                    if (document.getElementById('seo_description_input') && data.seo_description) document.getElementById('seo_description_input').value = data.seo_description;
                    if (document.getElementById('seo_tags_input') && data.seo_tags) document.getElementById('seo_tags_input').value = data.seo_tags;
                    if (document.getElementById('course_tags_input') && data.seo_tags) document.getElementById('course_tags_input').value = data.seo_tags;
                    if (Array.isArray(data.topics) && typeof topics !== 'undefined') {
                        buildModularAiTopics(data.topics).forEach(t => topics.push(t));
                        if (typeof renderTopics === 'function') renderTopics();
                    }
                } else if (mode === 'faqs' && Array.isArray(data.faqs)) {
                    data.faqs.forEach(f => addFaqRow(f.question || '', f.answer || ''));
                } else if (mode === 'marketing_copy') {
                    if (document.getElementById('seo_title_input') && data.seo_title) document.getElementById('seo_title_input').value = data.seo_title;
                    if (document.getElementById('seo_description_input') && data.seo_description) document.getElementById('seo_description_input').value = data.seo_description;
                    if (document.getElementById('seo_tags_input') && data.seo_tags) document.getElementById('seo_tags_input').value = data.seo_tags;
                    if (document.getElementById('course_tags_input') && data.seo_tags) document.getElementById('course_tags_input').value = data.seo_tags;
                } else if (mode === 'outline' && Array.isArray(data.topics) && typeof topics !== 'undefined') {
                    buildModularAiTopics(data.topics).forEach(t => topics.push(t));
                    if (typeof renderTopics === 'function') renderTopics();
                } else if ((mode === 'lesson_text' || mode === 'learning_materials') && window.quillEditor) {
                    const htmlChunk = data.content_text || data.reading_notes || '';
                    if (htmlChunk) {
                        window.quillEditor.clipboard.dangerouslyPasteHTML(window.quillEditor.getLength(), htmlChunk);
                        const descArea = document.querySelector('textarea[name="description"]');
                        if (descArea) descArea.value = window.quillEditor.root.innerHTML;
                    }
                } else if (mode === 'slide_deck_outline' && window.quillEditor && Array.isArray(data.slides)) {
                    const slidesHtml = '<h3>' + escapeAiPreviewHtml(data.title || 'Slide Outline') + '</h3><ul>'
                        + data.slides.map(s => `<li><strong>Slide ${escapeAiPreviewHtml(s.slide_number)}: ${escapeAiPreviewHtml(s.headline)}</strong> — ${(s.talking_points || []).map(escapeAiPreviewHtml).join('; ')}</li>`).join('')
                        + '</ul>';
                    window.quillEditor.clipboard.dangerouslyPasteHTML(window.quillEditor.getLength(), slidesHtml);
                    const descArea = document.querySelector('textarea[name="description"]');
                    if (descArea) descArea.value = window.quillEditor.root.innerHTML;
                }

                if (typeof mzScheduleDraftSave === 'function') {
                    mzScheduleDraftSave();
                }

                const statusEl = document.getElementById('createCourseAiStatus');
                if (statusEl) {
                    statusEl.innerHTML = '<span class="text-success"><i class="fas fa-check-circle mr-1"></i> Applied to your course!</span>';
                }
            }
        </script>
    @endpush
@endsection