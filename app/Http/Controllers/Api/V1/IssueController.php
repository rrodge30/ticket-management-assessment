<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\BaseController;
use App\Http\Requests\ListIssueRequest;
use App\Http\Requests\StoreIssueRequest;
use App\Http\Requests\UpdateIssueRequest;
use App\Http\Resources\IssueCollection;
use App\Http\Resources\IssueResource;
use App\Services\IssueService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class IssueController extends BaseController
{
    public function __construct(private readonly IssueService $service)
    {
    }

    public function index(ListIssueRequest $request): JsonResponse
    {
        $paginator = $this->service->list(
            $request->filters(),
            $request->perPage(),
            $request->sort(),
        );

        return $this->paginated($paginator, new IssueCollection($paginator->getCollection()));
    }

    public function store(StoreIssueRequest $request): JsonResponse
    {
        
        $issue = $this->service->create($request->validated());
        
        return $this->ok(new IssueResource($issue), Response::HTTP_CREATED);
    }

    public function show(int $id): JsonResponse
    {
        $issue = $this->service->find($id);

        return $this->ok(new IssueResource($issue));
    }

    public function update(UpdateIssueRequest $request, int $id): JsonResponse
    {
        $issue = $this->service->find($id);
        $issue = $this->service->update($issue, $request->validated());

        return $this->ok(new IssueResource($issue));
    }
}
