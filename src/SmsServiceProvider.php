<?php


namespace Jaby\Sms;


use Illuminate\Support\ServiceProvider;

class SmsServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/config/sms.php', 'sms');
        $this->app->singleton(SmsService::class, function ($app) {
            return new SmsService([], static function () use ($app) {
                return $app['config']->get('sms', []);
            });
        });
        $this->app->alias(SmsService::class, 'sms');
    }

    public function boot()
    {
        $this->publishes([
            __DIR__.'/config/sms.php' => config_path('sms.php')
        ]);
    }

}
