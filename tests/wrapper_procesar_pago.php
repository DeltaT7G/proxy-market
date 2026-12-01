<?php
/**
 * tests/wrapper_procesar_pago.php
 * Transparent CLI wrapper to capture http_response_code() from api/procesar_pago.php
 */
register_shutdown_function(function() {
    echo "\n__HTTP_CODE__:" . http_response_code() . "\n";
});

require __DIR__ . '/../api/procesar_pago.php';
