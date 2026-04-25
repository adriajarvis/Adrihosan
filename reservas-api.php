<?php
function adrihosan_reservas_horarios_abiertos() {
    return [
        1 => [ [ 'start' => '08:00', 'end' => '15:00' ] ],
        2 => [ [ 'start' => '08:00', 'end' => '15:00' ] ],
        3 => [ [ 'start' => '08:00', 'end' => '15:00' ] ],
        4 => [ [ 'start' => '08:00', 'end' => '15:00' ] ],
        5 => [ [ 'start' => '08:00', 'end' => '13:30' ] ],
        6 => [ [ 'start' => '09:00', 'end' => '13:00' ] ],
        0 => [],
    ];
}

function adrihosan_reservas_duracion( $visit_type ) {
    return 45;
}

function adrihosan_reservas_min_advance_hours() {
    return 12;
}

function adrihosan_reservas_last_slot_buffer_minutes() {
    return 50;
}

function adrihosan_reservas_es_hora_valida( $date, $start_time, $duration = 45 ) {
    $day_index = (int) date_i18n( 'w', strtotime( $date ) );
    $windows = adrihosan_reservas_horarios_abiertos();
    if ( empty( $windows[ $day_index ] ) ) {
        return false;
    }

    $start = strtotime( $start_time );
    $end = $start + ( $duration * 60 );
    foreach ( $windows[ $day_index ] as $window ) {
        $window_start = strtotime( $window['start'] );
        $window_end = strtotime( $window['end'] );
        if ( $start >= $window_start && $end <= $window_end ) {
            return true;
        }
    }

    return false;
}

function adrihosan_reservas_generar_slots( $date, $visit_type = 'presencial', $busy = [] ) {
    $duration = adrihosan_reservas_duracion( $visit_type );
    $day_index = (int) date_i18n( 'w', strtotime( $date ) );
    $windows = adrihosan_reservas_horarios_abiertos();
    $slots = [];

    foreach ( $windows[ $day_index ] ?? [] as $window ) {
        $current = strtotime( $window['start'] );
        $limit = strtotime( $window['end'] ) - ( $duration * 60 ) - ( adrihosan_reservas_last_slot_buffer_minutes() * 60 );
        while ( $current <= $limit ) {
            $start_time = gmdate( 'H:i', $current );
            $end_time = gmdate( 'H:i', $current + ( $duration * 60 ) );
            $slots[] = [ 'startTime' => $start_time, 'endTime' => $end_time, 'available' => true ];
            $current += 15 * 60;
        }
    }

    return $slots;
}

function adrihosan_reservas_validar( $input ) {
    $errors = [];
    foreach ( [ 'name', 'email', 'phone', 'startDate', 'startTime', 'visitType' ] as $field ) {
        if ( empty( $input[ $field ] ) ) {
            $errors[] = $field;
        }
    }

    if ( ! empty( $errors ) ) {
        return $errors;
    }

    $duration = adrihosan_reservas_duracion( $input['visitType'] );
    $start_timestamp = strtotime( $input['startDate'] . ' ' . $input['startTime'] );
    if ( $start_timestamp - time() < ( adrihosan_reservas_min_advance_hours() * HOUR_IN_SECONDS ) ) {
        $errors[] = 'minimum_advance_12h';
    }

    if ( ! adrihosan_reservas_es_hora_valida( $input['startDate'], $input['startTime'], $duration ) ) {
        $errors[] = 'outside_opening_hours';
    }

    return $errors;
}
