<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Api;

/** Why EAAGuard did not do what was asked. Every case has its own sentence, see Admin\FailureText. */
enum ApiFailure: string
{
    case Unreachable = 'unreachable';
    case BadAnswer = 'bad_answer';
    case KeyRefused = 'key_refused';
    case AccountLocked = 'account_locked';
    case PlanNeeded = 'plan_needed';
    case PlanLimit = 'plan_limit';
    case PausedByPlan = 'paused_by_plan';
    case ScanInProgress = 'scan_in_progress';
    case NotConfirmed = 'not_confirmed';
    case ConfirmationFailed = 'confirmation_failed';
    case TooManyRequests = 'too_many_requests';
    case NotFound = 'not_found';
    case Refused = 'refused';

    /** @param array<string, mixed> $errors the field "errors" of the answer */
    public static function of(int $status, array $errors): self
    {
        $code = $errors['code'] ?? null;
        return match (true) {
            $status === 401 => self::KeyRefused,
            $status === 423 => self::AccountLocked,
            $status === 402 => self::PlanNeeded,
            $status === 429 => self::TooManyRequests,
            $status === 404 => self::NotFound,
            $code === 'plan_limit' => self::PlanLimit,
            $code === 'paused_by_plan_limit' => self::PausedByPlan,
            $code === 'scan_in_progress' => self::ScanInProgress,
            isset($errors['verification_required']) => self::NotConfirmed,
            $status === 422 => self::ConfirmationFailed,
            $status >= 500 => self::Unreachable,
            default => self::Refused,
        };
    }

    public function exception(): ApiException
    {
        return new ApiException($this);
    }

    /** It says something about the moment, not about the connection: older figures are still worth showing. */
    public function isPassing(): bool
    {
        return in_array($this, [self::Unreachable, self::BadAnswer, self::TooManyRequests], true);
    }
}
