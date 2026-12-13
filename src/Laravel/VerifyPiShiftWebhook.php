<?php

declare(strict_types=1);

namespace PiShift\Live\Laravel;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PiShift\Live\Exceptions\InvalidSignatureException;
use PiShift\Live\Webhook;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware for the webhook endpoint: refuses unsigned or replayed
 * requests with 401 and puts the event on the request as "pishift_event".
 */
final class VerifyPiShiftWebhook
{
    public function __construct(private readonly Repository $config) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $event = Webhook::verify(
                $request->getContent(),
                (string) $request->headers->get('X-PiShift-Signature', ''),
                (string) $this->config->get('pishift-live.webhook_secret'),
            );
        } catch (InvalidSignatureException $e) {
            return new JsonResponse(['error' => $e->errorCode], 401);
        }

        $request->attributes->set('pishift_event', $event);

        return $next($request);
    }
}
