<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

use App\Controllers\APIController;

$routes->group('', ['controller' => APIController::class], function($routes) {

    $routes->get('verificarPagos', 'verificarPagos');

    $routes->group('api', ['filter' => 'auth'], function($routes) {
        
        $routes->post('solicitarPago', 'solicitarPago');

        $routes->post('notificacionesPago', 'notificationsPayments');

        $routes->post('revertirPago', 'revertirPago');
    });

});

