@php use Illuminate\Support\Str; @endphp
@extends('layouts.app')

@push('styles')
<style>
    /* ==========================================================================
       Home Page Redesign (Matching Modern LMS Reference Layout & Brand Palette)
       ========================================================================== */
    .maarifazone-home {
        font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        color: #0f172a;
        background-color: #ffffff;
    }

    /* 1. Neutral Modern Hero Section (Brand Aligned: Deep Slate / Crisp Off-White with Refined Amber Accents) */
    .maarifazone-home-hero {
        background-color: #f8fafc;
        background-image:
            radial-gradient(ellipse 70% 60% at 85% 15%, rgba(249, 159, 30, 0.08) 0%, transparent 65%),
            radial-gradient(ellipse 50% 50% at 10% 85%, rgba(15, 23, 42, 0.03) 0%, transparent 60%),
            linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        padding: 64px 0 76px;
        color: #0f172a;
        position: relative;
        overflow: hidden;
        border-bottom: 1px solid #e2e8f0;
    }
    .maarifazone-home-hero::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(249, 159, 30, 0.25), transparent);
        pointer-events: none;
    }
    .maarifazone-home-hero__eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #0f172a;
        font-size: 11.5px;
        font-weight: 600;
        padding: 5px 14px;
        border-radius: 999px;
        margin-bottom: 18px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .maarifazone-home-hero__eyebrow-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #f99f1e;
        box-shadow: 0 0 0 3px rgba(249, 159, 30, 0.22);
    }
    .maarifazone-home-hero__title {
        font-size: 40px;
        font-weight: 800;
        line-height: 1.15;
        letter-spacing: -0.025em;
        color: #0f172a;
        margin: 0 0 16px;
    }
    .maarifazone-home-hero__title span,
    .maarifazone-home-hero__highlight {
        background: linear-gradient(135deg, #d97706 0%, #f99f1e 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        display: block;
    }
    .maarifazone-home-hero__desc {
        font-size: 14.5px;
        color: #475569;
        line-height: 1.65;
        margin: 0 0 24px;
        max-width: 520px;
    }
    .maarifazone-home-hero__search {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        padding: 6px 6px 6px 20px;
        display: flex;
        align-items: center;
        gap: 10px;
        max-width: 500px;
        box-shadow: 0 10px 25px -4px rgba(15, 23, 42, 0.06), 0 4px 6px -2px rgba(15, 23, 42, 0.02);
        margin-bottom: 16px;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .maarifazone-home-hero__search:focus-within {
        border-color: #f99f1e;
        box-shadow: 0 12px 28px -4px rgba(249, 159, 30, 0.16), 0 0 0 3px rgba(249, 159, 30, 0.12);
    }
    .maarifazone-home-hero__search i {
        color: #94a3b8;
        font-size: 13.5px;
    }
    .maarifazone-home-hero__search input {
        flex: 1;
        border: 0;
        outline: none;
        font-size: 13.5px;
        color: #0f172a;
        background: transparent;
        min-width: 0;
    }
    .maarifazone-home-hero__search input::placeholder {
        color: #94a3b8;
    }
    .maarifazone-home-hero__search button {
        background: linear-gradient(135deg, #f99f1e 0%, #ea580c 100%);
        color: #ffffff;
        border: 0;
        border-radius: 999px;
        padding: 9px 22px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(249, 159, 30, 0.35);
        transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
    }
    .maarifazone-home-hero__search button:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(249, 159, 30, 0.45);
        opacity: 0.96;
    }
    .maarifazone-home-hero__tags {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 7px;
        margin-bottom: 22px;
        font-size: 12px;
        color: #64748b;
    }
    .maarifazone-home-hero__tag {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #334155;
        padding: 3.5px 12px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 500;
        text-decoration: none;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        transition: all 0.15s ease;
    }
    .maarifazone-home-hero__tag:hover {
        border-color: #f99f1e;
        color: #ea580c;
        background: #fffaf0;
        transform: translateY(-1px);
    }
    .maarifazone-home-hero__trust {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 24px;
    }
    .maarifazone-home-hero__avatars {
        display: flex;
        align-items: center;
    }
    .maarifazone-home-hero__avatar-dot {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        border: 2px solid #ffffff;
        color: #ffffff;
        font-size: 10px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-left: -8px;
        box-shadow: 0 2px 4px rgba(15, 23, 42, 0.08);
    }
    .maarifazone-home-hero__avatar-dot:first-child {
        margin-left: 0;
    }
    .maarifazone-home-hero__trust-text {
        font-size: 12px;
        color: #475569;
    }
    .maarifazone-home-hero__trust-text strong {
        color: #0f172a;
    }
    .maarifazone-home-hero__trust-stars {
        color: #f59e0b;
        font-size: 11.5px;
        margin-right: 4px;
    }
    .maarifazone-home-hero__mini-stats {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        padding-top: 6px;
    }
    .maarifazone-home-hero__mini-stat {
        display: flex;
        align-items: center;
        gap: 10px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 8px 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .maarifazone-home-hero__mini-stat-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: rgba(249, 159, 30, 0.1);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        color: #ea580c;
    }
    .maarifazone-home-hero__mini-stat strong {
        display: block;
        font-size: 14px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
    }
    .maarifazone-home-hero__mini-stat span {
        font-size: 11px;
        color: #64748b;
        font-weight: 500;
    }

    /* Right Hero Showcase Card */
    .maarifazone-home-hero__visual {
        position: relative;
        max-width: 440px;
        margin: 0 auto;
    }
    .maarifazone-home-hero__visual::before {
        content: '';
        position: absolute;
        top: -24px;
        left: -24px;
        right: -24px;
        bottom: -24px;
        background: radial-gradient(circle, rgba(249, 159, 30, 0.1) 0%, transparent 70%);
        z-index: 0;
        pointer-events: none;
    }
    .maarifazone-home-hero__card {
        position: relative;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 12px;
        box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.12), 0 0 1px 1px rgba(15, 23, 42, 0.04);
        transform: rotate(1deg);
        color: #0f172a;
        z-index: 1;
        transition: transform 0.25s ease, box-shadow 0.25s ease;
    }
    .maarifazone-home-hero__card:hover {
        transform: rotate(0deg) translateY(-3px);
        box-shadow: 0 24px 48px -15px rgba(15, 23, 42, 0.16);
    }
    .maarifazone-home-hero__card-thumb {
        position: relative;
        height: 200px;
        border-radius: 12px;
        overflow: hidden;
        background: #0f172a;
        margin-bottom: 12px;
    }
    .maarifazone-home-hero__card-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .maarifazone-home-hero__card-play {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 46px;
        height: 46px;
        border-radius: 50%;
        background: #ffffff;
        color: #ea580c;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.22);
        text-decoration: none;
        transition: transform 0.2s ease, background-color 0.2s ease, color 0.2s ease;
    }
    .maarifazone-home-hero__card-play:hover {
        transform: translate(-50%, -50%) scale(1.08);
        background: linear-gradient(135deg, #f99f1e 0%, #ea580c 100%);
        color: #ffffff;
    }
    .maarifazone-home-hero__card-body {
        padding: 4px 6px 6px;
    }
    .maarifazone-home-hero__card-title {
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 6px;
        text-decoration: none;
        display: block;
        transition: color 0.15s ease;
    }
    .maarifazone-home-hero__card-title:hover {
        color: #ea580c;
    }
    .maarifazone-home-hero__card-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 12px;
        color: #64748b;
    }
    .maarifazone-home-hero__callout {
        position: absolute;
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 8px 13px;
        box-shadow: 0 12px 28px -6px rgba(15, 23, 42, 0.12), 0 0 1px rgba(15, 23, 42, 0.05);
        display: inline-flex;
        align-items: center;
        gap: 9px;
        font-size: 11px;
        z-index: 3;
        transition: transform 0.2s ease;
    }
    .maarifazone-home-hero__callout:hover {
        transform: translateY(-2px);
    }
    .maarifazone-home-hero__callout--tr {
        top: -12px;
        right: -10px;
    }
    .maarifazone-home-hero__callout--bl {
        bottom: 18px;
        left: -18px;
    }
    .maarifazone-home-hero__callout--br {
        bottom: -14px;
        right: 12px;
    }
    .maarifazone-home-hero__callout-icon {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        flex-shrink: 0;
    }

    @media (max-width: 991.98px) {
        .maarifazone-home-hero {
            padding: 44px 0 56px;
        }
        .maarifazone-home-hero__title {
            font-size: 32px;
        }
        .maarifazone-home-hero__visual {
            margin-top: 24px;
        }
        .maarifazone-home-hero__callout--tr {
            right: 4px;
        }
        .maarifazone-home-hero__callout--bl {
            left: 4px;
        }
    }
    @media (max-width: 575.98px) {
        .maarifazone-home-hero__title {
            font-size: 27px;
        }
        .maarifazone-home-hero__mini-stats {
            gap: 10px;
        }
        .maarifazone-home-hero__mini-stat {
            flex: 1 1 100%;
        }
    }

    /* Shared Section Headers */
    .maarifazone-sec {
        padding: 56px 0;
    }
    .maarifazone-sec--gray {
        background-color: #f8fafc;
    }
    .maarifazone-sec__eyebrow {
        display: inline-block;
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--theme);
        background: rgba(249, 159, 30, 0.08);
        padding: 3px 10px;
        border-radius: 999px;
        margin-bottom: 8px;
    }
    .maarifazone-sec__title {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin: 0;
    }
    .maarifazone-sec__header-row {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 24px;
    }
    .maarifazone-sec__link {
        font-size: 12.5px;
        font-weight: 600;
        color: var(--theme);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .maarifazone-sec__link:hover {
        text-decoration: underline;
        color: var(--theme);
    }

    /* 2. Why Learn With Us */
    .maarifazone-why-card {
        background: #ffffff;
        border: 1px solid #f1f5f9;
        border-radius: 14px;
        padding: 20px;
        height: 100%;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.02);
    }
    .maarifazone-why-card__icon {
        width: 36px;
        height: 36px;
        border-radius: 9px;
        background: rgba(249, 159, 30, 0.08);
        color: var(--theme);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        margin-bottom: 12px;
    }
    .maarifazone-why-card__title {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 5px;
    }
    .maarifazone-why-card__desc {
        font-size: 12px;
        color: #64748b;
        line-height: 1.5;
        margin: 0;
    }

    /* 3. Explore Top Categories */
    .maarifazone-cat-item {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        text-decoration: none;
        transition: border-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
    }
    .maarifazone-cat-item:hover {
        border-color: var(--theme);
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.05);
    }
    .maarifazone-cat-item__left {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .maarifazone-cat-item__icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: rgba(249, 159, 30, 0.08);
        color: var(--theme);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }
    .maarifazone-cat-item--highlight .maarifazone-cat-item__icon {
        background: var(--theme);
        color: #ffffff;
    }
    .maarifazone-cat-item__name {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 2px;
    }
    .maarifazone-cat-item--highlight .maarifazone-cat-item__name {
        color: var(--theme);
    }
    .maarifazone-cat-item__count {
        font-size: 11.5px;
        color: #94a3b8;
        margin: 0;
    }
    .maarifazone-cat-item__arrow {
        font-size: 11px;
        color: #cbd5e1;
    }

    /* 4 & 5. Course Cards (Featured & Most Popular) */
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
        height: 162px;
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
        transition: transform 0.35s ease;
    }
    .maarifazone-catalog-card:hover .maarifazone-catalog-card__thumb-link img {
        transform: scale(1.04);
    }
    .maarifazone-catalog-card__badges-tl {
        position: absolute;
        top: 10px;
        left: 10px;
        right: 58px;
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        z-index: 2;
        pointer-events: none;
    }
    .maarifazone-catalog-card__badge-cat {
        background: rgba(255, 255, 255, 0.96);
        color: #0f172a;
        font-size: 10px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
    }
    .maarifazone-catalog-card__badge-sub {
        background: var(--theme);
        color: #ffffff;
        font-size: 9.5px;
        font-weight: 600;
        padding: 3px 8px;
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
        font-size: 10px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 999px;
    }
    .maarifazone-catalog-card__badge-discount {
        background: #ef4444;
        color: #ffffff;
        font-size: 10px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 999px;
    }
    .maarifazone-catalog-card__wish-btn {
        position: absolute;
        bottom: 10px;
        left: 10px;
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.95);
        color: #0f172a;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 10.5px;
        text-decoration: none;
    }
    .maarifazone-catalog-card__body {
        padding: 13px 14px 14px;
        display: flex;
        flex-direction: column;
        flex: 1;
    }
    .maarifazone-catalog-card__rating-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 6px;
    }
    .maarifazone-catalog-card__stars {
        display: inline-flex;
        align-items: center;
        gap: 2px;
        font-size: 10.5px;
    }
    .maarifazone-catalog-card__stars .is-filled { color: #f59e0b; }
    .maarifazone-catalog-card__stars .is-empty { color: #e2e8f0; }
    .maarifazone-catalog-card__rating-num {
        font-size: 11.5px;
        font-weight: 700;
        color: #334155;
        margin-left: 3px;
    }
    .maarifazone-catalog-card__students {
        font-size: 11px;
        color: #64748b;
    }
    .maarifazone-catalog-card__title {
        font-size: 13.5px;
        font-weight: 700;
        line-height: 1.38;
        margin: 0 0 8px;
        color: #0f172a;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 38px;
    }
    .maarifazone-catalog-card__title a {
        color: inherit;
        text-decoration: none;
    }
    .maarifazone-catalog-card__title a:hover {
        color: var(--theme);
    }
    .maarifazone-catalog-card__instructor {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 9px;
    }
    .maarifazone-catalog-card__avatar {
        width: 19px;
        height: 19px;
        border-radius: 50%;
        object-fit: cover;
    }
    .maarifazone-catalog-card__avatar-initials {
        width: 19px;
        height: 19px;
        border-radius: 50%;
        background: var(--theme);
        color: #ffffff;
        font-size: 8.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .maarifazone-catalog-card__instructor-name {
        font-size: 11.5px;
        color: #64748b;
    }
    .maarifazone-catalog-card__meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        font-size: 11px;
        color: #64748b;
        padding-bottom: 10px;
        margin-bottom: 10px;
        border-bottom: 1px solid #f1f5f9;
    }
    .maarifazone-catalog-card__meta span {
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .maarifazone-catalog-card__footer {
        margin-top: auto;
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 6px;
    }
    .maarifazone-catalog-card__sub-note {
        font-size: 10px;
        font-weight: 600;
        color: #059669;
        margin-bottom: 2px;
    }
    .maarifazone-catalog-card__price-row {
        display: flex;
        align-items: baseline;
        gap: 5px;
    }
    .maarifazone-catalog-card__price {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
    }
    .maarifazone-catalog-card__price.is-free {
        color: #059669;
    }
    .maarifazone-catalog-card__price-old {
        font-size: 11.5px;
        color: #94a3b8;
        text-decoration: line-through;
    }
    .maarifazone-catalog-card__view-btn {
        border: 1.5px solid var(--theme);
        background: #ffffff;
        color: var(--theme);
        border-radius: 7px;
        padding: 4px 12px;
        font-size: 11.5px;
        font-weight: 600;
        text-decoration: none;
    }
    .maarifazone-catalog-card__view-btn:hover {
        background: var(--theme);
        color: #ffffff;
    }

    /* 6. Trusted by learners worldwide */
    .maarifazone-stats-box {
        background: #ffffff;
        border: 1px solid #f1f5f9;
        border-radius: 16px;
        padding: 28px 20px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.03);
    }
    .maarifazone-stats-item {
        text-align: center;
        padding: 8px;
    }
    .maarifazone-stats-item__icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: var(--theme);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        margin-bottom: 10px;
    }
    .maarifazone-stats-item__num {
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
        margin-bottom: 3px;
    }
    .maarifazone-stats-item__label {
        font-size: 11.5px;
        color: #64748b;
        margin: 0;
    }

    /* 7. Start learning in 3 simple steps */
    .maarifazone-step-item {
        text-align: center;
        padding: 10px 18px;
    }
    .maarifazone-step-item__icon-wrap {
        position: relative;
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: var(--theme);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
        margin-bottom: 14px;
        box-shadow: 0 8px 20px rgba(249, 159, 30, 0.22);
    }
    .maarifazone-step-item__num {
        position: absolute;
        top: -4px;
        right: -4px;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        background: #ffffff;
        color: var(--theme);
        border: 1.5px solid var(--theme);
        font-size: 10px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .maarifazone-step-item__title {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 5px;
    }
    .maarifazone-step-item__desc {
        font-size: 12px;
        color: #64748b;
        line-height: 1.5;
        max-width: 260px;
        margin: 0 auto;
    }

    /* 8. Learn from top instructors */
    .maarifazone-inst-grid {
        background: #ffffff;
        border: 1px solid #f1f5f9;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.02);
    }
    .maarifazone-inst-cell {
        padding: 24px 16px;
        text-align: center;
        border-bottom: 1px solid #f8fafc;
        border-right: 1px solid #f8fafc;
        height: 100%;
    }
    .maarifazone-inst-cell__avatar {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        object-fit: cover;
        border: 2.5px solid var(--theme);
        padding: 2px;
        margin-bottom: 10px;
    }
    .maarifazone-inst-cell__initials {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        color: #ffffff;
        font-size: 20px;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 10px;
        border: 2.5px solid rgba(249, 159, 30, 0.2);
    }
    .maarifazone-inst-cell__name {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        text-decoration: none;
        display: block;
        margin-bottom: 2px;
    }
    .maarifazone-inst-cell__name:hover {
        color: var(--theme);
    }
    .maarifazone-inst-cell__role {
        font-size: 11.5px;
        color: #64748b;
        margin-bottom: 6px;
    }
    .maarifazone-inst-cell__meta {
        font-size: 11px;
        color: #94a3b8;
    }

    /* 9. What learners say */
    .maarifazone-testi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .maarifazone-testi-card__top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
    }
    .maarifazone-testi-card__stars {
        color: #f59e0b;
        font-size: 11px;
    }
    .maarifazone-testi-card__quote-icon {
        color: #e2e8f0;
        font-size: 18px;
    }
    .maarifazone-testi-card__text {
        font-size: 12.5px;
        color: #475569;
        line-height: 1.6;
        margin-bottom: 16px;
    }
    .maarifazone-testi-card__author {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .maarifazone-testi-card__avatar {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        object-fit: cover;
    }
    .maarifazone-testi-card__initials {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: var(--theme);
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .maarifazone-testi-card__name {
        font-size: 12.5px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
    }
    .maarifazone-testi-card__course {
        font-size: 11px;
        color: #94a3b8;
    }

    /* 11. Instructor CTA Banner + Inbox Card + Footer Newsletter */
    .maarifazone-teach-cta {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        border: 1px solid #334155;
        border-radius: 18px;
        padding: 38px 28px;
        text-align: center;
        color: #ffffff;
        box-shadow: 0 16px 36px -10px rgba(15, 23, 42, 0.35);
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
    }
    .maarifazone-teach-cta::before {
        content: '';
        position: absolute;
        top: -40px;
        right: -40px;
        width: 160px;
        height: 160px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(249, 159, 30, 0.18) 0%, transparent 70%);
        pointer-events: none;
    }
    .maarifazone-teach-cta__title {
        font-size: 22px;
        font-weight: 800;
        color: #ffffff;
        margin: 0 0 8px;
        letter-spacing: -0.02em;
    }
    .maarifazone-teach-cta__desc {
        font-size: 13.5px;
        color: #94a3b8;
        max-width: 480px;
        margin: 0 auto 18px;
        line-height: 1.6;
    }
    .maarifazone-teach-cta__btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: linear-gradient(135deg, #f99f1e 0%, #ea580c 100%);
        color: #ffffff;
        font-size: 13px;
        font-weight: 700;
        padding: 10px 24px;
        border-radius: 999px;
        text-decoration: none;
        box-shadow: 0 4px 14px rgba(249, 159, 30, 0.35);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .maarifazone-teach-cta__btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(249, 159, 30, 0.5);
        color: #ffffff;
    }

    .maarifazone-inbox-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
    }
    .maarifazone-inbox-box__left {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .maarifazone-inbox-box__icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: var(--theme);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }
    .maarifazone-inbox-box__title {
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 2px;
    }
    .maarifazone-inbox-box__desc {
        font-size: 12px;
        color: #64748b;
        margin: 0;
    }
    .maarifazone-inbox-box__form {
        display: flex;
        align-items: center;
        gap: 8px;
        flex: 1;
        max-width: 360px;
    }
    .maarifazone-inbox-box__input {
        flex: 1;
        height: 38px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0 12px;
        font-size: 12.5px;
        outline: none;
    }
    .maarifazone-inbox-box__btn {
        height: 38px;
        padding: 0 18px;
        border-radius: 8px;
        border: 0;
        background: var(--theme);
        color: #ffffff;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
    }

    .maarifazone-newsletter-strip {
        background: #0b0f19;
        padding: 36px 0 12px;
    }
    .maarifazone-newsletter-banner {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        border: 1px solid #334155;
        border-radius: 16px;
        padding: 28px 36px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 20px;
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
</style>
@endpush

@section('content')
@php
    $showcaseCourse = $featuredCourses->first();
    $instColors = ['#0d9488', '#f99f1e', '#dc2626', '#7c3aed', '#e0860a', '#ea580c'];
@endphp

<div class="maarifazone-home">
    <!-- 1. Hero Section -->
    <section class="maarifazone-home-hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="maarifazone-home-hero__eyebrow">
                        <span class="maarifazone-home-hero__eyebrow-dot"></span>
                        <span>{{ $hero['preheading'] }}</span>
                    </div>

                    <h1 class="maarifazone-home-hero__title">
                        {{ __('frontend.hero_title_1') }}
                        <span class="maarifazone-home-hero__highlight">{{ __('frontend.hero_title_highlight') }}</span>
                    </h1>

                    <p class="maarifazone-home-hero__desc">
                        {{ $hero['description'] }}
                    </p>

                    <form action="{{ route('courses') }}" method="GET" class="maarifazone-home-hero__search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" name="search" placeholder="{{ __('frontend.hero_search_placeholder') }}">
                        <button type="submit">{{ __('frontend.search') }}</button>
                    </form>

                    <div class="maarifazone-home-hero__tags">
                        <span>{{ __('frontend.popular_label') }}</span>
                        @foreach($topCategories->take(4) as $catChip)
                            <a href="{{ route('courses', ['category' => $catChip['name']]) }}" class="maarifazone-home-hero__tag">
                                {{ $catChip['name'] }}
                            </a>
                        @endforeach
                    </div>

                    <div class="maarifazone-home-hero__trust">
                        <div class="maarifazone-home-hero__avatars">
                            <span class="maarifazone-home-hero__avatar-dot" style="background: #10b981;">AL</span>
                            <span class="maarifazone-home-hero__avatar-dot" style="background: #f59e0b;">MK</span>
                            <span class="maarifazone-home-hero__avatar-dot" style="background: #ec4899;">SR</span>
                            <span class="maarifazone-home-hero__avatar-dot" style="background: #f99f1e;">JD</span>
                        </div>
                        <div class="maarifazone-home-hero__trust-text">
                            <span class="maarifazone-home-hero__trust-stars">
                                <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                            </span>
                            <strong>4.9/5</strong> {{ number_format(max(120, $stats['students'] * 15)) }}+ {{ __('frontend.learners_trust_suffix') }}
                        </div>
                    </div>

                    <div class="maarifazone-home-hero__mini-stats">
                        <div class="maarifazone-home-hero__mini-stat">
                            <span class="maarifazone-home-hero__mini-stat-icon"><i class="fa-solid fa-book-open"></i></span>
                            <div>
                                <strong>{{ number_format($stats['courses']) }}+</strong>
                                <span>{{ __('frontend.courses') }}</span>
                            </div>
                        </div>
                        <div class="maarifazone-home-hero__mini-stat">
                            <span class="maarifazone-home-hero__mini-stat-icon"><i class="fa-solid fa-user-graduate"></i></span>
                            <div>
                                <strong>{{ number_format($stats['students']) }}+</strong>
                                <span>{{ __('frontend.students') }}</span>
                            </div>
                        </div>
                        <div class="maarifazone-home-hero__mini-stat">
                            <span class="maarifazone-home-hero__mini-stat-icon"><i class="fa-solid fa-chalkboard-user"></i></span>
                            <div>
                                <strong>{{ number_format($stats['instructors']) }}+</strong>
                                <span>{{ __('frontend.instructors') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="maarifazone-home-hero__visual">
                        <div class="maarifazone-home-hero__callout maarifazone-home-hero__callout--tr">
                            <span class="maarifazone-home-hero__callout-icon" style="background: rgba(249, 159, 30, 0.12); color: #ea580c;">
                                <i class="fa-solid fa-laptop-code"></i>
                            </span>
                            <div>
                                <div class="fw-bold" style="font-size: 11px;">{{ __('frontend.online_flexible') }}</div>
                                <div class="text-muted" style="font-size: 10px;">{{ __('frontend.self_paced_video') }}</div>
                            </div>
                        </div>

                        <div class="maarifazone-home-hero__card">
                            <div class="maarifazone-home-hero__card-thumb">
                                <img src="{{ $showcaseCourse ? $showcaseCourse->thumbnail : asset('assets/front/img/home-1/courses/courses-01.jpg') }}"
                                     alt="{{ $showcaseCourse ? $showcaseCourse->title : site_name() }}">
                                <a href="{{ $showcaseCourse ? route('courses.show', $showcaseCourse->id) : route('courses') }}" class="maarifazone-home-hero__card-play" aria-label="View Course">
                                    <i class="fa-solid fa-play"></i>
                                </a>
                            </div>
                            <div class="maarifazone-home-hero__card-body">
                                <a href="{{ $showcaseCourse ? route('courses.show', $showcaseCourse->id) : route('courses') }}" class="maarifazone-home-hero__card-title">
                                    {{ $showcaseCourse ? $showcaseCourse->title : 'Full-Stack Web Engineering Bootcamp' }}
                                </a>
                                <div class="maarifazone-home-hero__card-meta">
                                    <span><i class="fa-regular fa-user me-1"></i> {{ $showcaseCourse?->instructor?->name ?? 'Expert Instructor' }}</span>
                                    <span class="fw-bold" style="color: #f59e0b;"><i class="fa-solid fa-star"></i> {{ number_format($showcaseCourse?->average_rating ?? 5.0, 1) }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="maarifazone-home-hero__callout maarifazone-home-hero__callout--bl">
                            <span class="maarifazone-home-hero__callout-icon" style="background: #dcfce7; color: #059669;">
                                <i class="fa-solid fa-circle-check"></i>
                            </span>
                            <div>
                                <div class="fw-bold" style="font-size: 11px;">{{ number_format($stats['enrollments']) }}+ {{ __('frontend.enrolled_count_label') }}</div>
                                <div class="text-muted" style="font-size: 10px;">{{ __('frontend.active_scholar_community') }}</div>
                            </div>
                        </div>

                        <div class="maarifazone-home-hero__callout maarifazone-home-hero__callout--br">
                            <span class="maarifazone-home-hero__callout-icon" style="background: #eff6ff; color: #2563eb;">
                                <i class="fa-solid fa-lightbulb"></i>
                            </span>
                            <div>
                                <div class="fw-bold" style="font-size: 11px;">{{ __('frontend.practical_maarifa') }}</div>
                                <div class="text-muted" style="font-size: 10px;">{{ __('frontend.real_world_mastery') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Why learn with us -->
    <section class="maarifazone-sec">
        <div class="container">
            <div class="text-center mb-4">
                <h2 class="maarifazone-sec__title">{{ __('frontend.why_learn_with_us') }}</h2>
            </div>
            <div class="row g-3">
                <div class="col-lg-3 col-md-6">
                    <div class="maarifazone-why-card">
                        <div class="maarifazone-why-card__icon"><i class="fa-solid fa-chalkboard-user"></i></div>
                        <h3 class="maarifazone-why-card__title">{{ __('frontend.expert_instructors') }}</h3>
                        <p class="maarifazone-why-card__desc">{{ __('frontend.why_instructors_desc') }}</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="maarifazone-why-card">
                        <div class="maarifazone-why-card__icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
                        <h3 class="maarifazone-why-card__title">{{ __('frontend.why_online_title') }}</h3>
                        <p class="maarifazone-why-card__desc">{{ __('frontend.why_online_desc') }}</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="maarifazone-why-card">
                        <div class="maarifazone-why-card__icon"><i class="fa-solid fa-graduation-cap"></i></div>
                        <h3 class="maarifazone-why-card__title">{{ __('frontend.why_maarifa_title') }}</h3>
                        <p class="maarifazone-why-card__desc">{{ __('frontend.why_maarifa_desc') }}</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="maarifazone-why-card">
                        <div class="maarifazone-why-card__icon"><i class="fa-solid fa-layer-group"></i></div>
                        <h3 class="maarifazone-why-card__title">{{ __('frontend.why_practical_title') }}</h3>
                        <p class="maarifazone-why-card__desc">{{ __('frontend.why_practical_desc') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Explore top categories -->
    <section class="maarifazone-sec maarifazone-sec--gray">
        <div class="container">
            <div class="mb-4">
                <span class="maarifazone-sec__eyebrow">{{ mb_strtoupper(__('frontend.categories')) }}</span>
                <h2 class="maarifazone-sec__title">{{ __('frontend.explore_top_categories') }}</h2>
            </div>
            <div class="row g-3">
                @foreach($topCategories->take(5) as $catItem)
                    <div class="col-lg-4 col-md-6">
                        <a href="{{ route('courses', ['category' => $catItem['name']]) }}" class="maarifazone-cat-item">
                            <div class="maarifazone-cat-item__left">
                                <span class="maarifazone-cat-item__icon"><i class="{{ $catItem['icon_class'] }}"></i></span>
                                <div>
                                    <h3 class="maarifazone-cat-item__name">{{ $catItem['name'] }}</h3>
                                    <p class="maarifazone-cat-item__count">{{ $catItem['courses_count'] }} {{ $catItem['courses_count'] === 1 ? __('frontend.course_singular') : __('frontend.course_plural') }}</p>
                                </div>
                            </div>
                            <i class="fa-solid fa-chevron-right maarifazone-cat-item__arrow"></i>
                        </a>
                    </div>
                @endforeach

                <div class="col-lg-4 col-md-6">
                    <a href="{{ route('courses') }}" class="maarifazone-cat-item maarifazone-cat-item--highlight">
                        <div class="maarifazone-cat-item__left">
                            <span class="maarifazone-cat-item__icon"><i class="fa-solid fa-table-cells-large"></i></span>
                            <div>
                                <h3 class="maarifazone-cat-item__name">{{ __('frontend.browse_all_categories') }}</h3>
                                <p class="maarifazone-cat-item__count">{{ __('frontend.explore_full_catalog') }} &rarr;</p>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right maarifazone-cat-item__arrow"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. Featured courses (4-Column Grid) -->
    <section class="maarifazone-sec">
        <div class="container">
            <div class="maarifazone-sec__header-row">
                <div>
                    <span class="maarifazone-sec__eyebrow">{{ mb_strtoupper(__('frontend.handpicked_for_you')) }}</span>
                    <h2 class="maarifazone-sec__title">{{ __('frontend.featured_courses') }}</h2>
                </div>
                <a href="{{ route('courses') }}" class="maarifazone-sec__link">
                    {{ __('frontend.view_all') }} <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
            <div class="row g-4">
                @include('courses.partials.course-list', [
                    'courses' => $featuredCourses,
                    'colClass' => 'col-xl-3 col-lg-4 col-md-6',
                ])
            </div>
        </div>
    </section>

    <!-- 5. Most popular (4-Column Grid) -->
    <section class="maarifazone-sec maarifazone-sec--gray">
        <div class="container">
            <div class="maarifazone-sec__header-row">
                <div>
                    <span class="maarifazone-sec__eyebrow">{{ mb_strtoupper(__('frontend.trending_now')) }}</span>
                    <h2 class="maarifazone-sec__title">{{ __('frontend.most_popular') }}</h2>
                </div>
                <a href="{{ route('courses', ['sort' => 'popular']) }}" class="maarifazone-sec__link">
                    {{ __('frontend.see_all') }} <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
            <div class="row g-4">
                @include('courses.partials.course-list', [
                    'courses' => $popularCourses ?? $featuredCourses,
                    'colClass' => 'col-xl-3 col-lg-4 col-md-6',
                ])
            </div>
        </div>
    </section>

    <!-- 6. Trusted by learners worldwide -->
    <section class="maarifazone-sec">
        <div class="container">
            <div class="text-center mb-4">
                <h2 class="maarifazone-sec__title">{{ __('frontend.trusted_by_learners') }}</h2>
            </div>
            <div class="maarifazone-stats-box">
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <div class="maarifazone-stats-item">
                            <span class="maarifazone-stats-item__icon"><i class="fa-solid fa-book-open"></i></span>
                            <div class="maarifazone-stats-item__num">{{ number_format($stats['courses']) }}</div>
                            <p class="maarifazone-stats-item__label">{{ __('frontend.courses_published') }}</p>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="maarifazone-stats-item">
                            <span class="maarifazone-stats-item__icon"><i class="fa-solid fa-user-graduate"></i></span>
                            <div class="maarifazone-stats-item__num">{{ number_format($stats['students']) }}</div>
                            <p class="maarifazone-stats-item__label">{{ __('frontend.active_learners') }}</p>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="maarifazone-stats-item">
                            <span class="maarifazone-stats-item__icon"><i class="fa-solid fa-chalkboard-user"></i></span>
                            <div class="maarifazone-stats-item__num">{{ number_format($stats['instructors']) }}</div>
                            <p class="maarifazone-stats-item__label">{{ __('frontend.expert_instructors') }}</p>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="maarifazone-stats-item">
                            <span class="maarifazone-stats-item__icon"><i class="fa-solid fa-award"></i></span>
                            <div class="maarifazone-stats-item__num">{{ number_format($stats['enrollments']) }}</div>
                            <p class="maarifazone-stats-item__label">{{ __('frontend.enrollments_completed') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 7. Start learning in 3 simple steps -->
    <section class="maarifazone-sec maarifazone-sec--gray">
        <div class="container">
            <div class="text-center mb-4">
                <span class="maarifazone-sec__eyebrow">{{ mb_strtoupper(__('frontend.how_it_works')) }}</span>
                <h2 class="maarifazone-sec__title">{{ __('frontend.start_in_3_steps') }}</h2>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="maarifazone-step-item">
                        <div class="maarifazone-step-item__icon-wrap">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <span class="maarifazone-step-item__num">1</span>
                        </div>
                        <h3 class="maarifazone-step-item__title">{{ __('frontend.step_1_title') }}</h3>
                        <p class="maarifazone-step-item__desc">{{ __('frontend.step_1_desc') }}</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="maarifazone-step-item">
                        <div class="maarifazone-step-item__icon-wrap">
                            <i class="fa-solid fa-circle-play"></i>
                            <span class="maarifazone-step-item__num">2</span>
                        </div>
                        <h3 class="maarifazone-step-item__title">{{ __('frontend.step_2_title') }}</h3>
                        <p class="maarifazone-step-item__desc">{{ __('frontend.step_2_desc') }}</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="maarifazone-step-item">
                        <div class="maarifazone-step-item__icon-wrap">
                            <i class="fa-solid fa-graduation-cap"></i>
                            <span class="maarifazone-step-item__num">3</span>
                        </div>
                        <h3 class="maarifazone-step-item__title">{{ __('frontend.step_3_title') }}</h3>
                        <p class="maarifazone-step-item__desc">{{ __('frontend.step_3_desc') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 8. Learn from top instructors -->
    <section class="maarifazone-sec">
        <div class="container">
            <div class="text-center mb-4">
                <span class="maarifazone-sec__eyebrow">{{ mb_strtoupper(__('frontend.instructors')) }}</span>
                <h2 class="maarifazone-sec__title mb-1">{{ __('frontend.learn_from_top_instructors') }}</h2>
                <a href="{{ route('instructors.index') }}" class="maarifazone-sec__link">
                    {{ __('frontend.view_all') }} <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
            <div class="maarifazone-inst-grid">
                <div class="row g-0">
                    @foreach($featuredInstructors as $instIdx => $instructor)
                        @php
                            $instInitials = collect(explode(' ', trim($instructor['name'])))
                                ->filter()
                                ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->take(2)
                                ->implode('');
                            $instBg = $instColors[$instIdx % count($instColors)];
                        @endphp
                        <div class="col-lg-4 col-md-6">
                            <div class="maarifazone-inst-cell">
                                @if(!empty($instructor['avatar']))
                                    <img src="{{ $instructor['avatar'] }}" alt="{{ $instructor['name'] }}" class="maarifazone-inst-cell__avatar">
                                @else
                                    <span class="maarifazone-inst-cell__initials" style="background: {{ $instBg }};">
                                        {{ $instInitials ?: 'IN' }}
                                    </span>
                                @endif
                                <a href="{{ route('instructors.show', $instructor['id']) }}" class="maarifazone-inst-cell__name">
                                    {{ $instructor['name'] }}
                                </a>
                                <div class="maarifazone-inst-cell__role">{{ $instructor['headline'] }}</div>
                                <div class="maarifazone-inst-cell__meta">
                                    {{ $instructor['courses_count'] }} {{ $instructor['courses_count'] === 1 ? __('frontend.course_singular') : __('frontend.course_plural') }}
                                    &bull; {{ number_format($instructor['students_count']) }} {{ $instructor['students_count'] === 1 ? __('frontend.student_singular') : __('frontend.student_plural') }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <!-- 9. What learners say -->
    <section class="maarifazone-sec maarifazone-sec--gray">
        <div class="container">
            <div class="text-center mb-4">
                <span class="maarifazone-sec__eyebrow">{{ mb_strtoupper(__('frontend.testimonials')) }}</span>
                <h2 class="maarifazone-sec__title">{{ __('frontend.what_learners_say') }}</h2>
            </div>
            <div class="row g-4">
                @forelse($testimonials->take(3) as $tIdx => $testi)
                    @php
                        $tInitials = collect(explode(' ', trim($testi['student_name'])))
                            ->filter()
                            ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                            ->take(2)
                            ->implode('');
                    @endphp
                    <div class="col-lg-4 col-md-6">
                        <div class="maarifazone-testi-card">
                            <div>
                                <div class="maarifazone-testi-card__top">
                                    <div class="maarifazone-testi-card__stars">
                                        @for($s = 1; $s <= 5; $s++)
                                            <i class="fa-solid fa-star"></i>
                                        @endfor
                                    </div>
                                    <i class="fa-solid fa-quote-right maarifazone-testi-card__quote-icon"></i>
                                </div>
                                <p class="maarifazone-testi-card__text">"{{ $testi['comment'] }}"</p>
                            </div>
                            <div class="maarifazone-testi-card__author">
                                <span class="maarifazone-testi-card__initials" style="background: {{ $instColors[$tIdx % count($instColors)] }};">
                                    {{ $tInitials ?: 'ST' }}
                                </span>
                                <div>
                                    <div class="maarifazone-testi-card__name">{{ $testi['student_name'] }}</div>
                                    <div class="maarifazone-testi-card__course">{{ Str::limit($testi['course_title'] ?? 'Verified Learner', 34) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center text-muted small">No reviews available yet.</div>
                @endforelse
            </div>
        </div>
    </section>

    <!-- 11. Become Instructor CTA + Inbox Card -->
    <section class="maarifazone-sec pt-2">
        <div class="container">
            <div class="maarifazone-teach-cta">
                <h2 class="maarifazone-teach-cta__title">Ready to share what you know?</h2>
                <p class="maarifazone-teach-cta__desc">
                    Become an instructor on {{ site_name() }}, reach learners worldwide, and earn revenue from every course enrollment.
                </p>
                <a href="{{ Route::has('instructor.become') ? route('instructor.become') : route('register') }}" class="maarifazone-teach-cta__btn">
                    Start teaching <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <div class="maarifazone-inbox-box">
                <div class="maarifazone-inbox-box__left">
                    <span class="maarifazone-inbox-box__icon"><i class="fa-regular fa-envelope"></i></span>
                    <div>
                        <h3 class="maarifazone-inbox-box__title">Get new courses in your inbox</h3>
                        <p class="maarifazone-inbox-box__desc">Monthly digest of newly launched courses, study guides, and member offers.</p>
                    </div>
                </div>
                <form action="{{ route('newsletter.subscribe') }}" method="POST" class="maarifazone-inbox-box__form">
                    @csrf
                    <input type="email" name="email" class="maarifazone-inbox-box__input" placeholder="Enter your email..." required>
                    <button type="submit" class="maarifazone-inbox-box__btn">Subscribe</button>
                </form>
            </div>
        </div>
    </section>
</div>
@endsection
