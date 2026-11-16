<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Les tests vérifient le comportement PHP : ils ne doivent pas dépendre
        // de la compilation du front (Vite). Les pages se rendent sans manifest.
        $this->withoutVite();
    }
}