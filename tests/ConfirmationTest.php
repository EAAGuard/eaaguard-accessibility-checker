<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Tests;

use EAAGuard\AccessibilityChecker\Admin\Action;
use EAAGuard\AccessibilityChecker\Confirmation\ConfirmationFile;
use EAAGuard\AccessibilityChecker\Tests\Support\FakeEaaguard;
use EAAGuard\AccessibilityChecker\Tests\Support\PluginTestCase;

final class ConfirmationTest extends PluginTestCase
{
    private const ASK = 'GET /website-access/confirmation';
    private const CHECK = 'POST /website-access/confirmation';

    /** @return ?string what a visitor gets, null when WordPress answers as always */
    private function visit(string $address): ?string
    {
        $_SERVER['REQUEST_URI'] = $address;
        $isEnded = false;
        ob_start();
        (new ConfirmationFile(static function () use (&$isEnded): void {
            $isEnded = true;
        }))->answer();
        $text = (string) ob_get_clean();
        return $isEnded ? $text : null;
    }

    public function testTheFileIsThereOnlyUntilTheWebsiteIsConfirmed(): void
    {
        self::assertNull($this->visit(ConfirmationFile::PATH));
        update_option('eaaguard_confirmation', FakeEaaguard::TOKEN);
        self::assertSame(FakeEaaguard::TOKEN, $this->visit(ConfirmationFile::PATH . '?x=1'));
        self::assertNull($this->visit('/'));
        $this->connect();
        $this->eaaguard->data(self::ASK, ['is_confirmed' => true]);
        $this->press(Action::Confirm);
        self::assertStringContainsString('The website is confirmed', $this->message());
        self::assertNull($this->visit(ConfirmationFile::PATH));
    }

    /** @dataProvider strangeAnswers */
    public function testNothingButATokenIsShownToVisitors(mixed $answer): void
    {
        $this->connect();
        $this->eaaguard->data(self::ASK, $answer);
        $this->press(Action::Confirm);
        self::assertStringContainsString('could not read the answer', $this->message());
        self::assertFalse(get_option('eaaguard_confirmation'));
    }

    /** @return array<string, array{mixed}> */
    public function strangeAnswers(): array
    {
        return [
            'another file' => [['is_confirmed' => false, 'path' => '/index.php', 'content' => FakeEaaguard::TOKEN]],
            'no content' => [['is_confirmed' => false, 'path' => ConfirmationFile::PATH]],
            'a script' => [['is_confirmed' => false, 'path' => ConfirmationFile::PATH, 'content' => '<script>alert(1)</script>0123456789012']],
            'no data' => ['text'],
        ];
    }

    public function testTheScreenExplainsWhatToDo(): void
    {
        $this->connect();
        $this->eaaguard->data('GET /website-access', FakeEaaguard::overview(['verified_at' => null]))
            ->data(self::ASK, ['is_confirmed' => false, 'path' => ConfirmationFile::PATH, 'content' => FakeEaaguard::TOKEN])
            ->refuse(self::CHECK, 422, ['reason' => 'not_found']);
        $page = $this->page();
        self::assertStringContainsString(ConfirmationFile::PATH, $page);
        self::assertStringContainsString('https://eaaguard.com/app/site/?id=' . FakeEaaguard::WEBSITE, $page);
        $this->press(Action::Confirm);
        self::assertSame('bad: EAAGuard could not read the confirmation file of this website.', $this->message());
    }
}
