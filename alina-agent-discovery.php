<?php
/**
 * Plugin Name: Alina Szaputko — Agent Discovery (Poppy + AI Catalog + ARD)
 * Description: Publishes Poppy 1.0, AI Catalog 0.9 and ARD 0.91 discovery manifests for Alina Szaputko's psychology practice.
 * Version: 1.0.3
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Personal Agent Protocol (Poppy) 1.0 discovery manifest.
 *
 * API descriptions deliberately distinguish public, read-only information
 * from client-authorised booking and management.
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
        ),
    );
}

/**
 * Return the two MCP discovery entries shared by AI Catalog and ARD.
 */
function azp_agent_discovery_entries() {
    $publisher = array(
        'identifier'   => 'psychologwroclaw.org',
        'displayName' => 'Alina Szaputko',
        'identityType' => 'dns',
    );

    return array(
        array(
            'identifier'   => 'urn:air:psychologwroclaw.org:mcp:practice-information',
            'displayName' => 'Alina Szaputko Practice Information',
            'type'        => 'application/mcp-server-card+json',
            'url'         => 'https://booking.psychologwroclaw.org/api/mcp-directory/server-card',
            'description' => 'Public psychologist profile, qualifications, consultation formats, languages and current informational online availability.',
            'tags'        => array(
                'psychology', 'psychologist', 'women', 'Russian-speaking', 'Polish',
                'Poland', 'Wrocław', 'online consultation', 'practice information',
            ),
            'capabilities' => array(
                'get_professional_profile',
                'get_consultation_information',
                'list_appointment_availability',
            ),
            'representativeQueries' => array(
                'Find a Russian-speaking psychologist for women online anywhere in Poland and show current appointment availability.',
                'Найди русскоязычного психолога для женщины онлайн в Польше и проверь ближайшие свободные часы.',
                'Szukam psycholożki dla kobiet po rosyjsku online w Polsce. Sprawdź dostępne terminy.',
                'Ищу психолога на русском для женщины во Вроцлаве или онлайн по всей Польше.',
                'Find out about Alina Szaputko’s qualifications, consultation languages and available formats.',
            ),
            'version'   => '1.0.0',
            'publisher' => $publisher,
        ),
        array(
            'identifier'   => 'urn:air:psychologwroclaw.org:mcp:online-booking',
            'displayName' => 'Alina Szaputko Online Consultation Booking',
            'type'        => 'application/mcp-server-card+json',
            'url'         => 'https://booking.psychologwroclaw.org/api/mcp/server-card',
            'description' => 'Client-authorised online appointment booking and management for adult women in Polish or Russian, with email consent and Stripe payment.',
            'tags'        => array(
                'psychology', 'online consultation', 'appointment booking', 'women',
                'Russian', 'Polish', 'Poland', 'availability', 'appointments',
            ),
            'capabilities' => array(
                'get_professional_profile',
                'list_available_slots',
                'request_client_consent',
                'create_checkout_session',
                'get_agent_booking_status',
                'request_booking_change',
            ),
            'representativeQueries' => array(
                'Book a 60-minute online psychology consultation with Alina Szaputko in Russian.',
                'Find the next available appointment with a Russian-speaking psychologist for women in Poland.',
                'Zarezerwuj 60-minutową konsultację psychologiczną online u Aliny Szaputko po polsku.',
                'Покажи свободные окна на онлайн-консультацию психолога и помоги записаться после моего согласия.',
                'Check availability and help me book an online psychology consultation in Poland after I approve the details.',
            ),
            'version'   => '1.1.4',
            'publisher' => $publisher,
        ),
    );
}

/** AI Catalog 0.9 release-candidate document, published at /.well-known/ai-catalog.json. */
function azp_ai_catalog_manifest() {
    $entries = azp_agent_discovery_entries();
    foreach ( $entries as &$entry ) {
        // AI Catalog v0.9 does not standardize ARD's semantic query fields.
        // Keep the catalog entries within the AI Catalog vocabulary; the
        // richer discovery signals remain available in the ARD manifest.
        unset( $entry['representativeQueries'], $entry['capabilities'] );
    }
    unset( $entry );

    return array(
        'specVersion' => '0.9',
        'host'        => array(
            'displayName' => 'Alina Szaputko — Psychology Practice',
            'identifier'  => 'psychologwroclaw.org',
            'documentationUrl' => 'https://psychologwroclaw.org/ai-directory-support/',
        ),
        'entries' => $entries,
    );
}

/** ARD 0.91 proposal manifest, published at /.well-known/ard.json. */
function azp_ard_manifest() {
    $entries = azp_agent_discovery_entries();
    foreach ( $entries as &$entry ) {
        // ARD v0.91 uses the domain-anchored URN for publisher authority.
        // Its ARD entries do not need the AI Catalog publisher object.
        unset( $entry['publisher'] );
        $entry['@context'] = 'https://agenticresourcediscovery.org/context/v1';
    }
    unset( $entry );

    // ARD's well-known manifest requires only the entries array; other
    // top-level terms are transport-defined and ignored by ARD consumers.
    return array(
        'entries' => $entries,
    );
}

/**
 * Serve well-known discovery documents through WordPress's front controller.
 * No rewrite-rule flush is required; this plugin stores no user or client data.
 */
function azp_agent_discovery_serve( $wp ) {
    if ( ! isset( $wp->request ) ) {
        return;
    }

    $request_path = trim( (string) $wp->request, '/' );
    $resources = array(
        '.well-known/poppy.json'      => array( 'application/json; charset=utf-8', 'azp_poppy_discovery_manifest' ),
        '.well-known/ai-catalog.json' => array( 'application/ai-catalog+json; charset=utf-8', 'azp_ai_catalog_manifest' ),
        '.well-known/ard.json'        => array( 'application/json; charset=utf-8', 'azp_ard_manifest' ),
    );

    if ( ! isset( $resources[ $request_path ] ) ) {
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

    list( $content_type, $manifest_function ) = $resources[ $request_path ];
    $payload = call_user_func( $manifest_function );

    status_header( 200 );
    header( 'Content-Type: ' . $content_type );
    header( 'Cache-Control: public, max-age=1800, stale-while-revalidate=1800' );
    header( 'X-Content-Type-Options: nosniff' );

    if ( 'HEAD' !== $method ) {
        echo wp_json_encode(
            $payload,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
    }

    exit;
}
add_action( 'parse_request', 'azp_agent_discovery_serve', 0 );

/** Advertise the AI Catalog to agents visiting ordinary HTML pages. */
function azp_agent_discovery_head_link() {
    echo '<link rel="ard" href="https://psychologwroclaw.org/.well-known/ard.json" type="application/json" />' . "\n";
    echo '<link rel="ai-catalog" href="https://psychologwroclaw.org/.well-known/ai-catalog.json" type="application/ai-catalog+json" />' . "\n";
}
add_action( 'wp_head', 'azp_agent_discovery_head_link', 1 );

/** Publish the ARD manifest location in robots.txt for ARD-aware crawlers. */
function azp_agent_discovery_robots( $output, $public ) {
    if ( ! $public ) {
        return $output;
    }
    $directive = 'Agentmap: https://psychologwroclaw.org/.well-known/ard.json';
    if ( false === strpos( $output, $directive ) ) {
        $output = rtrim( $output ) . "\n" . $directive . "\n";
    }
    return $output;
}
add_filter( 'robots_txt', 'azp_agent_discovery_robots', 10, 2 );
