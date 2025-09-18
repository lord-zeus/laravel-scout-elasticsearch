<?php

namespace YourVendor\ScoutElasticSearch\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use YourVendor\ScoutElasticSearch\ElasticSearchServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app)
    {
        return [
            ElasticSearchServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('scout.elasticsearch.host', 'http://localhost:9200');
        $app['config']->set('scout.driver', 'elasticsearch');
    }
}