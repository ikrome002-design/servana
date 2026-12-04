<?php

declare(strict_types=1);

namespace App\Domain\Billing\Exceptions;

use App\Http\Middleware\CorrelationIdMiddleware;
use App\Support\CorrelationId;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PreferredPersonnelFeeReviewException extends Exception
{
    private function __construct(string $message, private readonly string $errorCode, private readonly int $status)
    {
        parent::__construct($message);
    }

    public static function makerIsChecker(): self
    {
        return new self('A different administrator must approve this proposal.', 'maker_is_checker', 403);
    }

    public static function notCreator(): self
    {
        return new self('Only the administrator who created this proposal may edit it.', 'permission_denied', 403);
    }

    public static function unverifiedDraft(): self
    {
        return new self('This draft predates version tracking. Cancel it and create a new proposal.', 'conflict', 409);
    }

    public static function staleVersion(): self
    {
        return new self('This proposal has changed. Refresh and review the current version.', 'conflict', 409);
    }

    public static function predecessorChanged(): self
    {
        return new self('The rule being replaced has changed. Create a new proposal against the current rule.', 'conflict', 409);
    }

    public static function windowPassed(): self
    {
        return new self('The proposed effective date has passed. Set a current or future date and review the proposal again.', 'conflict', 409);
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => $this->errorCode,
                'message' => $this->getMessage(),
                'fields' => (object) [],
                'meta' => (object) [],
            ],
        ], $this->status, [CorrelationIdMiddleware::HEADER => (string) app(CorrelationId::class)->get()]);
    }
}
