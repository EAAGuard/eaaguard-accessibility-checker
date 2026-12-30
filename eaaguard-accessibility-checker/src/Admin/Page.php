<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

use EAAGuard\AccessibilityChecker\Api\ApiException;
use EAAGuard\AccessibilityChecker\Api\ApiFailure;
use EAAGuard\AccessibilityChecker\Connection\Connection;
use EAAGuard\AccessibilityChecker\Connection\ConnectionStore;
use EAAGuard\AccessibilityChecker\Connection\Website;
use EAAGuard\AccessibilityChecker\Results\Results;

/** Chooses what the page of the plugin shows. */
final class Page
{
    public function __construct(
        private readonly ConnectionStore $store,
        private readonly Results $results,
        private readonly Message $message,
        private readonly IntroductionView $introduction,
        private readonly CopyView $copy,
        private readonly ConfirmationView $confirmation,
        private readonly ResultsView $overview,
        private readonly ProblemView $problem,
    ) {
    }

    public function show(): void
    {
        echo '<div class="wrap eaaguard"><h1>' . esc_html__('EAAGuard Accessibility Checker', 'eaaguard-accessibility-checker') . '</h1>';
        $this->message->show();
        $website = Website::here();
        $connection = $this->store->read();
        if ($connection === null) {
            $this->introduction->show($website, false);
        } elseif (!$website->isAt($connection->address)) {
            $this->copy->show($connection->address);
        } else {
            $this->connected($website, $connection);
        }
        echo '</div>';
    }

    private function connected(Website $website, Connection $connection): void
    {
        try {
            $this->results($connection->key);
        } catch (ApiException $e) {
            Message::box('error', FailureText::of($e->failure));
            match ($e->failure) {
                ApiFailure::KeyRefused => $this->introduction->show($website, false),
                ApiFailure::PlanNeeded => $this->introduction->show($website, true),
                default => $this->retry(),
            };
        }
    }

    private function results(string $key): void
    {
        $overview = $this->results->overview($key);
        if ($overview->failure !== null) {
            /* translators: 1: a sentence about what went wrong, 2: date and time */
            Message::box('warning', sprintf(__('%1$s These figures are from %2$s.', 'eaaguard-accessibility-checker'), FailureText::of($overview->failure), Moment::at($overview->receivedAt)));
        }
        if ($overview->data['website']['verified_at'] === null) {
            $this->confirmation->show($overview->data);
            return;
        }
        $scan = $overview->data['latest_scan']['uuid'] ?? null;
        $offset = Screen::offset();
        $id = Screen::parameter(Screen::PROBLEM);
        if ($scan !== null && $id !== '') {
            $this->problem->show($id, $this->results->problem($key, $scan, $id, $offset)->data, $offset);
            return;
        }
        $this->overview->show($overview, $scan === null ? null : $this->results->problems($key, $scan, $offset)->data, $offset);
    }

    private function retry(): void
    {
        echo '<div class="eaaguard-actions">';
        Action::Refresh->button(__('Try again', 'eaaguard-accessibility-checker'), true);
        Action::Disconnect->button(__('Disconnect', 'eaaguard-accessibility-checker'));
        echo '</div>';
    }
}
