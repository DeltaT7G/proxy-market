<?php
/**
 * tests/wrapper_auth.php
 * CLI wrapper to capture http_response_code() and pass stdin payload into $_POST for api/auth.php
 */
register_shutdown_function(function() {
    echo "\n__HTTP_CODE__:" . http_response_code() . "\n";
});

$rawInput = file_get_contents('php://stdin');
if (!empty($rawInput)) {
    $decoded = json_decode($rawInput, true);
    if (is_array($decoded)) {
        $_POST = $decoded;
    }
}

require __DIR__ . '/../api/auth.php';
