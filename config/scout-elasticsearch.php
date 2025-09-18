<?php

return [
    'host' => env('ELASTICSEARCH_HOST', 'http://localhost:9200'),
    'username' => env('ELASTICSEARCH_USER', null),
    'password' => env('ELASTICSEARCH_PASS', null),
    'ssl_verification' => env('ELASTICSEARCH_SSL_VERIFICATION', true),
    'retries' => env('ELASTICSEARCH_RETRIES', 2),
];