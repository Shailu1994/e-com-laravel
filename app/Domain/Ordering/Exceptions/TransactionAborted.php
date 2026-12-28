<?php

namespace App\Domain\Ordering\Exceptions;

use RuntimeException;

/**
 * Thrown on purpose inside a demo transaction so the database rolls the write back.
 */
final class TransactionAborted extends RuntimeException
{
}
