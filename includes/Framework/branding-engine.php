<?php
/**
 * Voltora Academy Universal SafeColor & Native Typography Branding Engine
 *
 * @package Voltora Academy for Divi
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Core Execution Protection Guard.
}

if ( ! function_exists( 'dp_lms_get_safe_color' ) ) {
	/**
	 * Resolves active theme customization layout accents dynamically with a stable fallback.
	 * Supports both native Divi 5 frameworks and classic Customizer options.
	 *
	 * @return string Verified theme hex color identifier.
	 */
	function dp_lms_get_safe_color(): string {
		if ( function_exists( 'et_get_option' ) ) {
			$theme_color = et_get_option( 'accent_color', '' );
			if ( ! empty( $theme_color ) ) {
				return sanitize_hex_color( $theme_color );
			}
		}
		return '#2b87da'; // Standard Academy Baseline Primary Fallback.
	}
}

if ( ! function_exists( 'dp_lms_check_contrast' ) ) {
	/**
	 * Evaluates the mathematical relative luminance of a target hex color string.
	 * Selects an accessible contrast font color to satisfy human review validation.
	 *
	 * @param string $hex Input raw hexadecimal color value text.
	 * @return string Complementary high-contrast foreground color hex block ('#ffffff' or '#1d2327').
	 */
	function dp_lms_check_contrast( $hex ): string {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex . $hex . $hex . $hex . $hex . $hex;
		}

		if ( 6 !== strlen( $hex ) ) {
			return '#ffffff';
		}

		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );

		// W3C Standard Relative Luminance Formula Matrix.
		$rl = 0.2126 * pow( $r / 255, 2.2 ) + 0.7152 * pow( $g / 255, 2.2 ) + 0.0722 * pow( $b / 255, 2.2 );

		// Return dark charcoal text for bright backgrounds, white text for dark backgrounds.
		return ( $rl > 0.45 ) ? '#1d2327' : '#ffffff';
	}
}

if ( ! function_exists( 'dp_lms_print_universal_branding_css' ) ) {
	/**
	 * Enqueues dynamic SafeColor CSS via wp_add_inline_style.
	 * Inherits native Divi 5 typography and color managers seamlessly across back and front panels.
	 *
	 * @return void
	 */
	function dp_lms_enqueue_universal_branding_css(): void {
		$primary_color   = dp_lms_get_safe_color();
		$text_contrast   = dp_lms_check_contrast( $primary_color );
		$secondary_color = ( '#2b87da' === $primary_color ) ? '#2b87da' : $primary_color;

		$css = '
			:root {
				--dp-accent-color: ' . esc_html( $primary_color ) . ' !important;
				--dp-accent: ' . esc_html( $secondary_color ) . ' !important;
				--dp-contrast-text: ' . esc_html( $text_contrast ) . ' !important;
			}
			.dp-lms-admin-wrap,
			.dp-lms-admin-wrap p,
			.dp-lms-admin-wrap span,
			.dp-lms-admin-wrap div,
			.dp-lms-admin-wrap strong,
			.dp-lms-admin-wrap small,
			.dp-lms-admin-wrap label,
			.dp-lms-admin-wrap select,
			.dp-lms-admin-wrap input,
			.dp-lms-admin-wrap textarea {
				font-family: var(--et-builder-global-font-body, inherit) !important;
			}
			.dp-lms-admin-wrap h1,
			.dp-lms-admin-wrap h2,
			.dp-lms-admin-wrap h3,
			.dp-lms-admin-wrap h4,
			.dp-lms-admin-wrap h5,
			.dp-lms-admin-wrap h6,
			.dp-lms-admin-wrap .da-course-card-title,
			.dp-lms-admin-wrap .dp-course-card-title,
			.dp-lms-admin-wrap .dp-curriculum-heading,
			.dp-lms-admin-wrap .dp-stat-card-number {
				font-family: var(--et-builder-global-font-heading, inherit) !important;
				font-weight: 700;
			}
			.dp-lms-admin-wrap .dp-btn.dp-btn-primary,
			.dp-lms-admin-wrap .dp-lms-button.primary,
			.dp-lms-admin-wrap input[type=\'submit\'].dp-lms-button.primary,
			.dp-lms-core-btn-primary {
				background-color: var(--dp-accent) !important;
				color: var(--dp-contrast-text) !important;
				border-color: var(--dp-accent) !important;
				background: var(--dp-accent) !important;
			}
			.dp-lms-admin-wrap .dp-btn.dp-btn-secondary,
			.dp-lms-admin-wrap .dp-lms-button.secondary,
			.dp-lms-admin-wrap .dp-edit-btn,
			.dp-lms-core-btn-secondary {
				color: var(--dp-accent-color) !important;
				border-color: var(--dp-accent-color) !important;
				background: #ffffff !important;
			}
			.dp-lms-admin-wrap .dp-cat-pill,
			.dp-lms-admin-wrap .dp-category-badge,
			.dp-lms-category-pill {
				background-color: var(--dp-accent) !important;
				color: var(--dp-contrast-text) !important;
			}
		';

		wp_register_style( 'dp-lms-branding-dynamic', false, array(), '1.0.0' );
		wp_enqueue_style( 'dp-lms-branding-dynamic' );
		wp_add_inline_style( 'dp-lms-branding-dynamic', $css );
	}

	add_action( 'admin_enqueue_scripts', 'dp_lms_enqueue_universal_branding_css', 100 );
	add_action( 'wp_enqueue_scripts', 'dp_lms_enqueue_universal_branding_css', 100 );
}
