<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Las pruebas no dependen de que Vite esté compilado o corriendo.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
