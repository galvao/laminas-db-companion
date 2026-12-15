# laminas-db-companion

## Summary

The main idea behind this is to reduce code repetition, increase reusability and provide a simplistic out-of-the box CRUD-use of [laminas-db](https://docs.laminas.dev/laminas-db), while implementing - whenever possible without enforcing - some sensible standards.

It's an utilitarian component that includes:

1. Pure Model operation: All operations receive Models; Selects return array of Models;
2. Standardization: Aside from the Selects, Inserts, Udates and Deletes return booleans;
3. No unnecessary Exception duplication: The gateway purposefully doesn't throw any exceptions, meaning Laminas-Db original exceptions will be (re)thrown by default in case of errors. That being said, try-catch blocks are still present on methods in order to automatically rollback transactions;
4. A very simple Hydration/Extraction implementation (Too simple for you? Read the FAQ!);
5. A Data Gateway that provides the four most common operations (fetch, insert, update and delete);
6. Automatically uses database transactions for each operation;
7. The Gateway doesn't hinder complex queries: it's possible to get the query object and add to it as much as you want (joins, composite where clauses, etc...) and then pass it as the second parameter to any of the methods;
8. Highly cutomizable - transactions can be turned off, you may (default) or not use DateTimeImmutable objects for created|updated|deleted columns, etc...;
9. Zero forced assumptions are made: Assumptions only happen if needed (meaning, not enough direction from the application code).

## Installation

```bash
composer require galvao/laminas-db-companion
```

## Basic Usage

In a typical project that was built using [mezzio-skeleton](https://github.com/mezzio/mezzio-skeleton):

Create the Model folder

```bash
cd <your-project-root> && \
mkdir -p src/App/src/Model
```

A Model example - src/App/src/Model/Example.php

```php
<?php

declare(strict_types = 1);

namespace App\Model;

use \DateTimeImmutable;
use \Exception;

use LaminasDbCompanion\Abstraction\ModelAbstraction;

class Example extends ModelAbstraction
{
    public ?int $id = null;
    public ?string $name = null;
    public ?DateTimeImmutable $created_at = null;
    public ?DateTimeImmutable $updated_at = null;
    public ?DateTimeImmutable $deleted_at = null;
}
```

Usage examples inside a Handler:

Every example considers these lines as present:

```php
// In your usage block:
use LaminasDbCompanion\DataGateway;

// Inside your handle method:
$dgw = new DataGateway($dbAdapter);

```

Fetch (select-all):

```php
// Returns an array of Models by default

try {
    $data = $dgw->fetch(new \App\Model\Example());
} catch (\Throwable $t) {
}
```

Find (select-one):

```php
// Returns an array with a single Model by default:
$model = new \App\Model\Example(['id' => 1398]);

try {
    $data = $dgw->fetch($model, null, ['id' => $model->id]);
} catch (\Throwable $t) {
}
```

Insert:

```php
$model = new \App\Model\Example([
    'id' => 1398,
    'name' => 'Foo',
    'created_at' => 'now',
]);

try {
    $dgw->insert($model);
} catch (\Throwable $t) {
}
```

Update:

```php
$model = new \App\Model\Example([
    'id' => 1398,
    'name' => 'Foo',
    'created_at' => 'now',
]);

try {
    $dgw->update($model);
} catch (\Throwable $t) {
}
```

Delete:

```php
$model = new \App\Model\Example(['id' => 1398]);

try {
    $dgw->delete($model, null, ['id' => $model->id]);
} catch (\Throwable $t) {
}
```

## API

### Model Abstraction

#### Attributes
```php
public static bool $useDateTime = true;
public static ?array $attributes = null;
```

#### Methods
```php
__construct(?array $data = null): self
```
```php
hydrate(array $data): void
```
```php
extract(): array
```

### DataGateway

#### Attributes

```php
private bool $transactional = true;
private ?\Laminas\Db\Adapter\ConnectionInterface $connection;
private ?\Laminas\Db\Adapter\Adapter $dbAdapter;
private ?Sql $sql;
```

#### Methods

```php
__construct(\Laminas\Db\Adapter\Adapter $adapter, bool $transactional = true): self
```

```php
getQueryObject(string $className, string $dml, ?string $entity = null): \Laminas\Db\Sql\Sql
```

```php
fetch(\LaminasDbCompanion\Abstraction\ModelAbstraction $model, ?\Laminas\Db\Sql\Sql $queryObject = null, PredicateInterface|array|null $where = null,  bool $returnModelArray = true): \Laminas\DB\ResultSet\ResultSet|array
```

```php
insert(\LaminasDbCompanion\Abstraction\ModelAbstraction $model, ?\Laminas\Db\Sql\Sql $queryObject = null, bool $returnLastInserted = false): bool|int
```

```php
update(\LaminasDbCompanion\Abstraction\ModelAbstraction $model, ?\Laminas\Db\Sql\Sql $queryObject = null, PredicateInterface|array|null $where = null): bool
```

```php
delete(\LaminasDbCompanion\Abstraction\ModelAbstraction $model, ?\Laminas\Db\Sql\Sql $queryObject = null, PredicateInterface|array|null $where = null): bool
```


## Caveats

1. The fetch method will always return an empty array in case of an exception, even if the `$returnModelArray` parameter is false. While this could be solved easily - e.g.: returning an empty ResultSet instead - the added complexity doesn't justify implementing it, in my opinion.

## FAQ

1. How do I implement a more complex query (joins, subqueries, etc...)?

Get the SQL object via the `getQueryObject` method, shape the query however you want with the regular Laminas-Db methods and then pass it to the DataGateway method you wish to use as the second parameter.

2. Hydration and Extraction are far too simple, I want something more robust.

That's why everything in the ModelAbstraction is public. Extend it and overwrite the Hydration and Extraction methods.

3. The DataGateway doesn't extend Laminas' TableGateway interface...

This was intended. Extending Laminas' original interface would have forced me to abandon the standardization of dealing with Models and would have stiffen returning value types.

4. So, you're saying that the original interface is wrong?

Not at all, TMTOWTDI (There's More Than One Way To Do It) =)

5. Why separating the insert and update methods? / Why didn't you write an "upsert" method?

In order to avoid making assumptions. The temptation to make a lot of assumptions (PKs are always called 'id', there's always a single PK, there's always an 'updated_at' column present, etc...) are too great and would make the component a lot less usable and way more complex than it needs to be.

6. Your update method set a column in my table as NULL!

The update method doesn't judge data (again, avoiding assumptions!). So if a value is not present in the model it is NULL by default.

7. Shouldn't the try-catch blocks in the DataGateway be more fine tuned (multiple blocks, finally, etc...)?

No, and this is by design: one of the common pitfalls I avoided was creating useless exceptions just to house another exception's messsage. It's the same reason I use a `Throwable` object instead of an `Exception`: Whatever Laminas throws in whichever method is simply "rethrown".

8. Doesn't receiving a Laminas\Db\Sql\Sql as the second parameter defeats the entire purpose of this component?

Not at all. The reason why this parameter exists is to allow both simple and complex operations to be performed. Need a simple Select? Use fetch without the second parameter or with it being null. Need a more complex one? See question #1 =)

## Credits

Created by [Er Galvão Abbott](https://galvao.eti.br/). No AI used. Open Source: [LICENSE](/LICENSE) file if you need details.