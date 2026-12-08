@extends('layouts.app')

@push('meta')
    <meta property="og:title" content="{{ $course->title }} | {{ site_name() }}">
    <meta property="og:description" content="{{ Str::limit(strip_tags($course->description), 160) }}">
    <meta property="og:image" content="{{ $course->thumbnail }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $course->title }}">
    <meta name="twitter:description" content="{{ Str::limit(strip_tags($course->description), 160) }}">
    <meta name="twitter:image" content="{{ $course->thumbnail }}">
@endpush

@push('styles')
<style>
    /* ==========================================================================
       Course Details Redesign (Gradient Hero + Stacked Content Cards + Sticky Sidebar)
       ========================================================================== */
    .maarifazone-cd-page {
        background-color: #f8fafc;
        font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        padding-bottom: 64px;
    }

    /* 1. Clean Course Title & Meta Header (Zero Hero Banner, Positioned Below Preview Video) */
    .maarifazone-cd-header {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 22px 24px;
        margin-top: 18px;
        margin-bottom: 18px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.02);
    }
    .maarifazone-cd-breadcrumb {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        font-size: 12px;
        color: #64748b;
        margin-bottom: 14px;
    }
    .maarifazone-cd-breadcrumb a {
        color: #64748b;
        text-decoration: none;
        transition: color 0.15s ease;
    }
    .maarifazone-cd-breadcrumb a:hover {
        color: var(--theme, #f99f1e);
    }
    .maarifazone-cd-breadcrumb i {
        font-size: 9px;
        color: #cbd5e1;
    }
    .maarifazone-cd-title {
        font-size: 26px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.3;
        letter-spacing: -0.02em;
        margin: 0 0 10px;
    }
    .maarifazone-cd-subtitle {
        font-size: 14px;
        color: #475569;
        line-height: 1.6;
        margin: 0 0 16px;
    }
    .maarifazone-cd-meta-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    .maarifazone-cd-rating {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 12px;
    }
    .maarifazone-cd-rating .is-gold {
        color: #f59e0b;
    }
    .maarifazone-cd-rating .is-muted {
        color: #e2e8f0;
    }
    .maarifazone-cd-rating-val {
        font-weight: 700;
        color: #0f172a;
        margin-left: 2px;
    }
    .maarifazone-cd-meta-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #475569;
        font-size: 11.5px;
        font-weight: 600;
        padding: 3.5px 11px;
        border-radius: 999px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }
    .maarifazone-cd-meta-pill i {
        color: #64748b;
        font-size: 11px;
    }
    .maarifazone-cd-author-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        color: #334155;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        padding: 3px 12px 3px 4px;
        border-radius: 999px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }
    .maarifazone-cd-author-avatar {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        object-fit: cover;
    }
    .maarifazone-cd-author-initials {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: rgba(249, 159, 30, 0.12);
        color: #ea580c;
        font-size: 10px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .maarifazone-cd-author-pill strong {
        color: #0f172a;
    }

    /* 2. Main Body Container */
    .maarifazone-cd-body {
        padding-top: 32px;
    }

    /* Video / Thumbnail Preview Card */
    .maarifazone-cd-video-card {
        position: relative;
        border-radius: 16px;
        overflow: hidden;
        background: #0f172a;
        box-shadow: 0 6px 24px rgba(15, 23, 42, 0.08);
        margin-bottom: 20px;
        aspect-ratio: 16 / 9;
        max-height: 410px;
        width: 100%;
    }
    .maarifazone-cd-video-card__img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .maarifazone-cd-video-card__overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(15, 23, 42, 0.42) 0%, rgba(15, 23, 42, 0.04) 40%, rgba(15, 23, 42, 0.16) 100%);
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        padding: 14px 16px;
    }
    .maarifazone-cd-video-card__topbar {
        display: flex;
        align-items: center;
        gap: 10px;
        color: #ffffff;
    }
    .maarifazone-cd-video-card__play-btn {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 64px;
        height: 46px;
        border-radius: 12px;
        background: #ef4444;
        color: #ffffff;
        border: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        box-shadow: 0 8px 24px rgba(239, 68, 68, 0.45);
        cursor: pointer;
        transition: transform 0.2s ease, background-color 0.2s ease;
        text-decoration: none;
    }
    .maarifazone-cd-video-card__play-btn:hover {
        transform: translate(-50%, -50%) scale(1.07);
        background: var(--theme);
        color: #ffffff;
    }
    .maarifazone-cd-video-card__bottombar {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .maarifazone-cd-video-card__watch-pill {
        margin-left: auto;
        background: rgba(15, 23, 42, 0.82);
        color: #ffffff;
        font-size: 11.5px;
        font-weight: 600;
        padding: 5px 12px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
    }
    .maarifazone-cd-video-card__watch-pill:hover {
        color: #ffffff;
        background: rgba(15, 23, 42, 0.95);
    }

    /* Stacked White Content Cards */
    .maarifazone-cd-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 22px 24px;
        margin-bottom: 18px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.02);
    }
    .maarifazone-cd-card__header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
    }
    .maarifazone-cd-card__title {
        font-size: 15.5px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 14px;
    }
    .maarifazone-cd-card__header .maarifazone-cd-card__title {
        margin-bottom: 0;
    }
    .maarifazone-cd-card__summary-meta {
        font-size: 12px;
        color: #64748b;
        font-weight: 500;
    }

    /* What you'll learn Grid */
    .maarifazone-cd-learn-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px 20px;
        list-style: none;
        padding: 0;
        margin: 0;
    }
    @media (max-width: 575.98px) {
        .maarifazone-cd-learn-grid {
            grid-template-columns: 1fr;
        }
    }
    .maarifazone-cd-learn-grid li {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        font-size: 13px;
        color: #334155;
        line-height: 1.45;
    }
    .maarifazone-cd-learn-grid li i {
        color: var(--theme);
        font-size: 13.5px;
        margin-top: 2px;
        flex-shrink: 0;
    }

    /* Requirements List */
    .maarifazone-cd-req-list {
        list-style: disc;
        padding-left: 18px;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .maarifazone-cd-req-list li {
        font-size: 13px;
        color: #334155;
        line-height: 1.5;
    }

    /* Description Text */
    .maarifazone-cd-desc {
        font-size: 13.5px;
        color: #475569;
        line-height: 1.7;
    }
    .maarifazone-cd-desc p:last-child {
        margin-bottom: 0;
    }

    /* Course Content Curriculum Accordion */
    .maarifazone-cd-curriculum {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .maarifazone-cd-section {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        background: #ffffff;
    }
    .maarifazone-cd-section__btn {
        width: 100%;
        background: #f8fafc;
        border: 0;
        padding: 11px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        text-align: left;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }
    .maarifazone-cd-section__btn:hover {
        background: #f1f5f9;
    }
    .maarifazone-cd-section__title {
        font-size: 13px;
        font-weight: 700;
        color: #1e293b;
    }
    .maarifazone-cd-section__meta {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        font-size: 11.5px;
        color: #64748b;
        font-weight: 500;
    }
    .maarifazone-cd-section__chevron {
        font-size: 11px;
        color: #64748b;
        transition: transform 0.2s ease;
    }
    .maarifazone-cd-section__btn[aria-expanded="true"] .maarifazone-cd-section__chevron {
        transform: rotate(180deg);
    }
    .maarifazone-cd-lessons {
        list-style: none;
        padding: 0;
        margin: 0;
        border-top: 1px solid #e2e8f0;
    }
    .maarifazone-cd-lesson-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 9px 16px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 12.5px;
        color: #334155;
    }
    .maarifazone-cd-lesson-item:last-child {
        border-bottom: 0;
    }
    .maarifazone-cd-lesson-item__left {
        display: flex;
        align-items: center;
        gap: 9px;
        min-width: 0;
    }
    .maarifazone-cd-lesson-item__icon-play {
        color: var(--theme);
        font-size: 13px;
        flex-shrink: 0;
    }
    .maarifazone-cd-lesson-item__icon-lock {
        color: #94a3b8;
        font-size: 12px;
        flex-shrink: 0;
    }
    .maarifazone-cd-lesson-item__name {
        color: #334155;
        font-weight: 500;
        text-decoration: none;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    a.maarifazone-cd-lesson-item__name:hover {
        color: var(--theme);
    }
    .maarifazone-cd-lesson-item__preview-badge {
        background: #dcfce7;
        color: #15803d;
        font-size: 10px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        flex-shrink: 0;
    }
    .maarifazone-cd-lesson-item__duration {
        font-size: 11.5px;
        color: #94a3b8;
        white-space: nowrap;
        flex-shrink: 0;
    }

    /* Instructor Card */
    .maarifazone-cd-instructor {
        display: flex;
        align-items: flex-start;
        gap: 16px;
    }
    .maarifazone-cd-instructor__avatar {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid var(--theme);
        padding: 2px;
        flex-shrink: 0;
    }
    .maarifazone-cd-instructor__initials {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: var(--theme);
        color: #ffffff;
        font-size: 18px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .maarifazone-cd-instructor__name {
        font-size: 14.5px;
        font-weight: 700;
        color: var(--theme);
        margin: 0 0 2px;
        text-decoration: none;
        display: inline-block;
    }
    .maarifazone-cd-instructor__role {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 6px;
    }
    .maarifazone-cd-instructor__bio {
        font-size: 12.5px;
        color: #475569;
        line-height: 1.55;
        margin: 0;
    }

    /* Student Reviews List */
    .maarifazone-cd-reviews-list {
        display: flex;
        flex-direction: column;
    }
    .maarifazone-cd-review-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 0;
        border-bottom: 1px solid #f1f5f9;
    }
    .maarifazone-cd-review-item:first-child {
        padding-top: 2px;
    }
    .maarifazone-cd-review-item:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }
    .maarifazone-cd-review-item__avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        object-fit: cover;
        flex-shrink: 0;
    }
    .maarifazone-cd-review-item__initials {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        color: #ffffff;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .maarifazone-cd-review-item__top {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 3px;
    }
    .maarifazone-cd-review-item__name {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
    }
    .maarifazone-cd-review-item__stars {
        display: inline-flex;
        align-items: center;
        gap: 1px;
        font-size: 10.5px;
    }
    .maarifazone-cd-review-item__stars .is-gold {
        color: #f59e0b;
    }
    .maarifazone-cd-review-item__stars .is-muted {
        color: #e2e8f0;
    }
    .maarifazone-cd-review-item__date {
        font-size: 11px;
        color: #94a3b8;
    }
    .maarifazone-cd-review-item__comment {
        font-size: 12.5px;
        color: #475569;
        line-height: 1.5;
        margin: 0;
    }

    /* 3. Right Sticky Purchase Sidebar Card */
    .maarifazone-cd-sidebar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 22px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
        position: sticky;
        top: 96px;
    }
    .maarifazone-cd-sidebar__price-row {
        display: flex;
        align-items: baseline;
        gap: 8px;
        margin-bottom: 6px;
    }
    .maarifazone-cd-sidebar__price {
        font-size: 26px;
        font-weight: 800;
        color: var(--theme);
        line-height: 1.15;
    }
    .maarifazone-cd-sidebar__price.is-free {
        color: #059669;
    }
    .maarifazone-cd-sidebar__price-old {
        font-size: 14px;
        color: #94a3b8;
        text-decoration: line-through;
        font-weight: 500;
    }
    .maarifazone-cd-sidebar__subnote {
        font-size: 11.5px;
        color: #64748b;
        margin-bottom: 14px;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .maarifazone-cd-sidebar__btn-primary {
        width: 100%;
        height: 42px;
        border-radius: 10px;
        background: var(--theme);
        color: #ffffff;
        border: 0;
        font-size: 13.5px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        text-decoration: none;
        margin-bottom: 10px;
        transition: opacity 0.15s ease;
    }
    .maarifazone-cd-sidebar__btn-primary:hover {
        opacity: 0.93;
        color: #ffffff;
    }
    .maarifazone-cd-sidebar__btn-outline {
        width: 100%;
        height: 38px;
        border-radius: 10px;
        background: #ffffff;
        color: var(--theme);
        border: 1.5px solid #cbd5e1;
        font-size: 12.5px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        text-decoration: none;
        margin-bottom: 14px;
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .maarifazone-cd-sidebar__btn-outline:hover {
        border-color: var(--theme);
        background: rgba(249, 159, 30, 0.03);
        color: var(--theme);
    }
    .maarifazone-cd-sidebar__sub-box {
        background: rgba(249, 159, 30, 0.06);
        border: 1px solid rgba(249, 159, 30, 0.18);
        border-radius: 10px;
        padding: 11px 13px;
        font-size: 11.5px;
        color: #334155;
        line-height: 1.45;
        margin-bottom: 12px;
    }
    .maarifazone-cd-sidebar__sub-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: var(--theme);
        color: #ffffff;
        font-size: 10px;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 999px;
        margin-right: 4px;
    }
    .maarifazone-cd-sidebar__sub-box a {
        color: var(--theme);
        font-weight: 700;
        text-decoration: underline;
    }
    .maarifazone-cd-sidebar__gift {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 600;
        color: var(--theme);
        text-decoration: underline;
        margin-bottom: 16px;
    }
    .maarifazone-cd-sidebar__divider {
        border-top: 1px solid #f1f5f9;
        margin: 0 0 14px;
    }
    .maarifazone-cd-sidebar__includes-title {
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: #64748b;
        margin-bottom: 10px;
    }
    .maarifazone-cd-sidebar__includes-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .maarifazone-cd-sidebar__includes-list li {
        display: flex;
        align-items: center;
        gap: 9px;
        font-size: 12.5px;
        color: #475569;
    }
    .maarifazone-cd-sidebar__includes-list li i {
        width: 16px;
        text-align: center;
        color: #64748b;
        font-size: 12px;
    }

    /* 4. Related Courses Section & Cards */
    .maarifazone-cd-related {
        margin-top: 36px;
    }
    .maarifazone-cd-related__eyebrow {
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--theme);
        margin-bottom: 3px;
    }
    .maarifazone-cd-related__title {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 18px;
    }

    /* Course Catalog Card Styles for Related Courses */
    .maarifazone-catalog-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        height: 100%;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .maarifazone-catalog-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08);
    }
    .maarifazone-catalog-card__thumb {
        position: relative;
        height: 175px;
        background: #0f172a;
        overflow: hidden;
    }
    .maarifazone-catalog-card__thumb-link {
        display: block;
        width: 100%;
        height: 100%;
    }
    .maarifazone-catalog-card__thumb-link img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .maarifazone-catalog-card__badges-tl {
        position: absolute;
        top: 10px;
        left: 10px;
        right: 64px;
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        z-index: 2;
        pointer-events: none;
    }
    .maarifazone-catalog-card__badge-cat {
        background: rgba(255, 255, 255, 0.96);
        color: #0f172a;
        font-size: 10.5px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
    }
    .maarifazone-catalog-card__badge-sub {
        background: var(--theme);
        color: #ffffff;
        font-size: 10px;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .maarifazone-catalog-card__badges-tr {
        position: absolute;
        top: 10px;
        right: 10px;
        z-index: 2;
    }
    .maarifazone-catalog-card__badge-free {
        background: #10b981;
        color: #ffffff;
        font-size: 10.5px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
    }
    .maarifazone-catalog-card__badge-discount {
        background: #ef4444;
        color: #ffffff;
        font-size: 10.5px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
    }
    .maarifazone-catalog-card__wish-btn {
        position: absolute;
        bottom: 10px;
        left: 10px;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.95);
        color: #0f172a;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        text-decoration: none;
    }
    .maarifazone-catalog-card__body {
        padding: 14px 16px 16px;
        display: flex;
        flex-direction: column;
        flex: 1;
    }
    .maarifazone-catalog-card__rating-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 7px;
    }
    .maarifazone-catalog-card__stars {
        display: inline-flex;
        align-items: center;
        gap: 2px;
        font-size: 11px;
    }
    .maarifazone-catalog-card__stars .is-filled { color: #f59e0b; }
    .maarifazone-catalog-card__stars .is-empty { color: #e2e8f0; }
    .maarifazone-catalog-card__rating-num {
        font-size: 12px;
        font-weight: 700;
        color: #334155;
        margin-left: 4px;
    }
    .maarifazone-catalog-card__students {
        font-size: 11.5px;
        color: #64748b;
    }
    .maarifazone-catalog-card__title {
        font-size: 14.5px;
        font-weight: 700;
        line-height: 1.38;
        margin: 0 0 9px;
        color: #0f172a;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 40px;
    }
    .maarifazone-catalog-card__title a {
        color: inherit;
        text-decoration: none;
    }
    .maarifazone-catalog-card__instructor {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-bottom: 10px;
    }
    .maarifazone-catalog-card__avatar {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        object-fit: cover;
    }
    .maarifazone-catalog-card__avatar-initials {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: var(--theme);
        color: #ffffff;
        font-size: 9px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .maarifazone-catalog-card__instructor-name {
        font-size: 12px;
        color: #64748b;
    }
    .maarifazone-catalog-card__meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        font-size: 11.5px;
        color: #64748b;
        padding-bottom: 12px;
        margin-bottom: 12px;
        border-bottom: 1px solid #f1f5f9;
    }
    .maarifazone-catalog-card__footer {
        margin-top: auto;
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 8px;
    }
    .maarifazone-catalog-card__sub-note {
        font-size: 10.5px;
        font-weight: 600;
        color: #059669;
        margin-bottom: 3px;
    }
    .maarifazone-catalog-card__price-row {
        display: flex;
        align-items: baseline;
        gap: 6px;
    }
    .maarifazone-catalog-card__price {
        font-size: 16px;
        font-weight: 800;
        color: #0f172a;
    }
    .maarifazone-catalog-card__price.is-free {
        color: #059669;
    }
    .maarifazone-catalog-card__price-old {
        font-size: 12px;
        color: #94a3b8;
        text-decoration: line-through;
    }
    .maarifazone-catalog-card__view-btn {
        border: 1.5px solid var(--theme);
        background: #ffffff;
        color: var(--theme);
        border-radius: 8px;
        padding: 5px 15px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
    }
    .maarifazone-catalog-card__view-btn:hover {
        background: var(--theme);
        color: #ffffff;
    }

    /* Bottom Newsletter Strip */
    .maarifazone-newsletter-strip {
        background: #0b0f19;
        padding: 36px 0 12px;
    }
    .maarifazone-newsletter-banner {
        background: linear-gradient(135deg, var(--theme) 0%, var(--theme-2, #e0860a) 100%);
        border-radius: 16px;
        padding: 28px 36px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 20px;
        box-shadow: 0 12px 30px rgba(249, 159, 30, 0.25);
    }
    .maarifazone-newsletter-banner__title {
        font-size: 20px;
        font-weight: 800;
        color: #ffffff;
        margin: 0 0 4px;
    }
    .maarifazone-newsletter-banner__desc {
        font-size: 13px;
        color: rgba(255, 255, 255, 0.85);
        margin: 0;
    }
    .maarifazone-newsletter-banner__form {
        display: flex;
        align-items: center;
        gap: 10px;
        flex: 1;
        max-width: 440px;
    }
    .maarifazone-newsletter-banner__input {
        flex: 1;
        height: 42px;
        border-radius: 8px;
        border: 0;
        padding: 0 14px;
        font-size: 13px;
        color: #0f172a;
        background: #ffffff;
        outline: none;
    }
    .maarifazone-newsletter-banner__btn {
        height: 42px;
        padding: 0 20px;
        border-radius: 8px;
        border: 0;
        background: #ffffff;
        color: #0f172a;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
    }

    /* Maarifa Inline Cinema Player, Sleek Icons & Share/Embed Drawer */
    .mz-hero-card {
        border-radius: 16px;
        overflow: hidden;
        background: #0b1120;
        box-shadow: 0 10px 32px rgba(15, 23, 42, 0.12);
        margin-bottom: 18px;
        border: 1px solid rgba(15, 23, 42, 0.08);
    }
    .mz-mobile-checkout-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px;
        margin-bottom: 18px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
    }
    .mz-mobile-checkout-card__top {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 12px;
    }
    .mz-mobile-checkout-card__secondary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-top: 10px;
    }
    .mz-mobile-checkout-card__secondary .maarifazone-cd-sidebar__btn-outline {
        margin-bottom: 0;
        flex: 1;
    }
    .mz-mobile-checkout-card__secondary .maarifazone-cd-sidebar__gift {
        width: auto;
        margin-bottom: 0;
        white-space: nowrap;
        padding: 0 6px;
    }
    .maarifazone-cd-video-card {
        position: relative;
        border-radius: 0;
        overflow: hidden;
        background: #0b1120;
        box-shadow: none;
        margin-bottom: 0;
        aspect-ratio: 16 / 9;
        max-height: 450px;
        width: 100%;
    }
    .mz-play-emblem {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 72px;
        height: 72px;
        border-radius: 50%;
        background: rgba(15, 23, 42, 0.72);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 2px solid rgba(255, 255, 255, 0.88);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        text-decoration: none;
        box-shadow: 0 14px 36px rgba(15, 23, 42, 0.45);
        transition: transform 0.22s ease, background-color 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
    }
    .mz-play-emblem:hover {
        transform: translate(-50%, -50%) scale(1.07);
        background: #f99f1e;
        border-color: #f99f1e;
        color: #0f172a;
        box-shadow: 0 16px 40px rgba(249, 159, 30, 0.42);
    }
    .mz-play-emblem svg {
        margin-left: 3px;
        transition: transform 0.2s ease;
    }
    .mz-poster-share-btn {
        margin-left: auto;
        width: 36px;
        height: 36px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        background: rgba(15, 23, 42, 0.58);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        color: #f8fafc;
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 50%;
        font-size: 13.5px;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .mz-poster-share-btn:hover {
        background: rgba(249, 159, 30, 0.95);
        border-color: #f99f1e;
        color: #0f172a;
    }
    /* Inline Active Video Stage (zero floating popup) */
    .mz-inline-player-wrap {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        background: #000000;
        z-index: 4;
    }
    .mz-inline-player-wrap .video-js {
        width: 100% !important;
        height: 100% !important;
        font-family: inherit;
    }
    .mz-inline-player-wrap.is-autostarting .vjs-big-play-button {
        display: none !important;
    }
    #mzHeroPosterState.mz-native-preview-trigger {
        cursor: pointer;
    }
    #mzHeroPosterState.mz-native-preview-trigger:hover .mz-play-emblem {
        transform: translate(-50%, -50%) scale(1.07);
        background: #f99f1e;
        border-color: #f99f1e;
        color: #0f172a;
        box-shadow: 0 16px 40px rgba(249, 159, 30, 0.42);
    }
    .mz-inline-player-wrap .vjs-play-progress,
    .mz-inline-player-wrap .vjs-volume-level {
        background-color: #f99f1e !important;
    }
    .mz-inline-player-wrap .vjs-slider-horizontal .vjs-volume-level:before,
    .mz-inline-player-wrap .vjs-play-progress:before {
        color: #f99f1e;
    }
    .mz-inline-player-wrap .vjs-control-bar {
        background: linear-gradient(0deg, rgba(11, 17, 32, 0.94) 0%, rgba(11, 17, 32, 0.55) 70%, transparent 100%) !important;
        height: 44px;
    }
    .mz-inline-player-wrap .vjs-big-play-button {
        width: 64px;
        height: 64px;
        line-height: 60px;
        border-radius: 50%;
        background: rgba(15, 23, 42, 0.8);
        border: 2px solid #f99f1e;
        color: #f99f1e;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        margin: 0;
    }
    /* Integrated Slim Cinema Bar (Attached directly below inline stage — NOT floating) */
    .mz-cinema-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding: 10px 16px;
        background: #0f172a;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        color: #e2e8f0;
    }
    .mz-cinema-bar__meta {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
        flex: 1 1 200px;
    }
    .mz-cinema-bar__dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #f99f1e;
        flex-shrink: 0;
        box-shadow: 0 0 0 3px rgba(249, 159, 30, 0.22);
    }
    .mz-cinema-bar__title {
        font-size: 12.5px;
        font-weight: 600;
        color: #f8fafc;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .mz-cinema-bar__actions {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }
    .mz-ctrl-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 30px;
        padding: 0 10px;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.07);
        border: 1px solid rgba(255, 255, 255, 0.12);
        color: #e2e8f0;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .mz-ctrl-btn:hover,
    .mz-ctrl-btn.is-active {
        background: #f99f1e;
        border-color: #f99f1e;
        color: #0f172a;
    }
    .mz-ctrl-btn--icon {
        width: 30px;
        padding: 0;
    }
    .mz-ctrl-select {
        height: 30px;
        padding: 0 8px;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.07);
        border: 1px solid rgba(255, 255, 255, 0.12);
        color: #f8fafc;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        outline: none;
    }
    .mz-ctrl-select option {
        background: #0f172a;
        color: #f8fafc;
    }
    /* Inline YouTube-Style Share & Embed Tray */
    .mz-share-tray {
        background: #111c32;
        border-top: 1px solid rgba(255, 255, 255, 0.09);
        padding: 16px 18px;
        color: #e2e8f0;
    }
    .mz-share-tray__head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 12px;
    }
    .mz-share-tabs {
        display: inline-flex;
        gap: 6px;
        background: rgba(15, 23, 42, 0.65);
        padding: 3px;
        border-radius: 9px;
    }
    .mz-share-tab {
        border: 0;
        background: transparent;
        color: #94a3b8;
        font-size: 12px;
        font-weight: 600;
        padding: 5px 12px;
        border-radius: 7px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .mz-share-tab.is-active {
        background: #f99f1e;
        color: #0f172a;
    }
    .mz-share-input-group {
        display: flex;
        gap: 8px;
        align-items: stretch;
    }
    .mz-share-input,
    .mz-embed-textarea {
        flex: 1;
        background: #0b1120;
        border: 1px solid rgba(255, 255, 255, 0.14);
        border-radius: 9px;
        color: #f8fafc;
        font-size: 12.5px;
        padding: 8px 12px;
        outline: none;
    }
    .mz-embed-textarea {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 11.5px;
        resize: none;
        min-height: 68px;
    }
    .mz-share-copy-btn {
        background: #f99f1e;
        color: #0f172a;
        border: 0;
        border-radius: 9px;
        padding: 0 16px;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        transition: background 0.18s ease;
    }
    .mz-share-copy-btn:hover {
        background: #fbbf24;
    }
    .mz-share-socials {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 12px;
    }
    .mz-social-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.06);
        border: 1px solid rgba(255, 255, 255, 0.12);
        color: #e2e8f0;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.18s ease;
    }
    .mz-social-chip:hover {
        background: rgba(249, 159, 30, 0.18);
        border-color: #f99f1e;
        color: #fbbf24;
    }
</style>
@php
    $mzR2PublicDomain = '';
    try {
        $mzR2Cfg = app(\App\Services\MediaVaultService::class)->getRuntimeConfig()['r2'] ?? [];
        if (!empty($mzR2Cfg['enabled']) && !empty($mzR2Cfg['public_domain'])) {
            $mzR2PublicDomain = rtrim((string) $mzR2Cfg['public_domain'], '/');
        }
    } catch (\Throwable $e) {
    }
@endphp
@if ($mzR2PublicDomain)
<link rel="preconnect" href="{{ $mzR2PublicDomain }}" crossorigin />
<link rel="dns-prefetch" href="{{ $mzR2PublicDomain }}" />
@endif
<link href="{{ asset('assets/front/css/video-js.css') }}" rel="stylesheet" />
@endpush

@section('content')
    @php
        $displayRating = $averageRating > 0 ? $averageRating : 5.0;
        $roundedRating = (int) round($displayRating);
        $studentsCount = (int) ($course->students_count ?? 0);

        $hours = intdiv((int) $totalDuration, 60);
        $minutes = ((int) $totalDuration) % 60;
        $formattedDuration = ($hours > 0 ? $hours . 'h ' : '') . ($minutes > 0 ? $minutes . 'm' : ($hours === 0 ? '45m' : '0m'));

        $instructorName = $course->instructor->name ?? __('frontend.unknown_instructor');
        $instructorInitials = collect(explode(' ', trim($instructorName)))
            ->filter()
            ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('');

        $isFree = $course->pricing_model === 'free' || ((float) ($course->regular_price ?? 0) <= 0 && (float) ($course->sale_price ?? 0) <= 0);
        $hasDiscount = !$isFree && $course->sale_price !== null && (float) $course->sale_price > 0 && (float) $course->regular_price > (float) $course->sale_price;

        $objectivesList = [];
        if (!empty($course->objectives)) {
            $objectivesList = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', strip_tags($course->objectives)))));
        }
        if (empty($objectivesList)) {
            $objectivesList = [
                'Build real-world production projects from scratch',
                'Understand core architecture & industry best practices',
                'Master practical workflows and hands-on techniques',
            ];
        }

        $requirementsList = [];
        if (!empty($course->requirements)) {
            $requirementsList = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', strip_tags($course->requirements)))));
        }
        if (empty($requirementsList)) {
            $requirementsList = [
                'Basic computer skills',
                'Internet connection and a modern web browser',
            ];
        }

        $introAsset = $course->relationLoaded('introMediaAsset') ? $course->introMediaAsset : $course->introMediaAsset()->first();
        $introHlsUrl = ($introAsset && $introAsset->isHlsReady()) ? route('media.hls.playlist', ['uuid' => $introAsset->uuid]) : '';
        $introStreamUrl = $introAsset
            ? route('media.stream', ['uuid' => $introAsset->uuid])
            : ($course->intro_video && !preg_match('/youtube\.com|youtu\.be|vimeo\.com/i', $course->intro_video)
                ? (str_starts_with($course->intro_video, 'http') ? $course->intro_video : url('/api/video/stream?path=' . urlencode(ltrim($course->intro_video, '/'))))
                : '');

        $firstPreviewLesson = $course->topics
            ->flatMap(fn($topic) => $topic->lessons ?? collect())
            ->first(fn($l) => ($l->is_preview || $l->is_free) && ($l->video_media_asset_id || $l->video_path));
        $firstPreviewAsset = $firstPreviewLesson?->videoMediaAsset;
        $firstPreviewHlsUrl = ($firstPreviewAsset && $firstPreviewAsset->isHlsReady()) ? route('media.hls.playlist', ['uuid' => $firstPreviewAsset->uuid]) : '';
        $firstPreviewStreamUrl = $firstPreviewAsset
            ? route('media.stream', ['uuid' => $firstPreviewAsset->uuid])
            : ($firstPreviewLesson && $firstPreviewLesson->video_path ? url('/api/video/stream?path=' . urlencode(ltrim($firstPreviewLesson->video_path, '/'))) : '');

        $heroAsset = $introAsset ?: $firstPreviewAsset;
        $heroAssetUuid = $heroAsset?->uuid ?: '';
        $heroConfigUrl = $heroAssetUuid ? route('media.player.config', ['uuid' => $heroAssetUuid]) : '';
        $heroHasVideo = !empty($introHlsUrl) || !empty($introStreamUrl) || !empty($firstPreviewHlsUrl) || !empty($firstPreviewStreamUrl);
        $heroHlsUrl = $introHlsUrl ?: $firstPreviewHlsUrl;
        $heroStreamUrl = $introStreamUrl ?: $firstPreviewStreamUrl;
        $heroPreviewTitle = ($introHlsUrl || $introStreamUrl)
            ? ($course->title . ' — Course Overview')
            : ($firstPreviewLesson?->title ?: ($course->title . ' — Preview'));
        $heroResolutions = is_array($heroAsset?->resolutions) ? $heroAsset->resolutions : [];

        $avatarPalette = ['#f99f1e', '#0d9488', '#7c3aed', '#e0860a', '#db2777', '#ea580c'];
    @endphp

    <div class="maarifazone-cd-page">
        <!-- Main Two-Column Content Area (Zero Hero Banner) -->
        <section class="maarifazone-cd-body">
            <div class="container">
                <div class="row g-4">
                    <!-- Left Column: Video Preview + Clean Course Header + Stacked Content Cards -->
                    <div class="col-lg-8">
                        <!-- Breadcrumb Navigation -->
                        <nav class="maarifazone-cd-breadcrumb" aria-label="breadcrumb">
                            <a href="{{ route('home') }}"><i class="fa-solid fa-house me-1"></i> Home</a>
                            <i class="fa-solid fa-chevron-right"></i>
                            <a href="{{ route('courses') }}">Courses</a>
                            @if($course->category)
                                <i class="fa-solid fa-chevron-right"></i>
                                <a href="{{ route('courses', ['category' => $course->category]) }}">{{ $course->category }}</a>
                            @endif
                        </nav>

                        <!-- Unified Inline Course Preview Player Card (No Floating Duplicate Modal) -->
                        <div class="mz-hero-card" id="mzCourseHeroCard"
                             data-course-url="{{ route('courses.show', $course->id) }}"
                             data-course-title="{{ $course->title }}"
                             data-default-asset-uuid="{{ $heroAssetUuid }}"
                             data-default-config-url="{{ $heroConfigUrl }}">
                            <div class="maarifazone-cd-video-card" id="mzCourseHeroStage">
                                <!-- Initial Poster Cover (clean thumbnail + native play icon; entire frame clickable for instant inline playback) -->
                                <div id="mzHeroPosterState"
                                     class="w-100 h-100 position-relative {{ $heroHasVideo ? 'mz-native-preview-trigger' : '' }}"
                                     @if($heroHasVideo)
                                         role="button"
                                         tabindex="0"
                                         data-asset-uuid="{{ $heroAssetUuid }}"
                                         data-config-url="{{ $heroConfigUrl }}"
                                         data-hls-url="{{ $heroHlsUrl }}"
                                         data-stream-url="{{ $heroStreamUrl }}"
                                         data-preview-title="{{ $heroPreviewTitle }}"
                                         aria-label="Play"
                                     @endif>
                                    <img src="{{ $course->thumbnail }}" alt="{{ $course->title }}" class="maarifazone-cd-video-card__img">
                                    <div class="maarifazone-cd-video-card__overlay">
                                        <div class="maarifazone-cd-video-card__topbar">
                                            <button type="button" class="mz-poster-share-btn" id="mzPosterShareBtn" title="Share" aria-label="Share">
                                                <i class="fa-solid fa-share-nodes"></i>
                                            </button>
                                        </div>

                                        @if($heroHasVideo)
                                            <button type="button"
                                                    class="mz-play-emblem mz-native-preview-trigger"
                                                    data-asset-uuid="{{ $heroAssetUuid }}"
                                                    data-config-url="{{ $heroConfigUrl }}"
                                                    data-hls-url="{{ $heroHlsUrl }}"
                                                    data-stream-url="{{ $heroStreamUrl }}"
                                                    data-preview-title="{{ $heroPreviewTitle }}"
                                                    aria-label="Play">
                                                <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                    <path d="M7.5 4.86C7.5 3.74 8.72 3.05 9.68 3.63L20.14 9.77C21.08 10.32 21.08 11.68 20.14 12.23L9.68 18.37C8.72 18.95 7.5 18.26 7.5 17.14V4.86Z"/>
                                                </svg>
                                            </button>
                                        @else
                                            <a href="#courseContentCard" class="mz-play-emblem" aria-label="Curriculum">
                                                <i class="fa-solid fa-book-open" style="font-size: 22px; margin-left: 0;"></i>
                                            </a>
                                        @endif
                                    </div>
                                </div>

                                <!-- Inline Active Player Container (plays natively inside the exact hero frame) -->
                                <div id="mzInlinePlayerWrap" class="mz-inline-player-wrap d-none"></div>
                            </div>

                            <!-- Integrated Slim Cinema Control Bar (visible while playing — never floating) -->
                            <div id="mzInlineControlBar" class="mz-cinema-bar d-none">
                                <div class="mz-cinema-bar__meta">
                                    <span class="mz-cinema-bar__dot" aria-hidden="true"></span>
                                    <span class="mz-cinema-bar__title" id="mzInlineNowPlaying">{{ $heroPreviewTitle }}</span>
                                </div>
                                <div class="mz-cinema-bar__actions">
                                    <button type="button" class="mz-ctrl-btn mz-ctrl-btn--icon" id="mzPreviewRewind" title="Rewind 10 seconds" aria-label="Rewind 10 seconds">
                                        <i class="fa-solid fa-rotate-left"></i>
                                    </button>
                                    <button type="button" class="mz-ctrl-btn mz-ctrl-btn--icon" id="mzPreviewForward" title="Forward 10 seconds" aria-label="Forward 10 seconds">
                                        <i class="fa-solid fa-rotate-right"></i>
                                    </button>
                                    <select id="mzPreviewSpeed" class="mz-ctrl-select" title="Playback speed" aria-label="Playback speed">
                                        <option value="0.75">0.75&times;</option>
                                        <option value="1" selected>1&times;</option>
                                        <option value="1.25">1.25&times;</option>
                                        <option value="1.5">1.5&times;</option>
                                        <option value="2">2&times;</option>
                                    </select>
                                    <select id="mzPreviewQuality" class="mz-ctrl-select d-none" title="Video quality" aria-label="Video quality">
                                        <option value="auto" selected>Auto &middot; HD</option>
                                    </select>
                                    <button type="button" class="mz-ctrl-btn" id="mzInlineShareBtn" title="Share course preview">
                                        <i class="fa-solid fa-share-nodes"></i>
                                        <span>Share</span>
                                    </button>
                                    <button type="button" class="mz-ctrl-btn" id="mzInlineEmbedBtn" title="Get embed code">
                                        <i class="fa-solid fa-code"></i>
                                        <span>Embed</span>
                                    </button>
                                    <button type="button" class="mz-ctrl-btn mz-ctrl-btn--icon" id="mzInlineCloseBtn" title="Close preview" aria-label="Close preview">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Inline YouTube-Style Share & Embed Tray (API-driven, zero hardcoded URLs) -->
                            <div id="mzShareEmbedTray" class="mz-share-tray d-none">
                                <div class="mz-share-tray__head">
                                    <div class="mz-share-tabs" role="tablist">
                                        <button type="button" class="mz-share-tab is-active" data-share-tab="link">
                                            <i class="fa-solid fa-link me-1"></i> Share Link
                                        </button>
                                        <button type="button" class="mz-share-tab" data-share-tab="embed" id="mzEmbedTabBtn">
                                            <i class="fa-solid fa-code me-1"></i> Embed Video
                                        </button>
                                    </div>
                                    <button type="button" class="mz-ctrl-btn mz-ctrl-btn--icon" id="mzCloseShareTray" aria-label="Close share options">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>

                                <div id="mzSharePaneLink">
                                    <div class="mz-share-input-group">
                                        <input type="text" id="mzShareLinkInput" class="mz-share-input" readonly value="{{ route('courses.show', $course->id) }}">
                                        <button type="button" class="mz-share-copy-btn" id="mzCopyShareLinkBtn">
                                            <i class="fa-regular fa-copy me-1"></i> Copy Link
                                        </button>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-2">
                                        <label class="d-inline-flex align-items-center gap-2 small text-white-50 mb-0" id="mzStartAtWrap" style="cursor:pointer;">
                                            <input type="checkbox" id="mzShareStartAtCheck" class="form-check-input mt-0">
                                            <span>Start at <strong class="text-white" id="mzStartAtLabel">0:00</strong></span>
                                        </label>
                                        <span class="small text-white-50">Share directly with friends or colleagues</span>
                                    </div>
                                    <div class="mz-share-socials" id="mzSocialShareLinks"></div>
                                </div>

                                <div id="mzSharePaneEmbed" class="d-none">
                                    <div class="mz-share-input-group">
                                        <textarea id="mzEmbedCodeTextarea" class="mz-embed-textarea" readonly></textarea>
                                        <button type="button" class="mz-share-copy-btn" id="mzCopyEmbedCodeBtn">
                                            <i class="fa-regular fa-copy me-1"></i> Copy Code
                                        </button>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-2">
                                        <label class="d-inline-flex align-items-center gap-2 small text-white-50 mb-0" style="cursor:pointer;">
                                            <input type="checkbox" id="mzEmbedStartAtCheck" class="form-check-input mt-0">
                                            <span>Start embedded video at <strong class="text-white" id="mzEmbedStartAtLabel">0:00</strong></span>
                                        </label>
                                        <span class="small text-white-50">Paste into any website, blog, or learning portal</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Mobile Instant Checkout Card (Directly Below Preview Video Frame on Mobile Devices) -->
                        <div class="mz-mobile-checkout-card d-lg-none" id="mzMobileCheckoutCard">
                            <div class="mz-mobile-checkout-card__top">
                                <div class="maarifazone-cd-sidebar__price-row mb-0">
                                    @if($isFree)
                                        <span class="maarifazone-cd-sidebar__price is-free">{{ __('frontend.free') }}</span>
                                    @elseif($hasDiscount)
                                        <span class="maarifazone-cd-sidebar__price">{{ $course->formatPrice($course->sale_price, 2, 'symbol') }}</span>
                                        <span class="maarifazone-cd-sidebar__price-old">{{ $course->formatPrice($course->regular_price, 2, 'symbol') }}</span>
                                    @else
                                        <span class="maarifazone-cd-sidebar__price">{{ $course->formatPrice($course->regular_price, 2, 'symbol') }}</span>
                                    @endif
                                </div>
                                <span class="text-muted small">
                                    <i class="fa-solid fa-shield-halved me-1"></i>{{ __('frontend.instant_access') }}
                                </span>
                            </div>

                            @if($isEnrolled)
                                <a href="{{ route('student.courses.access', $course->id) }}" class="maarifazone-cd-sidebar__btn-primary mb-0" style="background: #10b981;">
                                    <i class="fa-solid fa-circle-check"></i> {{ __('frontend.already_enrolled') }}
                                </a>
                            @else
                                <a href="{{ route('student.courses.access', $course->id) }}" class="maarifazone-cd-sidebar__btn-primary mb-0">
                                    <i class="fa-solid fa-play-circle"></i>
                                    {{ __('frontend.enroll_now') }}
                                </a>
                            @endif

                            <div class="mz-mobile-checkout-card__secondary">
                                <button type="button" class="maarifazone-cd-sidebar__btn-outline" onclick="ToastMagic?.info('{{ __('frontend.wishlist') }}');">
                                    <i class="fa-regular fa-heart"></i> {{ __('frontend.wishlist') }}
                                </button>
                                <a href="{{ route('courses.checkout', $course->id) }}" class="maarifazone-cd-sidebar__gift">
                                    <i class="fa-solid fa-gift"></i> {{ __('frontend.gift_course') }}
                                </a>
                            </div>
                        </div>

                        <!-- Course Details Header (Positioned Below Preview Video) -->
                        <div class="maarifazone-cd-header">
                            <h1 class="maarifazone-cd-title">
                                {{ $course->title }}
                                @if($course->is_live_course)
                                    <span class="badge bg-danger ms-2" style="font-size: 12px; vertical-align: middle;">
                                        <i class="fas fa-broadcast-tower me-1"></i> {{ __('frontend.live') }}
                                    </span>
                                @endif
                            </h1>

                            <p class="maarifazone-cd-subtitle">
                                {{ Str::limit(trim(strip_tags($course->description)), 200) }}
                            </p>

                            <div class="maarifazone-cd-meta-row">
                                <span class="maarifazone-cd-rating">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="fa-solid fa-star {{ $i <= $roundedRating ? 'is-gold' : 'is-muted' }}"></i>
                                    @endfor
                                    <span class="maarifazone-cd-rating-val">{{ number_format($displayRating, 1) }}</span>
                                    <span class="text-muted small">({{ $totalReviews }} {{ $totalReviews === 1 ? 'review' : 'reviews' }})</span>
                                </span>

                                <span class="maarifazone-cd-meta-pill">
                                    <i class="fa-solid fa-user-group"></i> {{ number_format($studentsCount) }} scholars
                                </span>

                                <span class="maarifazone-cd-meta-pill">
                                    <i class="fa-solid fa-signal"></i> {{ ucfirst($course->difficulty ?? 'Beginner') }}
                                </span>

                                <span class="maarifazone-cd-meta-pill">
                                    <i class="fa-solid fa-globe"></i> {{ strtoupper(substr($course->language ?? 'EN', 0, 2)) }}
                                </span>

                                <div class="maarifazone-cd-author-pill">
                                    @if(!empty($course->instructor->avatar))
                                        <img src="{{ $course->instructor->profile_photo_url }}" alt="{{ $instructorName }}" class="maarifazone-cd-author-avatar">
                                    @else
                                        <span class="maarifazone-cd-author-initials">{{ $instructorInitials ?: 'IN' }}</span>
                                    @endif
                                    <span>Taught by <strong>{{ $instructorName }}</strong></span>
                                </div>
                            </div>
                        </div>

                        <!-- Card: What you'll learn -->
                        <div class="maarifazone-cd-card">
                            <h2 class="maarifazone-cd-card__title">{{ __('frontend.what_learn') }}</h2>
                            <ul class="maarifazone-cd-learn-grid">
                                @foreach($objectivesList as $objective)
                                    <li>
                                        <i class="fa-solid fa-circle-check"></i>
                                        <span>{{ $objective }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <!-- Card: Requirements -->
                        <div class="maarifazone-cd-card">
                            <h2 class="maarifazone-cd-card__title">{{ __('frontend.requirements') }}</h2>
                            <ul class="maarifazone-cd-req-list">
                                @foreach($requirementsList as $req)
                                    <li>{{ $req }}</li>
                                @endforeach
                            </ul>
                        </div>

                        <!-- Card: Description -->
                        <div class="maarifazone-cd-card">
                            <h2 class="maarifazone-cd-card__title">{{ __('frontend.description') }}</h2>
                            <div class="maarifazone-cd-desc">
                                {!! $course->description ?? '<p>' . __('frontend.no_description') . '</p>' !!}
                            </div>
                        </div>

                        <!-- Card: Course Content -->
                        <div class="maarifazone-cd-card" id="courseContentCard">
                            <div class="maarifazone-cd-card__header">
                                <h2 class="maarifazone-cd-card__title">Course Content</h2>
                                <span class="maarifazone-cd-card__summary-meta">
                                    {{ $course->topics->count() }} {{ $course->topics->count() === 1 ? 'section' : 'sections' }} &bull; {{ $lessonCount }} {{ $lessonCount === 1 ? 'lesson' : 'lessons' }} &bull; {{ $formattedDuration }}
                                </span>
                            </div>

                            @if($course->topics->count() > 0)
                                <div class="maarifazone-cd-curriculum" id="courseCurriculumAccordion">
                                    @foreach($course->topics as $topicIndex => $topic)
                                        <div class="maarifazone-cd-section">
                                            <button class="maarifazone-cd-section__btn {{ $topicIndex === 0 ? '' : 'collapsed' }}"
                                                    type="button"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#cdTopicCollapse{{ $topic->id }}"
                                                    aria-expanded="{{ $topicIndex === 0 ? 'true' : 'false' }}"
                                                    aria-controls="cdTopicCollapse{{ $topic->id }}">
                                                <span class="maarifazone-cd-section__title">
                                                    {{ $topic->title }}
                                                    @if($topic->is_free)
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0 ms-2" style="font-size: 11px;"><i class="fa-solid fa-gift me-1"></i>Free Topic</span>
                                                    @elseif($topic->price > 0)
                                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-0 ms-2" style="font-size: 11px;">TZS {{ number_format($topic->price) }}</span>
                                                    @endif
                                                </span>
                                                <span class="maarifazone-cd-section__meta align-items-center">
                                                    @if(!$isEnrolled && $topic->price > 0)
                                                        <a href="{{ route('courses.checkout', ['id' => $course->id, 'topic_id' => $topic->id]) }}" class="btn btn-sm btn-outline-primary py-0 px-2 me-2" style="font-size: 11px; font-weight: 600; border-radius: 6px;" onclick="event.stopPropagation();">
                                                            Buy Topic Only (TZS {{ number_format($topic->price) }})
                                                        </a>
                                                    @endif
                                                    <span>{{ $topic->lessons->count() }} {{ $topic->lessons->count() === 1 ? 'lesson' : 'lessons' }}</span>
                                                    <i class="fa-solid fa-chevron-down maarifazone-cd-section__chevron"></i>
                                                </span>
                                            </button>

                                            <div id="cdTopicCollapse{{ $topic->id }}" class="collapse {{ $topicIndex === 0 ? 'show' : '' }}">
                                                <ul class="maarifazone-cd-lessons">
                                                    @foreach($topic->lessons as $lessonIdx => $lesson)
                                                        @php
                                                            $lVideoAsset = $lesson->videoMediaAsset;
                                                            $lDocAsset = $lesson->attachmentMediaAsset;
                                                            $lHlsUrl = ($lVideoAsset && $lVideoAsset->isHlsReady()) ? route('media.hls.playlist', ['uuid' => $lVideoAsset->uuid]) : '';
                                                            $lStreamUrl = $lVideoAsset
                                                                ? route('media.stream', ['uuid' => $lVideoAsset->uuid])
                                                                : ($lesson->video_path ? url('/api/video/stream?path=' . urlencode(ltrim($lesson->video_path, '/'))) : '');
                                                            $isLessonOpenPreview = $isFree || $lesson->is_preview || $lesson->is_free || $topic->is_free;
                                                            $canPlayPreview = ($isLessonOpenPreview || $isEnrolled) && (!empty($lHlsUrl) || !empty($lStreamUrl));
                                                            $canViewPreviewDoc = ($isLessonOpenPreview || $isEnrolled) && $lDocAsset !== null;
                                                            $lessonMins = (int) ($lesson->duration ?: 15);
                                                            $lType = $lesson->lesson_type ?: 'video';
                                                            $lIcon = match($lType) {
                                                                'text' => 'fa-regular fa-file-lines text-info',
                                                                'pdf' => 'fa-solid fa-file-pdf text-danger',
                                                                'ppt' => 'fa-solid fa-file-powerpoint text-warning',
                                                                'attachment' => 'fa-solid fa-paperclip text-secondary',
                                                                'live' => 'fa-solid fa-satellite-dish text-danger',
                                                                default => 'fa-solid fa-circle-play text-warning',
                                                            };
                                                        @endphp
                                                        <li class="maarifazone-cd-lesson-item">
                                                            <div class="maarifazone-cd-lesson-item__left">
                                                                @if($isLessonOpenPreview || $isEnrolled)
                                                                    <i class="{{ $lIcon }} maarifazone-cd-lesson-item__icon-play"></i>
                                                                @else
                                                                    <i class="fa-solid fa-lock maarifazone-cd-lesson-item__icon-lock"></i>
                                                                @endif

                                                                @if($canPlayPreview)
                                                                    <a href="javascript:void(0)"
                                                                       class="maarifazone-cd-lesson-item__name mz-native-preview-trigger"
                                                                       data-asset-uuid="{{ $lVideoAsset?->uuid ?? '' }}"
                                                                       data-config-url="{{ $lVideoAsset ? route('media.player.config', ['uuid' => $lVideoAsset->uuid]) : '' }}"
                                                                       data-hls-url="{{ $lHlsUrl }}"
                                                                       data-stream-url="{{ $lStreamUrl }}"
                                                                       data-preview-title="{{ $lesson->title }}"
                                                                       data-scroll-to-player="1">
                                                                        {{ $lesson->title }}
                                                                    </a>
                                                                @elseif($canViewPreviewDoc)
                                                                    <a href="{{ route('media.document', ['uuid' => $lDocAsset->uuid]) }}"
                                                                       target="_blank" rel="noopener"
                                                                       class="maarifazone-cd-lesson-item__name">
                                                                        {{ $lesson->title }}
                                                                    </a>
                                                                @else
                                                                    <span class="maarifazone-cd-lesson-item__name">{{ $lesson->title }}</span>
                                                                @endif

                                                                @if($isLessonOpenPreview && !$isFree)
                                                                    <span class="maarifazone-cd-lesson-item__preview-badge">{{ __('frontend.preview') }}</span>
                                                                @endif

                                                                @if(!$topic->is_free && $lesson->price > 0)
                                                                    <span class="badge bg-light text-muted border ms-2" style="font-size: 10px;">TZS {{ number_format($lesson->price) }}</span>
                                                                @endif
                                                            </div>

                                                            <span class="maarifazone-cd-lesson-item__duration">{{ $lessonMins }}m</span>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-muted small mb-0">{{ __('frontend.no_curriculum') }}</p>
                            @endif
                        </div>

                        <!-- Card: Instructor -->
                        <div class="maarifazone-cd-card">
                            <h2 class="maarifazone-cd-card__title">{{ __('frontend.instructor') }}</h2>
                            @if($course->instructor)
                                <div class="maarifazone-cd-instructor">
                                    @if(!empty($course->instructor->avatar))
                                        <img src="{{ $course->instructor->profile_photo_url }}" alt="{{ $instructorName }}" class="maarifazone-cd-instructor__avatar">
                                    @else
                                        <span class="maarifazone-cd-instructor__initials">{{ $instructorInitials ?: 'IN' }}</span>
                                    @endif
                                    <div>
                                        <a href="{{ route('instructors.show', $course->instructor->id) }}" class="maarifazone-cd-instructor__name">
                                            {{ $instructorName }}
                                        </a>
                                        <div class="maarifazone-cd-instructor__role">
                                            {{ $course->instructor->specialization ?? 'Senior Instructor & Subject Matter Expert' }}
                                        </div>
                                        <p class="maarifazone-cd-instructor__bio">
                                            {{ $course->instructor->bio ?: __('frontend.instr_fallback_bio') }}
                                        </p>
                                    </div>
                                </div>
                            @else
                                <p class="text-muted small mb-0">{{ __('frontend.instr_not_available') }}</p>
                            @endif
                        </div>

                        <!-- Card: Student Reviews -->
                        <div class="maarifazone-cd-card">
                            <h2 class="maarifazone-cd-card__title">Student Reviews</h2>

                            @if($totalReviews > 0)
                                <div class="maarifazone-cd-reviews-list">
                                    @foreach($reviews as $revIdx => $review)
                                        @php
                                            $revUserName = $review->user->name ?? 'Student';
                                            $revInitials = collect(explode(' ', trim($revUserName)))
                                                ->filter()
                                                ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                                ->take(2)
                                                ->implode('');
                                            $bgColor = $avatarPalette[$revIdx % count($avatarPalette)];
                                        @endphp
                                        <div class="maarifazone-cd-review-item">
                                            @if(!empty($review->user->avatar))
                                                <img src="{{ $review->user->profile_photo_url }}" alt="{{ $revUserName }}" class="maarifazone-cd-review-item__avatar">
                                            @else
                                                <span class="maarifazone-cd-review-item__initials" style="background: {{ $bgColor }};">
                                                    {{ $revInitials ?: 'ST' }}
                                                </span>
                                            @endif
                                            <div class="flex-grow-1">
                                                <div class="maarifazone-cd-review-item__top">
                                                    <span class="maarifazone-cd-review-item__name">{{ $revUserName }}</span>
                                                    <span class="maarifazone-cd-review-item__stars">
                                                        @for($s = 1; $s <= 5; $s++)
                                                            <i class="fa-solid fa-star {{ $s <= $review->rating ? 'is-gold' : 'is-muted' }}"></i>
                                                        @endfor
                                                    </span>
                                                    <span class="maarifazone-cd-review-item__date">{{ $review->created_at->diffForHumans() }}</span>
                                                </div>
                                                @if($review->comment)
                                                    <p class="maarifazone-cd-review-item__comment">{{ $review->comment }}</p>
                                                @endif

                                                @if($review->replies && $review->replies->where('is_instructor', true)->count() > 0)
                                                    @foreach($review->replies->where('is_instructor', true) as $reply)
                                                        <div class="mt-2 p-2 rounded" style="background: #f8fafc; border-left: 3px solid var(--theme);">
                                                            <div class="small fw-bold" style="color: var(--theme);">
                                                                <i class="fa-solid fa-chalkboard-user me-1"></i> {{ __('frontend.instr_response') }}
                                                            </div>
                                                            <p class="small text-muted mb-0 mt-1">{{ $reply->reply }}</p>
                                                        </div>
                                                    @endforeach
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-muted small mb-0">{{ __('frontend.no_reviews_yet') }}</p>
                            @endif

                            <!-- Review Form for Enrolled Students -->
                            @if($canReview && !$userReview)
                                <div class="mt-4 pt-3 border-top">
                                    <h5 class="fw-bold mb-3" style="font-size: 14px;">{{ __('frontend.write_review') }}</h5>
                                    <form action="{{ route('courses.reviews.store', $course->id) }}" method="POST" id="reviewForm">
                                        @csrf
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Rating <span class="text-danger">*</span></label>
                                            <div class="rating-input" style="display: flex; gap: 5px; font-size: 22px; cursor: pointer;">
                                                @for($i = 1; $i <= 5; $i++)
                                                    <i class="fas fa-star rating-star" data-rating="{{ $i }}" style="color: #cbd5e1; transition: color 0.2s;"></i>
                                                @endfor
                                            </div>
                                            <input type="hidden" name="rating" id="ratingInput" value="" required>
                                            <small class="text-danger d-none" id="ratingError">{{ __('frontend.select_rating_error') }}</small>
                                        </div>
                                        <div class="mb-3">
                                            <textarea name="comment" id="comment" class="form-control form-control-sm" rows="3" placeholder="{{ __('frontend.share_experience') }}"></textarea>
                                        </div>
                                        <button type="submit" class="maarifazone-cd-sidebar__btn-primary" style="width: auto; padding: 0 20px; height: 38px;">
                                            <i class="fa-solid fa-paper-plane"></i> {{ __('frontend.submit_review') }}
                                        </button>
                                    </form>
                                </div>
                            @elseif($canReview && $userReview)
                                <div class="mt-4 pt-3 border-top">
                                    <h5 class="fw-bold mb-3" style="font-size: 14px;">{{ __('frontend.your_review') }}</h5>
                                    <form action="{{ route('courses.reviews.update', [$course->id, $userReview->id]) }}" method="POST" id="reviewForm">
                                        @csrf
                                        @method('PUT')
                                        <div class="mb-3">
                                            <div class="rating-input" style="display: flex; gap: 5px; font-size: 22px; cursor: pointer;">
                                                @for($i = 1; $i <= 5; $i++)
                                                    <i class="fas fa-star rating-star" data-rating="{{ $i }}" style="color: {{ $i <= $userReview->rating ? '#f59e0b' : '#cbd5e1' }}; transition: color 0.2s;"></i>
                                                @endfor
                                            </div>
                                            <input type="hidden" name="rating" id="ratingInput" value="{{ $userReview->rating }}" required>
                                        </div>
                                        <div class="mb-3">
                                            <textarea name="comment" id="comment" class="form-control form-control-sm" rows="3">{{ $userReview->comment }}</textarea>
                                        </div>
                                        <button type="submit" class="maarifazone-cd-sidebar__btn-primary" style="width: auto; padding: 0 20px; height: 38px;">
                                            <i class="fa-solid fa-save"></i> {{ __('frontend.update_review') }}
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Right Column: Sticky Purchase & Includes Sidebar -->
                    <div class="col-lg-4">
                        <aside class="maarifazone-cd-sidebar">
                            <div class="maarifazone-cd-sidebar__price-row">
                                @if($isFree)
                                    <span class="maarifazone-cd-sidebar__price is-free">{{ __('frontend.free') }}</span>
                                @elseif($hasDiscount)
                                    <span class="maarifazone-cd-sidebar__price">{{ $course->formatPrice($course->sale_price, 2, 'symbol') }}</span>
                                    <span class="maarifazone-cd-sidebar__price-old">{{ $course->formatPrice($course->regular_price, 2, 'symbol') }}</span>
                                @else
                                    <span class="maarifazone-cd-sidebar__price">{{ $course->formatPrice($course->regular_price, 2, 'symbol') }}</span>
                                @endif
                            </div>

                            <div class="maarifazone-cd-sidebar__subnote">
                                <i class="fa-solid fa-shield-halved"></i>
                                <span>{{ __('frontend.full_lifetime_instant') }}</span>
                            </div>

                            @if($isEnrolled)
                                <a href="{{ route('student.courses.access', $course->id) }}" class="maarifazone-cd-sidebar__btn-primary" style="background: #10b981;">
                                    <i class="fa-solid fa-circle-check"></i> {{ __('frontend.already_enrolled') }}
                                </a>
                            @else
                                <a href="{{ route('student.courses.access', $course->id) }}" class="maarifazone-cd-sidebar__btn-primary">
                                    <i class="fa-solid fa-play-circle"></i>
                                    {{ __('frontend.enroll_now') }}
                                </a>
                            @endif

                            <button type="button" class="maarifazone-cd-sidebar__btn-outline" onclick="ToastMagic?.info('{{ __('frontend.wishlist') }}');">
                                <i class="fa-regular fa-heart"></i> {{ __('frontend.add_to_wishlist') }}
                            </button>

                            <a href="{{ route('courses.checkout', $course->id) }}" class="maarifazone-cd-sidebar__gift">
                                <i class="fa-solid fa-gift"></i> {{ __('frontend.gift_course_friend') }}
                            </a>

                            <div class="maarifazone-cd-sidebar__divider"></div>

                            <div class="maarifazone-cd-sidebar__includes-title">{{ mb_strtoupper(__('frontend.this_course_includes')) }}</div>
                            <ul class="maarifazone-cd-sidebar__includes-list">
                                <li>
                                    <i class="fa-solid fa-laptop-file"></i>
                                    <span>{{ __('frontend.online_maarifa_learning') }}</span>
                                </li>
                                <li>
                                    <i class="fa-regular fa-circle-play"></i>
                                    <span>{{ $lessonCount }} {{ $lessonCount === 1 ? __('frontend.lesson_singular') : __('frontend.lesson_plural') }}</span>
                                </li>
                                <li>
                                    <i class="fa-regular fa-clock"></i>
                                    <span>{{ $formattedDuration }} total duration</span>
                                </li>
                                <li>
                                    <i class="fa-solid fa-signal"></i>
                                    <span>{{ ucfirst($course->difficulty ?? 'Beginner') }} level</span>
                                </li>
                                <li>
                                    <i class="fa-solid fa-comments"></i>
                                    <span>Course discussions &amp; study community</span>
                                </li>
                                <li>
                                    <i class="fa-solid fa-infinity"></i>
                                    <span>Full lifetime access</span>
                                </li>
                            </ul>
                        </aside>
                    </div>
                </div>

                <!-- 3. Related Courses Section -->
                @if(isset($relatedCourses) && $relatedCourses->count() > 0)
                    <div class="maarifazone-cd-related">
                        <div class="maarifazone-cd-related__eyebrow">MORE LIKE THIS</div>
                        <h2 class="maarifazone-cd-related__title">Related Courses</h2>
                        <div class="row g-4">
                            @include('courses.partials.course-list', ['courses' => $relatedCourses])
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/front/js/video.min.js') }}"></script>
        <script src="{{ asset('assets/front/js/videojs-http-streaming.min.js') }}"></script>
        <script>
            $(document).ready(function() {
                const heroCard = document.getElementById('mzCourseHeroCard');
                const posterState = document.getElementById('mzHeroPosterState');
                const playerWrap = document.getElementById('mzInlinePlayerWrap');
                const controlBar = document.getElementById('mzInlineControlBar');
                const nowPlayingEl = document.getElementById('mzInlineNowPlaying');
                const qualitySelect = document.getElementById('mzPreviewQuality');
                const shareTray = document.getElementById('mzShareEmbedTray');
                const shareLinkInput = document.getElementById('mzShareLinkInput');
                const embedTextarea = document.getElementById('mzEmbedCodeTextarea');
                const socialLinksWrap = document.getElementById('mzSocialShareLinks');
                const embedTabBtn = document.getElementById('mzEmbedTabBtn');

                let mzPreviewVjs = null;
                let activePlayerMeta = {
                    uuid: heroCard?.dataset.defaultAssetUuid || '',
                    title: heroCard?.dataset.courseTitle || 'Course Preview',
                    share_url: heroCard?.dataset.courseUrl || window.location.href,
                    embed_url: '',
                    embed_code: '',
                    can_embed: false,
                    resolutions: [],
                };

                function formatSeconds(sec) {
                    const s = Math.max(0, Math.floor(sec || 0));
                    const m = Math.floor(s / 60);
                    const r = s % 60;
                    return m + ':' + String(r).padStart(2, '0');
                }

                function disposeInlinePlayer() {
                    if (mzPreviewVjs) {
                        try { mzPreviewVjs.dispose(); } catch (e) {}
                        mzPreviewVjs = null;
                    }
                    if (playerWrap) {
                        playerWrap.innerHTML = '';
                        playerWrap.classList.add('d-none');
                    }
                    if (posterState) posterState.classList.remove('d-none');
                    if (controlBar) controlBar.classList.add('d-none');
                }
                window.mzStopHeroPreviewPlayer = disposeInlinePlayer;

                function populateQualityMenu(resolutions) {
                    if (!qualitySelect) return;
                    const list = Array.isArray(resolutions) ? resolutions : [];
                    qualitySelect.innerHTML = '<option value="auto" selected>Auto &middot; HD</option>';
                    if (list.length > 0) {
                        [...list].reverse().forEach(function(label) {
                            const h = parseInt(String(label).replace(/[^0-9]/g, ''), 10);
                            if (h > 0) {
                                const opt = document.createElement('option');
                                opt.value = String(h);
                                opt.textContent = label + (h >= 1080 ? ' Full HD' : (h >= 720 ? ' HD' : ''));
                                qualitySelect.appendChild(opt);
                            }
                        });
                        qualitySelect.classList.remove('d-none');
                    } else {
                        qualitySelect.classList.add('d-none');
                    }
                }

                function refreshShareAndEmbedUI() {
                    const currentSec = mzPreviewVjs ? Math.floor(mzPreviewVjs.currentTime() || 0) : 0;
                    const formatted = formatSeconds(currentSec);
                    $('#mzStartAtLabel, #mzEmbedStartAtLabel').text(formatted);

                    const useShareTime = $('#mzShareStartAtCheck').is(':checked') && currentSec > 0;
                    const useEmbedTime = $('#mzEmbedStartAtCheck').is(':checked') && currentSec > 0;

                    let shareUrl = activePlayerMeta.share_url || window.location.href;
                    if (useShareTime) {
                        const u = new URL(shareUrl, window.location.origin);
                        u.searchParams.set('t', String(currentSec));
                        shareUrl = u.toString();
                    }
                    if (shareLinkInput) shareLinkInput.value = shareUrl;

                    if (activePlayerMeta.can_embed && activePlayerMeta.embed_url) {
                        if (embedTabBtn) embedTabBtn.classList.remove('d-none');
                        let embedUrl = activePlayerMeta.embed_url;
                        if (useEmbedTime) {
                            const eu = new URL(embedUrl, window.location.origin);
                            eu.searchParams.set('t', String(currentSec));
                            embedUrl = eu.toString();
                        }
                        const safeTitle = String(activePlayerMeta.title || 'Course Preview').replace(/"/g, '&quot;');
                        if (embedTextarea) {
                            embedTextarea.value = '<iframe src="' + embedUrl + '" title="' + safeTitle + '" width="100%" height="450" style="border:0;border-radius:12px;overflow:hidden;" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen loading="lazy"></iframe>';
                        }
                    } else if (embedTabBtn) {
                        embedTabBtn.classList.add('d-none');
                    }

                    if (socialLinksWrap) {
                        const encUrl = encodeURIComponent(shareUrl);
                        const encText = encodeURIComponent('Check out "' + (activePlayerMeta.title || 'this course') + '" on ' + (activePlayerMeta.brand || 'Maarifa'));
                        socialLinksWrap.innerHTML =
                            '<a class="mz-social-chip" target="_blank" rel="noopener" href="https://wa.me/?text=' + encText + '%20' + encUrl + '"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>' +
                            '<a class="mz-social-chip" target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?text=' + encText + '&url=' + encUrl + '"><i class="fa-brands fa-x-twitter"></i> X</a>' +
                            '<a class="mz-social-chip" target="_blank" rel="noopener" href="https://www.linkedin.com/sharing/share-offsite/?url=' + encUrl + '"><i class="fa-brands fa-linkedin-in"></i> LinkedIn</a>' +
                            '<a class="mz-social-chip" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u=' + encUrl + '"><i class="fa-brands fa-facebook-f"></i> Facebook</a>' +
                            '<a class="mz-social-chip" href="mailto:?subject=' + encText + '&body=' + encUrl + '"><i class="fa-regular fa-envelope"></i> Email</a>';
                    }
                }

                async function fetchPlayerMeta(configUrl, fallback) {
                    if (!configUrl) return fallback;
                    try {
                        const resp = await fetch(configUrl, {
                            credentials: 'same-origin',
                            headers: { 'Accept': 'application/json' },
                        });
                        if (resp.ok) {
                            const data = await resp.json();
                            return Object.assign({}, fallback, data);
                        }
                    } catch (e) {}
                    return fallback;
                }

                function mountInlinePlayerSync(meta, opts) {
                    if (!playerWrap || (!meta.hls_url && !meta.stream_url)) return;

                    activePlayerMeta = meta;

                    if (opts.scrollToPlayer && heroCard) {
                        heroCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }

                    disposeInlinePlayer();
                    if (typeof window.mzStopAllCardPlayers === 'function') {
                        window.mzStopAllCardPlayers(null);
                    }

                    if (posterState) posterState.classList.add('d-none');
                    playerWrap.classList.add('is-autostarting');
                    playerWrap.classList.remove('d-none');
                    if (controlBar) controlBar.classList.remove('d-none');
                    if (nowPlayingEl) nowPlayingEl.textContent = meta.title || 'Course Preview';
                    populateQualityMenu(meta.resolutions);
                    refreshShareAndEmbedUI();

                    const videoEl = document.createElement('video');
                    videoEl.id = 'mz-inline-preview-video';
                    videoEl.className = 'video-js vjs-default-skin vjs-big-play-centered';
                    videoEl.setAttribute('controls', '');
                    videoEl.setAttribute('preload', 'auto');
                    videoEl.setAttribute('playsinline', '');
                    videoEl.setAttribute('webkit-playsinline', '');
                    videoEl.setAttribute('x5-playsinline', 'true');
                    videoEl.setAttribute('x5-video-player-type', 'h5');
                    videoEl.playsInline = true;
                    if (meta.poster) videoEl.setAttribute('poster', meta.poster);
                    playerWrap.appendChild(videoEl);

                    const sources = [];
                    if (meta.hls_url) sources.push({ src: meta.hls_url, type: 'application/x-mpegURL' });
                    if (meta.stream_url) sources.push({ src: meta.stream_url, type: 'video/mp4' });

                    mzPreviewVjs = videojs(videoEl, {
                        controls: true,
                        autoplay: true,
                        playsinline: true,
                        nativeControlsForTouch: false,
                        preload: 'auto',
                        playbackRates: [0.75, 1, 1.25, 1.5, 2],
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
                        sources: sources,
                    });

                    // Start synchronously inside user tap gesture (mobile Safari/Chrome inline playback)
                    const playPromise = mzPreviewVjs.play();
                    if (playPromise && typeof playPromise.catch === 'function') {
                        playPromise.catch(function() {
                            if (mzPreviewVjs && !mzPreviewVjs.isDisposed()) {
                                mzPreviewVjs.muted(true);
                                mzPreviewVjs.play().catch(function() {
                                    playerWrap.classList.remove('is-autostarting');
                                });
                            }
                        });
                    }

                    mzPreviewVjs.on('playing', function() {
                        playerWrap.classList.remove('is-autostarting');
                    });

                    if (opts.startAt && opts.startAt > 0) {
                        mzPreviewVjs.one('loadedmetadata', function() {
                            if (mzPreviewVjs && mzPreviewVjs.duration() > opts.startAt) {
                                mzPreviewVjs.currentTime(opts.startAt);
                            }
                        });
                    }

                    mzPreviewVjs.on('timeupdate', function() {
                        if (shareTray && !shareTray.classList.contains('d-none')) {
                            refreshShareAndEmbedUI();
                        }
                    });

                    mzPreviewVjs.on('error', function() {
                        if (meta.hls_url && meta.stream_url && mzPreviewVjs && mzPreviewVjs.currentSrc() !== meta.stream_url) {
                            mzPreviewVjs.error(null);
                            mzPreviewVjs.src({ src: meta.stream_url, type: 'video/mp4' });
                            mzPreviewVjs.play().catch(function() {});
                        }
                    });

                    $('#mzPreviewSpeed').val('1');
                }

                function startInlinePreview(opts) {
                    if (!playerWrap) return;

                    const immediateMeta = {
                        uuid: opts.uuid || '',
                        title: opts.title || heroCard?.dataset.courseTitle || 'Course Preview',
                        poster: posterState?.querySelector('img')?.getAttribute('src') || '',
                        hls_url: opts.hlsUrl || '',
                        stream_url: opts.streamUrl || '',
                        share_url: heroCard?.dataset.courseUrl || window.location.href,
                        embed_url: '',
                        can_embed: false,
                        resolutions: [],
                    };

                    if (immediateMeta.hls_url || immediateMeta.stream_url) {
                        // Zero-delay synchronous mount inside user tap gesture
                        mountInlinePlayerSync(immediateMeta, opts);
                        // Non-blocking background hydration for quality list & Share/Embed URLs
                        if (opts.configUrl) {
                            fetchPlayerMeta(opts.configUrl, immediateMeta).then(function(enriched) {
                                activePlayerMeta = enriched;
                                if (nowPlayingEl && enriched.title) nowPlayingEl.textContent = enriched.title;
                                populateQualityMenu(enriched.resolutions);
                                refreshShareAndEmbedUI();
                            });
                        }
                        return;
                    }

                    // Fallback for deep-linked ?preview=uuid where initial URLs weren't in DOM
                    if (opts.configUrl) {
                        fetchPlayerMeta(opts.configUrl, immediateMeta).then(function(enriched) {
                            mountInlinePlayerSync(enriched, opts);
                        });
                    }
                }

                function openShareTray(tab) {
                    const defaultConfigUrl = heroCard?.dataset.defaultConfigUrl || '';
                    const ensureMeta = (!activePlayerMeta.embed_url && defaultConfigUrl)
                        ? fetchPlayerMeta(defaultConfigUrl, activePlayerMeta).then(function(m) { activePlayerMeta = m; })
                        : Promise.resolve();

                    ensureMeta.then(function() {
                        refreshShareAndEmbedUI();
                        if (shareTray) shareTray.classList.remove('d-none');
                        switchShareTab(tab || 'link');
                    });
                }

                function switchShareTab(tab) {
                    $('.mz-share-tab').removeClass('is-active');
                    $('.mz-share-tab[data-share-tab="' + tab + '"]').addClass('is-active');
                    if (tab === 'embed') {
                        $('#mzSharePaneLink').addClass('d-none');
                        $('#mzSharePaneEmbed').removeClass('d-none');
                    } else {
                        $('#mzSharePaneEmbed').addClass('d-none');
                        $('#mzSharePaneLink').removeClass('d-none');
                    }
                }

                function copyTextWithFeedback(text, btnEl, defaultHtml) {
                    if (!text) return;
                    const done = function() {
                        btnEl.innerHTML = '<i class="fa-solid fa-check me-1"></i> Copied';
                        setTimeout(function() { btnEl.innerHTML = defaultHtml; }, 1800);
                    };
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(text).then(done).catch(done);
                    } else {
                        const tmp = document.createElement('textarea');
                        tmp.value = text;
                        document.body.appendChild(tmp);
                        tmp.select();
                        document.execCommand('copy');
                        document.body.removeChild(tmp);
                        done();
                    }
                }

                $(document).on('click', '.mz-native-preview-trigger', function(e) {
                    if ($(e.target).closest('#mzPosterShareBtn').length) return;
                    e.preventDefault();
                    e.stopPropagation();
                    startInlinePreview({
                        uuid: $(this).data('asset-uuid') || '',
                        configUrl: $(this).data('config-url') || '',
                        hlsUrl: $(this).data('hls-url') || '',
                        streamUrl: $(this).data('stream-url') || '',
                        title: $(this).data('preview-title') || '',
                        scrollToPlayer: Boolean($(this).data('scroll-to-player')),
                    });
                });

                $('#mzPreviewRewind').on('click', function() {
                    if (mzPreviewVjs) mzPreviewVjs.currentTime(Math.max(0, mzPreviewVjs.currentTime() - 10));
                });
                $('#mzPreviewForward').on('click', function() {
                    if (mzPreviewVjs) mzPreviewVjs.currentTime(mzPreviewVjs.currentTime() + 10);
                });
                $('#mzPreviewSpeed').on('change', function() {
                    if (mzPreviewVjs) mzPreviewVjs.playbackRate(parseFloat($(this).val()) || 1);
                });
                $('#mzPreviewQuality').on('change', function() {
                    if (!mzPreviewVjs) return;
                    const tech = mzPreviewVjs.tech && mzPreviewVjs.tech({ IWillNotUseThisInPlugins: true });
                    const vhs = tech && tech.vhs;
                    if (!vhs || !vhs.representations) return;
                    const val = $(this).val();
                    const isAuto = val === 'auto';
                    const wanted = parseInt(val, 10);
                    vhs.representations().forEach(function(rep) {
                        rep.enabled(isAuto ? true : Number(rep.height) === wanted);
                    });
                });

                $('#mzPosterShareBtn, #mzInlineShareBtn').on('click', function(e) {
                    e.stopPropagation();
                    openShareTray('link');
                });
                $('#mzInlineEmbedBtn').on('click', function(e) {
                    e.stopPropagation();
                    openShareTray('embed');
                });
                $('#mzCloseShareTray').on('click', function() {
                    if (shareTray) shareTray.classList.add('d-none');
                });
                $('#mzInlineCloseBtn').on('click', function() {
                    disposeInlinePlayer();
                    if (typeof window.mzStopAllCardPlayers === 'function') {
                        window.mzStopAllCardPlayers(null);
                    }
                    if (shareTray) shareTray.classList.add('d-none');
                });
                $(document).on('click', '.mz-share-tab', function() {
                    switchShareTab($(this).data('share-tab'));
                });
                $('#mzShareStartAtCheck, #mzEmbedStartAtCheck').on('change', refreshShareAndEmbedUI);
                $('#mzCopyShareLinkBtn').on('click', function() {
                    copyTextWithFeedback(shareLinkInput?.value || '', this, '<i class="fa-regular fa-copy me-1"></i> Copy Link');
                });
                $('#mzCopyEmbedCodeBtn').on('click', function() {
                    copyTextWithFeedback(embedTextarea?.value || '', this, '<i class="fa-regular fa-copy me-1"></i> Copy Code');
                });

                // Support deep-linked shared previews (?preview=<uuid>&t=<seconds>)
                const params = new URLSearchParams(window.location.search);
                const deepPreviewUuid = params.get('preview');
                const deepStartAt = parseInt(params.get('t') || '0', 10) || 0;
                if (deepPreviewUuid) {
                    const matchTrigger = $('.mz-native-preview-trigger[data-asset-uuid="' + deepPreviewUuid + '"]').first();
                    const deepConfigUrl = matchTrigger.length
                        ? (matchTrigger.data('config-url') || '')
                        : ('/media/' + encodeURIComponent(deepPreviewUuid) + '/player-config');
                    startInlinePreview({
                        uuid: deepPreviewUuid,
                        configUrl: deepConfigUrl,
                        hlsUrl: matchTrigger.data('hls-url') || '',
                        streamUrl: matchTrigger.data('stream-url') || '',
                        title: matchTrigger.data('preview-title') || '',
                        startAt: deepStartAt,
                    });
                }

                $('.rating-star').on('click', function() {
                    const rating = $(this).data('rating');
                    const container = $(this).closest('.rating-input');
                    const input = container.siblings('#ratingInput');
                    input.val(rating);

                    container.find('.rating-star').each(function() {
                        const starRating = $(this).data('rating');
                        $(this).css('color', starRating <= rating ? '#f59e0b' : '#cbd5e1');
                    });
                });
            });
        </script>
    @endpush
@endsection
