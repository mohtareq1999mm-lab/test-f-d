<?php

/**
 * The API documentation is part of the deliverable: every epic adds endpoints
 * and the docs have to keep up. These tests fail if the docs stop being served
 * or stop describing the routes that exist.
 */
it('serves the api documentation page', function () {
    $this->get('/docs/api')->assertOk();
});

it('describes the routes the api ships', function () {
    $response = $this->getJson('/docs/api.json')->assertOk();

    $paths = array_keys($response->json('paths'));

    expect($paths)->toContain('/auth/login')
        ->and($paths)->toContain('/auth/register')
        ->and($paths)->toContain('/me')
        ->and($paths)->toContain('/admin/roles')
        ->and($paths)->toContain('/ads')
        ->and($paths)->toContain('/ads/{ad}/contact')
        ->and($paths)->toContain('/my/ads')
        ->and($paths)->toContain('/my/ads/allowance')
        ->and($paths)->toContain('/admin/ads')
        ->and($paths)->toContain('/admin/ads/{ad}/approve')
        ->and($paths)->toContain('/ads/{ad}/reviews')
        ->and($paths)->toContain('/ads/{ad}/reports')
        ->and($paths)->toContain('/admin/reviews')
        ->and($paths)->toContain('/admin/reports')
        ->and($paths)->toContain('/admin/report-reasons')
        ->and($paths)->toContain('/my/dashboard')
        ->and($paths)->toContain('/notifications')
        ->and($paths)->toContain('/packages')
        ->and($paths)->toContain('/my/subscriptions')
        ->and($paths)->toContain('/admin/packages')
        ->and($response->json('components.securitySchemes'))->not->toBeEmpty();
});
