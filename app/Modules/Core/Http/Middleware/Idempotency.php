<?php

declare(strict_types=1);

namespace App\Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Idempotence des opérations sensibles de l'API (en-tête « Idempotency-Key », 8 à 100 caractères).
 * - Même clé + même requête : la réponse enregistrée est rejouée (en-tête Idempotent-Replayed: true).
 * - Même clé + requête différente : 422 « idempotency_key_reused ».
 * - Requête en cours avec la même clé : 409.
 * Les clés expirent après 24 h. Les réponses 5xx ne sont pas mémorisées (nouvelle tentative possible).
 */
final class Idempotency
{
    public const string HEADER = 'Idempotency-Key';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header(self::HEADER);
        $user = $request->user();
        if (! is_string($key) || $key === '' || $user === null) {
            return $next($request);
        }
        if (! preg_match('/^[A-Za-z0-9._:-]{8,100}$/', $key)) {
            return new JsonResponse(['message' => 'En-tête Idempotency-Key invalide (8 à 100 caractères).', 'code' => 'invalid_idempotency_key'], 422);
        }

        $hash = hash('sha256', $request->method().'|'.$request->path().'|'.json_encode($request->all()));
        DB::table('idempotency_keys')->where('expires_at', '<', now())->delete();

        $existing = DB::table('idempotency_keys')->where('user_id', $user->getAuthIdentifier())->where('key', $key)->first();
        if ($existing !== null) {
            if ($existing->request_hash !== $hash) {
                return new JsonResponse(['message' => 'Cette clé d\'idempotence a déjà servi pour une autre requête.', 'code' => 'idempotency_key_reused'], 422);
            }
            if ($existing->response_status === null) {
                return new JsonResponse(['message' => 'Une requête avec cette clé est en cours de traitement.', 'code' => 'conflict'], 409);
            }

            return new JsonResponse(json_decode((string) $existing->response_body, true), (int) $existing->response_status, ['Idempotent-Replayed' => 'true']);
        }

        $id = DB::table('idempotency_keys')->insertGetId([
            'user_id' => $user->getAuthIdentifier(),
            'key' => $key,
            'method' => $request->method(),
            'path' => mb_substr($request->path(), 0, 255),
            'request_hash' => $hash,
            'expires_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $next($request);

        if ($response->getStatusCode() >= 500 || ! $response instanceof JsonResponse) {
            DB::table('idempotency_keys')->where('id', $id)->delete();
        } else {
            DB::table('idempotency_keys')->where('id', $id)->update([
                'response_status' => $response->getStatusCode(),
                'response_body' => $response->getContent(),
                'updated_at' => now(),
            ]);
        }

        return $response;
    }
}
