<?php

namespace App\Providers;

use App\Services\Generation\LocalTestCaseGenerator;
use App\Services\Generation\OpenAiTestCaseGenerator;
use App\Services\Generation\TestCaseGenerator;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TestCaseGenerator::class, function ($app): TestCaseGenerator {
            return match ($driver = config('testcases.driver')) {
                'local' => $app->make(LocalTestCaseGenerator::class),
                'openai' => new OpenAiTestCaseGenerator($app->make(Http::class), (array) config('testcases.openai')),
                default => throw new InvalidArgumentException("Unknown TESTCASE_DRIVER \"{$driver}\". Use \"local\" or \"openai\"."),
            };
        });
    }

    public function boot(): void
    {
        //
    }
}
