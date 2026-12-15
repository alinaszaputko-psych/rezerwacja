<?php
/**
 * Plugin Name: Alina Szaputko — Agent Discovery (Poppy)
 * Description: Publishes the practice's Personal Agent Protocol (Poppy) 1.0 discovery document at /.well-known/poppy.json.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Return the canonical Poppy 1.0 discovery document for this practice.
 *
 * The read-only and transactional APIs remain hosted by the existing booking
 * backend. This plugin only publishes their public discovery metadata.
 */
function azp_poppy_discovery_manifest() {
    return array(
        'protocol_version' => '1.0',
        'organization'     => array(
            'name'   => 'Alina Szaputko — Psychology Practice',
            'domain' => 'psychologwroclaw.org',
        ),
        'web'               => array(
            'disabled' => false,
        ),
        'apis'              => array(
            array(
                'type'        => 'mcp',
                'url'         => 'https://booking.psychologwroclaw.org/api/mcp-directory',
                'description' => 'Read-only public profile, professional qualification, consultation formats and languages, areas of work, and current informational online availability. This endpoint cannot book, reserve, hold, cancel, reschedule, request personal details, or process payments.',
            ),
            array(
                'type'        => 'mcp',
                'url'         => 'https://booking.psychologwroclaw.org/api/mcp',
                'description' => 'Client-authorised booking and management for individual 60-minute online consultations for adult women in Polish or Russian. Use only when the user explicitly asks to book and has selected an available time. The client must personally confirm the exact details through the consent email and complete payment on Stripe Checkout. A checkout session is not a confirmed appointment: verify that paid and confirmed are both true. Cancellation or rescheduling requires the user’s explicit request and personal email confirmation. Do not collect symptoms, diagnoses, clinical history, or other health information. In-person appointments and session packages are not bookable through this API.',
            ),
            array(
                'type'        => 'openapi',
                'url'         => 'https://booking.psychologwroclaw.org/openapi/agent-booking.yaml',
                'description' => 'Provider-independent API description for the public professional profile, current online availability, client-consented booking, Stripe Checkout verification, and appointment cancellation or rescheduling requests.',
            ),
        ),
    );
}

/**
 * Serve the Poppy document before WordPress renders a theme template.
 *
 * WordPress receives the request through its normal front controller; no
 * rewrite-rule or permalink flush is required.
 */
function azp_poppy_discovery_serve( $wp ) {
    if ( ! isset( $wp->request ) ) {
        return;
    }

    $request_path = trim( (string) $wp->request, '/' );
    if ( '.well-known/poppy.json' !== $request_path ) {
        return;
    }

    $method = isset( $_SERVER['REQUEST_METHOD'] )
        ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) )
        : 'GET';

    if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
        status_header( 405 );
        header( 'Allow: GET, HEAD' );
        header( 'Content-Type: application/json; charset=utf-8' );
        echo wp_json_encode( array( 'error' => 'METHOD_NOT_ALLOWED' ) );
        exit;
    }

    status_header( 200 );
    header( 'Content-Type: application/json; charset=utf-8' );
    header( 'Cache-Control: public, max-age=300, stale-while-revalidate=300' );
    header( 'X-Content-Type-Options: nosniff' );

    if ( 'HEAD' !== $method ) {
        echo wp_json_encode(
            azp_poppy_discovery_manifest(),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
    }

    exit;
}
add_action( 'parse_request', 'azp_poppy_discovery_serve', 0 );
