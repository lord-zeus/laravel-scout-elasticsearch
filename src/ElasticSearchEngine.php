<?php

namespace YourVendor\ScoutElasticSearch;

use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Laravel\Scout\Builder;
use Laravel\Scout\Engines\Engine;

class ElasticSearchEngine extends Engine
{
    public function __construct(protected \Elastic\Elasticsearch\Client $elasticsearch)
    {
    }

    public function update($models)
    {
        if ($models->isEmpty()) {
            return;
        }

        $params = ['body' => []];

        foreach ($models as $model) {
            $params['body'][] = [
                'index' => [
                    '_index' => $model->searchableAs(),
                    '_id' => $model->getScoutKey(),
                ],
            ];

            $params['body'][] = $model->toSearchableArray();
        }

        $this->elasticsearch->bulk($params);
    }

    public function delete($models)
    {
        if ($models->isEmpty()) {
            return;
        }

        $params = ['body' => []];

        foreach ($models as $model) {
            $params['body'][] = [
                'delete' => [
                    '_index' => $model->searchableAs(),
                    '_id' => $model->getScoutKey(),
                ],
            ];
        }

        $this->elasticsearch->bulk($params);
    }

    public function search(Builder $builder)
    {
        return $this->performSearch($builder, [
            'size' => $builder->limit ?: 10000,
        ]);
    }

    public function paginate(Builder $builder, $perPage, $page)
    {
        $result = $this->performSearch($builder, [
            'from' => ($page - 1) * $perPage,
            'size' => $perPage,
        ]);

        $result['nbPages'] = (int) ceil($result['hits']['total']['value'] / $perPage);

        return $result;
    }

    protected function performSearch(Builder $builder, array $options = [])
    {
        $query = [
            'bool' => [
                'must' => [
                    [
                        'query_string' => [
                            'query' => "*{$builder->query}*",
                        ],
                    ],
                ],
            ],
        ];

        if (isset($builder->wheres) && count($builder->wheres) > 0) {
            foreach ($builder->wheres as $field => $value) {
                $query['bool']['filter'][] = ['term' => [$field => $value]];
            }
        }

        $params = [
            'index' => $builder->model->searchableAs(),
            'body' => [
                'query' => $query,
            ],
        ];

        if (isset($options['from'])) {
            $params['body']['from'] = $options['from'];
        }

        if (isset($options['size'])) {
            $params['body']['size'] = $options['size'];
        }

        if ($builder->orders) {
            $params['body']['sort'] = [];
            foreach ($builder->orders as $order) {
                $params['body']['sort'][] = [
                    $order['column'] => $order['direction'],
                ];
            }
        }

        return $this->elasticsearch->search($params)->asArray();
    }

    public function map(Builder $builder, $results, $model)
    {
        if (count($results['hits']['hits']) === 0) {
            return Collection::make();
        }

        $keys = collect($results['hits']['hits'])
            ->pluck('_id')
            ->values()
            ->all();

        $models = $model->whereIn(
            $model->getQualifiedKeyName(),
            $keys
        )->get()->keyBy($model->getKeyName());

        return collect($results['hits']['hits'])->map(function ($hit) use ($models) {
            $key = $hit['_id'];

            if (isset($models[$key])) {
                return $models[$key];
            }
        })->filter();
    }

    public function mapIds($results)
    {
        return collect($results['hits']['hits'])->pluck('_id')->values();
    }

    public function getTotalCount($results)
    {
        return $results['hits']['total']['value'];
    }

    public function flush($model)
    {
        $index = $model->searchableAs();

        try {
            $this->elasticsearch->indices()->delete(['index' => $index]);
        } catch (Exception $e) {
            // Index might not exist, which is fine
        }
    }

    public function lazyMap(Builder $builder, $results, $model)
    {
        return $this->map($builder, $results, $model);
    }

    public function createIndex($name, array $options = [])
    {
        $this->elasticsearch->indices()->create([
            'index' => $name,
            'body' => $options,
        ]);
    }

    public function deleteIndex($name)
    {
        $this->elasticsearch->indices()->delete(['index' => $name]);
    }
}