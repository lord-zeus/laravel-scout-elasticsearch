<?php

namespace YourVendor\ScoutElasticSearch;

use Elastic\Elasticsearch\ClientBuilder;
use Illuminate\Support\ServiceProvider;
use Laravel\Scout\EngineManager;

class ElasticSearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/scout-elasticsearch.php', 'scout.elasticsearch');

        $this->app->singleton('elasticsearch.scout', function () {
            $config = config('scout.elasticsearch');

            $builder = ClientBuilder::create()
                ->setHosts([$config['host']])
                ->setRetries($config['retries']);

            if ($config['username'] && $config['password']) {
                $builder->setBasicAuthentication(
                    $config['username'],
                    $config['password']
                );
            }

            if (!$config['ssl_verification']) {
                $builder->setSSLVerification(false);
            }

            return $builder->build();
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/scout-elasticsearch.php' => config_path('scout-elasticsearch.php'),
        ], 'scout-elasticsearch-config');

        resolve(EngineManager::class)->extend('elasticsearch', function () {
            return new ElasticSearchEngine(app('elasticsearch.scout'));
        });
    }
}