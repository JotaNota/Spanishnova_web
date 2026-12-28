<?php
/**
 * Addresses of the previous site that search engines still list.
 * Each one goes to the lesson that replaced it, or to the closest page.
 */
if (!defined('ABSPATH')) { exit; }

function spanishnova_old_addresses() {
    return [
        'about-2' => '/about/',
        'vocabulario' => '/vocabulary/',
        'gramatica' => '/grammar/',
        'ciudad-city-vocabulario' => '/vocabulary/ciudad-city/',
        'beach-playa-spanish' => '/vocabulary/beach-playa/',
        'doctor-spanish-medic' => '/vocabulary/doctor-vocabulary/',
        'vacations-vacaciones-spanish' => '/vocabulary/vacations-vacaciones/',
        'me-molesta-fascina-importa' => '/grammar/molestar-importar/',
        '2hay-no-hay-there-is' => '/grammar/hay/',
        'grammar-ir-a-going-to' => '/grammar/ir-presente/',
        'practica-me-gusta' => '/grammar/gustar-presente/',
        // No lesson of their own: closest page.
        'nuevo-ano-new-year' => '/vocabulary/dias-festivos-holidays/',
        'dracula-origen-mito' => '/readings/',
    ];
}

function spanishnova_old_address_target($request_uri) {
    $path = strtolower(trim(rawurldecode((string) strtok((string) $request_uri, '?')), '/'));
    return spanishnova_old_addresses()[$path] ?? null;
}

// Before WordPress guesses a similar address (redirect_canonical, priority 10).
add_action('template_redirect', function () {
    if (!is_404()) return;
    $request = wp_unslash($_SERVER['REQUEST_URI'] ?? '');
    $target = spanishnova_old_address_target($request);
    if (!$target) return;
    $query = strstr($request, '?');
    wp_safe_redirect(home_url($target) . ($query ?: ''), 301);
    exit;
}, 1);
