<?php

declare(strict_types=1);

// intro
use OpenFGA\Authentication\ClientCredentialAuthentication;
use OpenFGA\Client;

// Configure OpenFGA client with OAuth2 client credentials
$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
    authentication: new ClientCredentialAuthentication(
        clientId: getenv('FGA_CLIENT_ID') ?: 'test-client-id',
        clientSecret: getenv('FGA_CLIENT_SECRET') ?: 'test-client-secret',
        issuer: getenv('FGA_ISSUER') ?: 'https://test-issuer.com',
        audience: getenv('FGA_AUDIENCE') ?: 'https://test-audience.com',
        scope: getenv('FGA_SCOPE') ?: null,
    ),
);

// example: debug
// The client will automatically handle OAuth2 token exchange and renewal
echo "✅ Client configured with OAuth2 authentication\n";
// end-example: debug
