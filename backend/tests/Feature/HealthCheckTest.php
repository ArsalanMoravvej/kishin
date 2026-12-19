<?php

use function Pest\Laravel\get;

it('returns 200 for the Docker health check without authentication', function () {
    get('/up')->assertOk();
});
