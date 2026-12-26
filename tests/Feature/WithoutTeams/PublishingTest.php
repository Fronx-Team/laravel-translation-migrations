<?php

use Illuminate\Support\ServiceProvider;

it('offers its config and migrations to publish', function () {
    expect(ServiceProvider::publishableGroups())
        ->toContain('translation-migrations-config', 'translation-migrations-migrations');
});
