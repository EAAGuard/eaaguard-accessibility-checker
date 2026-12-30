<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

use EAAGuard\AccessibilityChecker\Api\ApiException;
use EAAGuard\AccessibilityChecker\Api\ApiFailure;
use EAAGuard\AccessibilityChecker\Api\WebsiteAccess;
use EAAGuard\AccessibilityChecker\Confirmation\Confirmation;
use EAAGuard\AccessibilityChecker\Connection\Connection;
use EAAGuard\AccessibilityChecker\Connection\ConnectionStore;
use EAAGuard\AccessibilityChecker\Connection\Connector;
use EAAGuard\AccessibilityChecker\Connection\Website;
use EAAGuard\AccessibilityChecker\Results\Answers;
use EAAGuard\AccessibilityChecker\Statement\StatementPages;

/** Does what the buttons ask for: only for people with the right, only with a nonce, and always back to the page of the plugin. */
final class Actions
{
    public function __construct(
        private readonly Connector $connector,
        private readonly ConnectionStore $store,
        private readonly Confirmation $confirmation,
        private readonly WebsiteAccess $access,
        private readonly Answers $answers,
        private readonly StatementPages $pages,
        private readonly Message $message,
    ) {
    }

    public function register(): void
    {
        foreach (Action::cases() as $action) {
            add_action("admin_post_{$action->value}", fn () => $this->run($action));
        }
    }

    private function run(Action $action): never
    {
        if (!current_user_can(Screen::RIGHT)) {
            wp_die(esc_html__('You are not allowed to do this.', 'eaaguard-accessibility-checker'), '', ['response' => 403]);
        }
        check_admin_referer($action->value);
        try {
            $target = match ($action) {
                Action::Connect => $this->connect(),
                Action::Disconnect => $this->disconnect(),
                Action::Confirm => $this->confirm(),
                Action::StartScan => $this->startScan(),
                Action::Refresh => $this->refresh(),
                Action::CreateStatement => $this->createStatement(),
            };
        } catch (ApiException $e) {
            $this->fail($e);
            $target = Screen::url();
        }
        $this->goTo($target);
    }

    /** The browser is back from EAAGuard, with a code or with a refusal. */
    public function finishConnecting(): void
    {
        [$code, $state, $error] = array_map(Screen::parameter(...), ['code', 'state', 'error']);
        if ($state === '' || !current_user_can(Screen::RIGHT)) {
            return;
        }
        if ($code === '') {
            $this->message->keep(false, $error === 'access_denied'
                ? __('The website was not connected because you refused it at EAAGuard.', 'eaaguard-accessibility-checker')
                : __('EAAGuard could not connect the website. Please try again.', 'eaaguard-accessibility-checker'));
            $this->goTo(Screen::url());
        }
        $website = Website::here();
        try {
            if ($this->connector->finish(get_current_user_id(), $website, Screen::returnAddress($website), $code, $state)) {
                $this->answers->forget();
                $this->message->keep(true, __('The website is connected.', 'eaaguard-accessibility-checker'));
                $this->confirmation->run($this->connection()->key);
            } else {
                $this->message->keep(false, __('You did not start this connection, or you started it more than 15 minutes ago. Please press "Connect" again.', 'eaaguard-accessibility-checker'));
            }
        } catch (ApiException $e) {
            // Right after connecting this is about the confirmation, and its own screen explains it.
            if ($this->store->read() === null) {
                $this->fail($e);
            }
        }
        $this->goTo(Screen::url());
    }

    private function connect(): string
    {
        $website = Website::here();
        if (!$website->canConnect()) {
            throw ApiFailure::Refused->exception();
        }
        return $this->connector->start(get_current_user_id(), $website, Screen::returnAddress($website));
    }

    private function disconnect(): string
    {
        $isEnded = $this->connector->end(Website::here());
        $this->answers->forget();
        $this->message->keep($isEnded, $isEnded
            ? __('The website is disconnected.', 'eaaguard-accessibility-checker')
            : __('The key is deleted here, but EAAGuard did not answer, so the key may still be valid there. Please end the access in your EAAGuard account under Settings, Password and access.', 'eaaguard-accessibility-checker'));
        return Screen::url();
    }

    private function confirm(): string
    {
        $this->confirmation->run($this->connection()->key);
        $this->answers->forget();
        $this->message->keep(true, __('The website is confirmed. You can start the first scan now.', 'eaaguard-accessibility-checker'));
        return Screen::url();
    }

    private function startScan(): string
    {
        $this->access->startScan($this->connection()->key);
        $this->answers->forget();
        $this->message->keep(true, __('The scan will start soon. You can close this page in the meantime.', 'eaaguard-accessibility-checker'));
        return Screen::url();
    }

    private function refresh(): string
    {
        $this->answers->forget();
        return Screen::url();
    }

    private function createStatement(): string
    {
        $language = sanitize_key(wp_unslash($_POST['language'] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in run()
        $page = $this->pages->create($language, $this->access->statement($this->connection()->key, $language));
        if ($page === 0) {
            $this->message->keep(false, __('WordPress could not create the page.', 'eaaguard-accessibility-checker'));
            return Screen::url();
        }
        return (string) get_edit_post_link($page, 'raw');
    }

    /** The key of a copied website belongs to the original, so nothing is done with it here. */
    private function connection(): Connection
    {
        $connection = $this->store->read();
        return $connection !== null && Website::here()->isAt($connection->address) ? $connection : throw ApiFailure::KeyRefused->exception();
    }

    private function fail(ApiException $e): void
    {
        $this->message->keep(false, FailureText::of($e->failure));
    }

    private function goTo(string $url): never
    {
        // Only addresses of this admin area and the page of EAAGuard come here, none from the request.
        wp_redirect($url); exit; // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect, Generic.Formatting.DisallowMultipleStatements -- see above
    }
}
