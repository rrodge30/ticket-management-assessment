<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class IssueCollection extends ResourceCollection
{
    public $collects = IssueResource::class;

    public function toArray(Request $request): array
    {
        return $this->collection->all();
    }
}
