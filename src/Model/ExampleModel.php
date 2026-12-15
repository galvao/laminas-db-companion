<?php

declare(strict_types = 1);

namespace LaminasDbCompanion\Model;

use \DateTimeImmutable;
use \Exception;

use LaminasDbCompanion\Abstraction\ModelAbstraction;

class Example extends ModelAbstraction
{
    public ?int $id = null;
    public ?string $name = null;
    public ?DateTimeImmutable $created_at = null;
    public ?DateTimeImmutable $updated = null;
}
