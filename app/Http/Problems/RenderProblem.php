<?php

namespace App\Http\Problems;

use App\Exceptions\MalformedJsonException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

final class RenderProblem
{
    public function __invoke(Throwable $exception, Request $request): JsonResponse
    {
        return match (true) {
            $exception instanceof MalformedJsonException => $this->typed($request, ProblemType::InvalidJson),
            $exception instanceof ValidationException => $this->typed($request, ProblemType::ValidationError, ['errors' => $this->fieldErrors($exception)]),
            $exception instanceof NotFoundHttpException => $this->typed($request, ProblemType::NotFound),
            $exception instanceof ProblemException => $this->typed($request, $exception->type, ['detail' => $exception->getMessage()], $exception->getHeaders()),
            $exception instanceof HttpExceptionInterface => $this->generic($request, $exception),
            default => $this->typed($request, ProblemType::InternalError),
        };
    }

    /**
     * @param  array<string, mixed>  $extensions
     * @param  array<string, mixed>  $headers
     */
    private function typed(Request $request, ProblemType $type, array $extensions = [], array $headers = []): JsonResponse
    {
        return $this->problem($request, $type->status(), $type->uri(), $type->title(), $extensions, $headers);
    }

    private function generic(Request $request, HttpExceptionInterface $exception): JsonResponse
    {
        $status = $exception->getStatusCode();

        return $this->problem($request, $status, 'about:blank', Response::$statusTexts[$status] ?? 'Error', headers: $exception->getHeaders());
    }

    /**
     * @param  array<string, mixed>  $extensions
     * @param  array<string, mixed>  $headers
     */
    private function problem(Request $request, int $status, string $type, string $title, array $extensions = [], array $headers = []): JsonResponse
    {
        return new JsonResponse([
            'type' => $type,
            'title' => $title,
            'status' => $status,
            'instance' => $request->getPathInfo(),
            ...$extensions,
        ], $status, [...$headers, 'Content-Type' => 'application/problem+json']);
    }

    /**
     * @return list<array{field: string, detail: string}>
     */
    private function fieldErrors(ValidationException $exception): array
    {
        $errors = [];

        foreach ($exception->errors() as $field => $messages) {
            foreach ($messages as $message) {
                $errors[] = ['field' => $field, 'detail' => $message];
            }
        }

        return $errors;
    }
}
