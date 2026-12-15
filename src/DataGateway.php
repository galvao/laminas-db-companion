<?php

declare(strict_types = 1);

/**
 * laminas-db-companion
 *
 * An utilitarian component that reduces code repetition, increases reusability and provides a simplistic out-of-the-box
 * CRUD-use of laminas-db, while implementing - whenever possible without enforcing - some sensible standards.
 *
 * @author Er Galvão Abbott <galvao@php.net>
 * @link https://github.com/galvao/laminas-db-companion
 * @see https://github.com/laminas/laminas-db
 * @see https://docs.laminas.dev/laminas-db
 */

namespace LaminasDbCompanion;

use \Exception;
use \Throwable;

use Laminas\Db\{
    Adapter\Adapter,
    Adapter\Driver\ConnectionInterface,
    ResultSet\ResultSet,
    Sql\Predicate\PredicateInterface,
    Sql\Select,
    Sql\Sql,
};

use LaminasDbCompanion\Abstraction\ModelAbstraction;

class DataGateway
{
    private bool $transactional = true;
    private ?ConnectionInterface $connection;
    private $driver;
    private ?Adapter $dbAdapter;
    private ?Sql $sql;

    public function __construct(Adapter $dbAdapter, bool $transactional = true)
    {
        $this->dbAdapter = $dbAdapter;
        $this->driver = $this->dbAdapter->getDriver();
        $this->connection = $this->driver->getConnection();
        $this->transactional = $transactional;

        $this->sql = new Sql($this->dbAdapter);
    }

    public function getQueryObject(string $className, string $dml, ?string $entity = null)
    {
        if (!in_array($dml, ['select', 'insert', 'update', 'delete'])) {
            throw new Exception('DML Operation "' . $dml . '" is not valid.');
        }

        // If $entity is null extracts the entity name by lowercasing the model class, namesapces stripped
        $entity ??= strtolower(substr($className, strrpos($className, '\\') + 1));

        return $this->sql->{$dml}($entity);
    }

    public function preSavingProcess(array $values): array
    {
        $values = array_map(function ($value) {
            if (is_object($value) and $value::class === 'DateTimeImmutable') {
                return $value->format('Y-m-d H:i:sO');
            } else if (gettype($value) === 'bool') {
                return $value === true ? 1 : 0;
            }

            return $value;
        }, $values);

        return $values;
    }

    public function fetch(
        ModelAbstraction $model,
        ?Select $queryObject = null,
        PredicateInterface|array|null $where = null,
        bool $returnModelArray = true
    ): ResultSet|array {
        if ($this->transactional === true) {
            $this->connection->beginTransaction();
        }

        if ($queryObject === null) {
            $queryObject = $this->getQueryObject($model::class, 'select');
        }

        try {
            if ($where !== null) {
                $queryObject->where($where);
            }

            $stmt = $this->sql->prepareStatementForSqlObject($queryObject);
            $result = $stmt->execute();

            if ($this->transactional === true) {
                $this->connection->commit();
            }
        } catch (Throwable $t) {
            if ($this->transactional === true) {
                $this->connection->rollback();
            }

            return [];
        }

        $resultSet = new ResultSet()->initialize($result);

        if ($returnModelArray === false) {
            return $resultSet;
        }

        $models = [];
        $modelClass = $model::class;

        foreach ($resultSet as $record) {
            $models[] = new $modelClass((array)$record);
        }

        return $models;

    }

    public function insert(
        ModelAbstraction $model,
        ?Sql $queryObject = null,
        bool $returnLastInserted = false,
        ?string $sequenceName = null
    ): bool|int
    {
        if ($this->transactional === true) {
            $this->connection->beginTransaction();
        }

        $data = $model->extract();

        try {
            if ($queryObject === null) {
                $queryObject = $this->getQueryObject($model::class, 'insert');

                $columns = array_keys($data);
                $values = $this->preSavingProcess(array_values($data));

                $queryObject->columns($columns);
                $queryObject->values($values);
            }

            $stmt = $this->sql->prepareStatementForSqlObject($queryObject);
            $stmt->execute();

            if ($this->transactional === true) {
                $this->connection->commit();

                if ($returnLastInserted === true) {
                    /* $id = (int)$this->driver->getLastGeneratedValue($sequenceName); */
                    /* return $id; */
                }
            }
        } catch (Throwable $t) {
            if ($this->transactional === true) {
                $this->connection->rollback();
            }

            throw $t;
            return false;
        }

        return true;
    }

    public function update(
        ModelAbstraction $model,
        ?Sql $queryObject = null,
        PredicateInterface|array|null $where = null
    ): bool {
        if ($this->transactional === true) {
            $this->connection->beginTransaction();
        }

        $data = $model->extract();

        try {
            if ($queryObject === null) {
                $data = $this->preSavingProcess($data);
                $driedData = [];

                foreach ($data as $key => $value) {
                    if (!is_null($value)) {
                        $driedData[$key] = $value;
                    }
                }

                $queryObject = $this->getQueryObject($model::class, 'update');
                $queryObject->set($driedData);

                if ($where !== null) {
                    $queryObject->where($where);
                }
            }

            $stmt = $this->sql->prepareStatementForSqlObject($queryObject);

            $stmt->execute();

            if ($this->transactional === true) {
                $this->connection->commit();
            }
        } catch (Throwable $t) {
            if ($this->transactional === true) {
                $this->connection->rollback();
            }

            throw $t;
            return false;
        }

        return true;
    }

    public function delete(
        ModelAbstraction $model,
        ?Sql $queryObject = null,
        PredicateInterface|array|null $where = null
    ): bool {
        if ($this->transactional === true) {
            $this->connection->beginTransaction();
        }

        try {
            if ($queryObject === null) {
                $queryObject = $this->getQueryObject($model::class, 'delete');
            }

            if ($where !== null) {
                $queryObject->where($where);

                if (empty($this->fetch($model, null, $where))) {
                    return false;
                }
            }

            $stmt = $this->sql->prepareStatementForSqlObject($queryObject);
            $stmt->execute();

            if ($this->transactional === true) {
                $this->connection->commit();
            }
        } catch (Throwable $t) {
            if ($this->transactional === true) {
                $this->connection->rollback();
            }

            throw $t;
            return false;
        }

        return true;
    }

    public function fetchOrInsert(
        ModelAbstraction $model,
        ?Select $queryObject = null,
        PredicateInterface|array|null $where = null,
        $returnModelArray = true
    ): array|ResultSet|bool {
        $result = $this->fetch($model, $queryObject, $where, $returnModelArray);

        if ($result === []) {
            try {
                $this->insert($model, $queryObject, true);
            } catch (Throwable $t) {
                return false;
            }

            return true;
        } else {
            return $result;
        }
    }
}
