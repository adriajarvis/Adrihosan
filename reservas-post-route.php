<?php
add_action( 'rest_api_init', function () {
    register_rest_route(
        'adrihosan/v1',
        '/bookings',
        [
            'methods'  => 'POST',
            'callback' => 'adrihosan_rest_create_booking',
            'permission_callback' => '__return_true',
        ]
    );
} );

function adrihosan_rest_create_booking( WP_REST_Request $request ) {
    $data = [
        'name' => sanitize_text_field( $request->get_param( 'name' ) ),
        'email' => sanitize_email( $request->get_param( 'email' ) ),
        'phone' => sanitize_text_field( $request->get_param( 'phone' ) ),
        'visitType' => sanitize_text_field( $request->get_param( 'visitType' ) ),
        'startDate' => sanitize_text_field( $request->get_param( 'startDate' ) ),
        'startTime' => sanitize_text_field( $request->get_param( 'startTime' ) ),
        'notes' => sanitize_textarea_field( $request->get_param( 'notes' ) ),
        'needs' => sanitize_textarea_field( $request->get_param( 'needs' ) ),
    ];

    $errors = adrihosan_reservas_validar( $data );
    if ( ! empty( $errors ) ) {
        return new WP_REST_Response( [ 'ok' => false, 'errors' => $errors ], 400 );
    }

    $calendar_id = 'comercial@adrihosan.com';
    $access_token = defined( 'ADRIA_GOOGLE_ACCESS_TOKEN' ) ? ADRIA_GOOGLE_ACCESS_TOKEN : '';
    if ( empty( $access_token ) ) {
        return new WP_REST_Response( [ 'ok' => false, 'errors' => [ 'google_token_missing' ] ], 503 );
    }

    $start = $data['startDate'] . 'T' . $data['startTime'] . ':00+02:00';
    $end = gmdate( 'Y-m-d\TH:i:sP', strtotime( $start ) + ( 45 * MINUTE_IN_SECONDS ) );

    $event = [
        'summary' => sprintf( 'Visita %s - %s', $data['visitType'], $data['name'] ),
        'location' => $data['visitType'] === 'presencial' ? 'Calle Los Centelles, 48' : '',
        'description' => "Email: {$data['email']}\nTeléfono: {$data['phone']}\nQué quiere ver: {$data['needs']}\nNotas: {$data['notes']}",
        'start' => [ 'dateTime' => $start, 'timeZone' => 'Europe/Madrid' ],
        'end' => [ 'dateTime' => $end, 'timeZone' => 'Europe/Madrid' ],
    ];

    $response = wp_remote_post(
        "https://www.googleapis.com/calendar/v3/calendars/{$calendar_id}/events",
        [
            'headers' => [
                'Content-Type'  => 'application/json',
                'Authorization'  => 'Bearer ' . $access_token,
            ],
            'body'    => wp_json_encode( $event ),
            'timeout' => 20,
        ]
    );

    if ( is_wp_error( $response ) ) {
        return new WP_REST_Response( [ 'ok' => false, 'errors' => [ $response->get_error_message() ] ], 500 );
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );
    if ( $code < 200 || $code >= 300 ) {
        return new WP_REST_Response( [ 'ok' => false, 'errors' => [ $body ] ], $code );
    }

    wp_mail(
        $data['email'],
        'Confirmación de tu cita con Adrihosan',
        "Hola {$data['name']},\n\nHemos recibido tu reserva para el {$data['startDate']} a las {$data['startTime']}.\n\nGracias."
    );

    wp_mail(
        'comercial@adrihosan.com',
        'Nueva reserva Adrihosan',
        "Nombre: {$data['name']}\nEmail: {$data['email']}\nTeléfono: {$data['phone']}\nTipo: {$data['visitType']}\nFecha: {$data['startDate']} {$data['startTime']}\nQué quiere ver: {$data['needs']}\nNotas: {$data['notes']}"
    );

    return new WP_REST_Response( [ 'ok' => true, 'event' => json_decode( $body, true ) ], 200 );
}
