<?php

namespace App\Providers;

use App\Modules\AI\LocalModel;
use App\Modules\AI\OpenAI;
use App\Modules\AI\Provider;
use Illuminate\Support\ServiceProvider;
use Laravel\Horizon\Horizon;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Provider::class, fn () => config('writing.provider') === 'openai' ? new OpenAI : new LocalModel);
    }

    public function boot(): void
    {
        Horizon::auth(fn (): bool => false);
    }
}
