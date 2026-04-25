<?php
add_action( 'rest_api_init', function () {
    register_rest_route(
        'adrihosan/v1',
        '/availability',
        [
            'methods'  => 'GET',
            'callback' => 'adrihosan_rest_availability',
            'permission_callback' => '__return_true',
        ]
    );
} );

function adrihosan_rest_availability( WP_REST_Request $request ) {
    $date = sanitize_text_field( $request->get_param( 'date' ) );
    if ( empty( $date ) ) {
        return new WP_REST_Response( [ 'busy' => [] ], 200 );
    }

    $calendar_id = 'comercial@adrihosan.com';
    $access_token = defined( 'ADRIA_GOOGLE_ACCESS_TOKEN' ) ? ADRIA_GOOGLE_ACCESS_TOKEN : '';
    if ( empty( $access_token ) ) {
        return new WP_REST_Response( [ 'busy' => [] ], 200 );
    }

    $busy = adrihosan_google_calendar_slots_del_dia( $calendar_id, $date, $access_token );
    return new WP_REST_Response( [ 'busy' => $busy ], 200 );
}
