<?php

namespace YourVendor\ScoutElasticSearch\Tests;

use Elastic\Elasticsearch\Response\Elasticsearch;
use Illuminate\Support\Collection;
use Laravel\Scout\Builder;
use YourVendor\ScoutElasticSearch\ElasticSearchEngine;

class ElasticSearchEngineTest extends TestCase
{
    protected function createMockClient($expectedResponse = [])
    {
        $mockResponse = $this->createMock(Elasticsearch::class);
        $mockResponse->method('asArray')->willReturn($expectedResponse);

        $mockClient = $this->createMock(\Elastic\Elasticsearch\Client::class);
        $mockClient->method('search')->willReturn($mockResponse);
        $mockClient->method('bulk')->willReturn($mockResponse);
        $mockClient->method('indices')->willReturn(
            $this->createMock(\Elastic\Elasticsearch\Endpoints\Indices::class)
        );

        return $mockClient;
    }

    public function test_search_returns_results()
    {
        $expectedResponse = [
            'hits' => [
                'total' => ['value' => 1],
                'hits' => [
                    ['_id' => '1', '_source' => ['name' => 'Test']]
                ]
            ]
        ];

        $engine = new ElasticSearchEngine($this->createMockClient($expectedResponse));
        $builder = new Builder(new FakeModel, 'test');

        $results = $engine->search($builder);

        $this->assertArrayHasKey('hits', $results);
        $this->assertEquals(1, $results['hits']['total']['value']);
    }

    public function test_map_maps_results_to_models()
    {
        $engine = new ElasticSearchEngine($this->createMockClient());

        $results = [
            'hits' => [
                'total' => ['value' => 1],
                'hits' => [
                    ['_id' => '1']
                ]
            ]
        ];

        $model = new FakeModel;
        $model->id = 1;
        $model->name = 'Test';

        $mapped = $engine->map(new Builder($model, 'test'), $results, $model);

        $this->assertInstanceOf(Collection::class, $mapped);
        $this->assertCount(1, $mapped);
    }
}

class FakeModel extends \Illuminate\Database\Eloquent\Model
{
    protected $guarded = [];

    public function searchableAs()
    {
        return 'fake_index';
    }

    public function toSearchableArray()
    {
        return ['name' => $this->name];
    }

    public function getScoutKey()
    {
        return $this->id;
    }

    public function getScoutKeyName()
    {
        return 'id';
    }
}