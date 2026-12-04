<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.turnstile.site_key', null);
        config()->set('services.turnstile.secret_key', null);
        $this->withoutVite();
    }
}
