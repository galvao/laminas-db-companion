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

use \Throwable;

use Laminas\Db\{
    Adapter\Adapter,
    Adapter\Driver\ConnectionInterface,
    ResultSet\ResultSet,
    Sql\Sql,
    Sql\Predicate\PredicateInterface,
};

use LaminasDbCompanion\Abstraction\ModelAbstraction;

class DataGateway
{
    private bool $transactional = true;
    private ?ConnectionInterface $connection;
    private ?Adapter $dbAdapter;
    private ?Sql $sql;

    public function __construct(Adapter $dbAdapter, bool $transactional = true)
    {
        $this->dbAdapter = $dbAdapter;
        $this->transactional = $transactional;
        $this->sql = new Sql($this->dbAdapter);

        if ($this->transactional === true) {
            $this->connection = $this->dbAdapter->getDriver()->getConnection();
        }
    }

    public function getQueryObject(ModelAbstraction $model, string $dml, ?string $entity = null)
    {
        if (!in_array($dml, ['select', 'insert', 'update', 'delete'])) {
            throw new Exception('DML Operation "' . $dml . '" is not valid.');
        }

        // If $entity is null extracts the entity name by lowercasing the model class, namesapces stripped
        $entity ??= strtolower(substr($model::class, strrpos($model::class, '\\') + 1));

        return $this->sql->{$dml}($entity);
    }

    public function fetch(
        ModelAbstraction $model,
        ?Sql $queryObject = null,
        PredicateInterface|array|null $where = null,
        bool $returnModelArray = true
    ): ResultSet|array {
        if ($this->transactional === true) {
            $this->connection->beginTransaction();
        }

        if ($queryObject === null) {
            $queryObject = $this->getQueryObject($model, 'select');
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

            throw $t;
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

    public function insert(ModelAbstraction $model, ?Sql $queryObject = null, bool $returnLastInserted = false): bool|int
    {
        if ($this->transactional === true) {
            $this->connection->beginTransaction();
        }

        $data = $model->extract();

        try {
            if ($queryObject === null) {
                $queryObject = $this->getQueryObject($model, 'insert');
                $queryObject->columns(array_keys($data));
                $queryObject->values(array_values($data));
            }

            $stmt = $this->sql->prepareStatementForSqlObject($queryObject);
            $stmt->execute();

            if ($this->transactional === true) {
                $this->connection->commit();
            }

            if ($returnLastInserted === true) {
                return $this->connection->getLastGeneratedValue();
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
                $queryObject = $this->getQueryObject($model, 'update');

                $queryObject->columns(array_keys($data));
                $queryObject->values(array_values($data));

                $where ??= ['id' => $model->id];
                $queryObject->where($where);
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
                $queryObject = $this->getQueryObject($model, 'delete');
            }

            if ($where !== null) {
                $queryObject->where($where);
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
}
