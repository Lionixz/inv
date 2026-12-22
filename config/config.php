<?php

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->load();

$baseUrl = rtrim($_ENV['BASE_URL'], '/') . '/';

if (!defined('BASE_URL')) {
    define('BASE_URL', $baseUrl);
}

$client = new Google_Client();

$client->setClientId($_ENV['GOOGLE_CLIENT_ID']);
$client->setClientSecret($_ENV['GOOGLE_CLIENT_SECRET']);

$client->setRedirectUri(
    BASE_URL . 'handlers/google_auth.php'
);

$client->addScope('email');
$client->addScope('profile');

$client->setPrompt('select_account');

return $client;
