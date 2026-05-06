<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\IssueStatus;
use DomainException;

class InvalidStatusTransitionException extends DomainException
{
    public function __construct(IssueStatus $from, IssueStatus $to)
    {
        parent::__construct(sprintf(
            'Cannot transition issue from "%s" to "%s".',
            $from->value,
            $to->value
        ));
    }
}
