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

namespace LaminasDbCompanion\Abstraction;

abstract class ModelAbstraction
{
    public static bool $useDateTime = true;
    public static ?array $attributes = null;

    public function __construct(?array $data = null)
    {
        self::$attributes ??= array_keys(get_object_vars($this));

        if (!empty($data)) {
            $this->hydrate($data);
        }
    }

    public function hydrate(array $data): void
    {
        foreach ($data as $index => $value) {
            if (in_array($index, self::$attributes) and $value !== null) {
                if (preg_match('/^created|updated|deleted/', $index) and self::$useDateTime === true) {
                    $value = new \DateTimeImmutable($value);
                }

                $this->{$index} = $value;
            }
        }
    }

    public function extract(): array
    {
        return (array)$this;
    }
}
