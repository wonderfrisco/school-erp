<?php

namespace App\Providers;

use App\Repositories\Contracts\StudentRepositoryContract;
use App\Repositories\Implementations\StudentRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            StudentRepositoryContract::class,
            StudentRepository::class
        );
    }
}
