<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The tests act as an Arabic phone, unless a test says something else
        $this->withHeader('Accept-Language', 'ar');
    }
}
