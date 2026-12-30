<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

use EAAGuard\AccessibilityChecker\Api\ApiFailure;

/** What to tell the owner when EAAGuard has not done something. */
final class FailureText
{
    public static function of(ApiFailure $failure): string
    {
        return match ($failure) {
            ApiFailure::Unreachable => __('EAAGuard is not answering at the moment. Please try again in a few minutes.', 'eaaguard-accessibility-checker'),
            ApiFailure::BadAnswer => __('The plugin could not read the answer from EAAGuard. Please try again, or update the plugin if there is a newer version.', 'eaaguard-accessibility-checker'),
            ApiFailure::KeyRefused => __('This connection was ended in the EAAGuard account, or nobody used it for 90 days. Please connect the website again.', 'eaaguard-accessibility-checker'),
            ApiFailure::AccountLocked => __('The EAAGuard account is locked. Please contact EAAGuard.', 'eaaguard-accessibility-checker'),
            ApiFailure::PlanNeeded => __('The EAAGuard account has no paid plan at the moment. The website stays connected, and the results come back as soon as there is one.', 'eaaguard-accessibility-checker'),
            ApiFailure::PlanLimit => __('You have used all the scans you can start yourself. Scheduled scans continue.', 'eaaguard-accessibility-checker'),
            ApiFailure::PausedByPlan => __('This website is paused because your plan includes fewer websites. Choose a larger plan, or pause another website in your account.', 'eaaguard-accessibility-checker'),
            ApiFailure::ScanInProgress => __('A scan of this website is already waiting or running.', 'eaaguard-accessibility-checker'),
            ApiFailure::NotConfirmed => __('EAAGuard first has to check that this website is yours.', 'eaaguard-accessibility-checker'),
            ApiFailure::ConfirmationFailed => __('EAAGuard could not read the confirmation file of this website.', 'eaaguard-accessibility-checker'),
            ApiFailure::TooManyRequests => __('That was too many requests in a short time. Please wait a minute.', 'eaaguard-accessibility-checker'),
            ApiFailure::NotFound => __('This no longer exists. A newer scan may have replaced it.', 'eaaguard-accessibility-checker'),
            ApiFailure::Refused => __('EAAGuard did not accept this. Please try again.', 'eaaguard-accessibility-checker'),
        };
    }
}
