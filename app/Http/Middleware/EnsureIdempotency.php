<?php

namespace App\Http\Middleware;

use App\Http\Problems\ProblemException;
use App\Http\Problems\ProblemType;
use App\Models\IdempotencyKey;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

final class EnsureIdempotency
{
    private const string HEADER = 'Idempotency-Key';

    private const int MIN_KEY_LENGTH = 8;

    private const int MAX_KEY_LENGTH = 100;

    public function handle(Request $request, Closure $next): Response
    {
        $key = $this->key($request);
        $fingerprint = $this->fingerprint($request);
        $record = IdempotencyKey::query()->createOrFirst(['user_id' => $this->ownerId($request), 'key' => $key], ['fingerprint' => $fingerprint]);

        if (! $record->wasRecentlyCreated) {
            return $this->replay($record, $fingerprint);
        }

        $response = $next($request);
        $this->remember($record, $response);

        return $response;
    }

    private function ownerId(Request $request): int
    {
        $user = $request->user();

        return $user instanceof User ? $user->id : throw new LogicException('Une clé d\'idempotence appartient toujours à un utilisateur connecté.');
    }

    private function key(Request $request): string
    {
        $key = (string) $request->header(self::HEADER);
        $length = mb_strlen($key);

        if ($length < self::MIN_KEY_LENGTH || $length > self::MAX_KEY_LENGTH) {
            throw new ProblemException(ProblemType::MissingIdempotencyKey, sprintf(
                "L'en-tête %s est obligatoire : une clé unique de %d à %d caractères par tentative de paiement.",
                self::HEADER,
                self::MIN_KEY_LENGTH,
                self::MAX_KEY_LENGTH,
            ));
        }

        return $key;
    }

    private function fingerprint(Request $request): string
    {
        return hash('sha256', $request->method().' '.$request->getPathInfo().' '.$request->getContent());
    }

    private function replay(IdempotencyKey $record, string $fingerprint): Response
    {
        if ($record->fingerprint !== $fingerprint) {
            throw new ProblemException(ProblemType::IdempotencyKeyReused, 'Cette clé a déjà servi pour une autre requête : générez une nouvelle clé.');
        }

        if ($record->response_status === null) {
            throw new ProblemException(ProblemType::RequestInProgress, 'La première requête envoyée avec cette clé est encore en cours : réessayez dans un instant.');
        }

        return new Response($record->response_body, $record->response_status, ['Content-Type' => $record->response_content_type]);
    }

    private function remember(IdempotencyKey $record, Response $response): void
    {
        if ($response->isServerError()) {
            $record->delete();

            return;
        }

        $record->update([
            'response_status' => $response->getStatusCode(),
            'response_content_type' => $response->headers->get('Content-Type'),
            'response_body' => $response->getContent(),
        ]);
    }
}
