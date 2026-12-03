<?php

namespace Tests;

use App\Contracts\AIClient;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\Fakes\FakeAIClient;

abstract class TestCase extends BaseTestCase
{
    /**
     * Cached configuration overrides phpunit.xml, so tests would refresh the
     * real database. Stop before that can happen.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        if ($app->configurationIsCached()) {
            throw new RuntimeException('Configuration is cached. Run "php artisan config:clear" before the tests.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    protected function fakeAI(): FakeAIClient
    {
        $fake = new FakeAIClient;
        $this->app->instance(AIClient::class, $fake);

        return $fake;
    }
}
