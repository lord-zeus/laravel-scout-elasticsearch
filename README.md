# Laravel Scout Elasticsearch Driver

A production-ready Elasticsearch driver for Laravel Scout, compatible with Laravel 11+ and Elasticsearch 8+.

## Installation

```bash
composer require tamz/laravel-scout-elasticsearch
```
## Configuration
Publish the configuration file:


```bash
php artisan vendor:publish --tag=scout-elasticsearch-config
```
Set your environment variables:

```dotenv
SCOUT_DRIVER=elasticsearch
ELASTICSEARCH_HOST=http://localhost:9200
ELASTICSEARCH_USER=your-username
ELASTICSEARCH_PASS=your-password
```

## Usage
Use the Searchable trait in your models:

```php
use Laravel\Scout\Searchable;

class Post extends Model
{
    use Searchable;
}
```
Search your models:

```php
$results = Post::search('search query')->get();
```

## Testing
```bash
composer test
 ```


## Step 9: Set Up GitHub Actions for CI

Create `.github/workflows/tests.yml`:

```yaml
name: Tests

on:
  push:
    branches: [ main ]
  pull_request:
    branches: [ main ]

jobs:
  test:
    runs-on: ubuntu-latest
    strategy:
      matrix:
        php: [8.2, 8.3]
        laravel: [11.*]

    name: PHP ${{ matrix.php }} - Laravel ${{ matrix.laravel }}

    steps:
    - name: Checkout code
      uses: actions/checkout@v3

    - name: Setup PHP
      uses: shivammathur/setup-php@v2
      with:
        php-version: ${{ matrix.php }}
        extensions: mbstring, xml
        coverage: none

    - name: Install dependencies
      run: |
        composer require "laravel/framework:${{ matrix.laravel }}" --no-interaction --no-update
        composer update --prefer-dist --no-interaction

    - name: Execute tests
      run: vendor/bin/phpunit

```

## License
[MIT](https://choosealicense.com/licenses/mit/)

