<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Tests;

use EAAGuard\AccessibilityChecker\Admin\Action;
use EAAGuard\AccessibilityChecker\Admin\Screen;
use EAAGuard\AccessibilityChecker\Tests\Support\FakeEaaguard;
use EAAGuard\AccessibilityChecker\Tests\Support\PluginTestCase;

final class ConnectingTest extends PluginTestCase
{
    /** With HTTPS, although WordPress does not know about it in this test. */
    private const RETURN = 'https://shop.example/wp-admin/admin.php?page=eaaguard';
    private const REGISTER = 'POST /oauth/register';
    private const TOKEN = 'POST /oauth/token';
    private const REVOKE = 'POST /oauth/revoke';
    private const CONFIRMATION = '/website-access/confirmation';

    /** @return array<string, string> what the page of EAAGuard is asked with */
    private function start(): array
    {
        $this->eaaguard->on(self::REGISTER, 201, ['client_id' => 'program-1']);
        [$page, $query] = explode('?', $this->press(Action::Connect), 2);
        self::assertSame('https://eaaguard.com/app/connect/', $page);
        parse_str($query, $asked);
        return $asked;
    }

    public function testTheBrowserGoesToEaaguardWithTheWebsiteAndWithoutASecret(): void
    {
        $asked = $this->start();
        self::assertSame(['redirect_uris' => [self::RETURN], 'client_name' => 'EAAGuard for WordPress'], array_reverse($this->eaaguard->bodyOf(self::REGISTER)));
        $saved = get_transient('eaaguard_connecting_' . get_current_user_id());
        self::assertSame([
            'response_type' => 'code',
            'client_id' => 'program-1',
            'redirect_uri' => self::RETURN,
            'scope' => 'website',
            'state' => $saved['state'],
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $saved['verifier'], true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            'resource' => 'https://eaaguard.com/api/v1/website-access',
            'website' => self::SITE,
        ], $asked);
        self::assertStringNotContainsString($saved['verifier'], implode(' ', $asked));
    }

    public function testTheKeyIsFetchedAndTheWebsiteConfirmedAtOnce(): void
    {
        $state = $this->start()['state'];
        $this->eaaguard->on(self::TOKEN, 200, ['access_token' => FakeEaaguard::KEY])
            ->data('GET ' . self::CONFIRMATION, ['is_confirmed' => false, 'path' => '/.well-known/eaaguard-site-verification.txt', 'content' => FakeEaaguard::TOKEN])
            ->data('POST ' . self::CONFIRMATION, ['is_confirmed' => true]);
        self::assertSame(Screen::url(), $this->comeBack(['code' => 'code-1', 'state' => $state]));
        self::assertSame(['key' => FakeEaaguard::KEY, 'address' => self::SITE], get_option('eaaguard_connection'));
        self::assertSame('good: The website is connected.', $this->message());
        self::assertFalse(get_option('eaaguard_confirmation'));
        $body = $this->eaaguard->bodyOf(self::TOKEN);
        self::assertSame(['authorization_code', 'program-1', 'code-1', self::RETURN], [$body['grant_type'], $body['client_id'], $body['code'], $body['redirect_uri']]);
        self::assertSame('Bearer ' . FakeEaaguard::KEY, end($this->eaaguard->requests)['args']['headers']['Authorization']);
    }

    public function testAConfirmationThatFailsLeavesTheConnectionAndTheFile(): void
    {
        $state = $this->start()['state'];
        $this->eaaguard->on(self::TOKEN, 200, ['access_token' => FakeEaaguard::KEY])
            ->data('GET ' . self::CONFIRMATION, ['is_confirmed' => false, 'path' => '/.well-known/eaaguard-site-verification.txt', 'content' => FakeEaaguard::TOKEN])
            ->refuse('POST ' . self::CONFIRMATION, 422, ['reason' => 'not_found']);
        $this->comeBack(['code' => 'code-1', 'state' => $state]);
        self::assertSame('good: The website is connected.', $this->message());
        self::assertSame(FakeEaaguard::TOKEN, get_option('eaaguard_confirmation'));
    }

    public function testACodeSomebodyElseHasStartedIsWorthNothing(): void
    {
        $this->start();
        $this->comeBack(['code' => 'code-1', 'state' => 'foreign']);
        self::assertStringContainsString('You did not start this connection', $this->message());
        self::assertFalse(get_option('eaaguard_connection'));
        self::assertNotContains(self::TOKEN, $this->eaaguard->calls());
    }

    public function testAReturnIsGoodOnce(): void
    {
        $state = $this->start()['state'];
        $this->eaaguard->on(self::TOKEN, 400, ['error' => 'invalid_grant']);
        $this->comeBack(['code' => 'code-1', 'state' => $state]);
        self::assertSame('bad: EAAGuard did not accept this. Please try again.', $this->message());
        $this->comeBack(['code' => 'code-1', 'state' => $state]);
        self::assertStringContainsString('You did not start this connection', $this->message());
    }

    /** @dataProvider refusals */
    public function testARefusalIsNamed(string $error, string $text): void
    {
        $this->comeBack(['error' => $error, 'state' => 'x']);
        self::assertStringContainsString($text, $this->message());
    }

    /** @return array<string, array{string, string}> */
    public function refusals(): array
    {
        return ['by the person' => ['access_denied', 'because you refused it'], 'by EAAGuard' => ['invalid_target', 'could not connect']];
    }

    public function testWhoMayNotManageTheWebsiteFinishesNothing(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'editor']));
        $_GET = ['code' => 'code-1', 'state' => 'x'];
        do_action('load-' . Screen::HOOK);
        self::assertSame('', $this->message());
    }

    public function testAnAnswerWithoutAProgramOrAKeyIsNamed(): void
    {
        $this->eaaguard->on(self::REGISTER, 201, ['client_id' => '']);
        self::assertSame(Screen::url(), $this->press(Action::Connect));
        self::assertStringContainsString('could not read the answer', $this->message());
    }

    public function testWithoutHttpsThereIsNoConnection(): void
    {
        update_option('home', 'http://shop.example');
        self::assertSame(Screen::url(), $this->press(Action::Connect));
        self::assertSame([], $this->eaaguard->calls());
        $page = $this->page();
        self::assertStringContainsString('Only a website with HTTPS', $page);
        self::assertStringNotContainsString('value="eaaguard_connect"', $page);
    }

    public function testAWebsiteOnAComputerCanBeConnectedAndIsWarned(): void
    {
        update_option('home', 'http://localhost:8091');
        $page = $this->page();
        self::assertStringContainsString('cannot reach it', $page);
        self::assertStringContainsString('value="eaaguard_connect"', $page);
    }

    public function testConnectingAgainEndsTheOldKey(): void
    {
        update_option('eaaguard_connection', ['key' => 'eaaw_old', 'address' => self::SITE]);
        $state = $this->start()['state'];
        $this->eaaguard->on(self::TOKEN, 200, ['access_token' => FakeEaaguard::KEY])->on(self::REVOKE, 200, [])->data('GET ' . self::CONFIRMATION, ['is_confirmed' => true]);
        $this->comeBack(['code' => 'code-1', 'state' => $state]);
        self::assertSame(['token' => 'eaaw_old'], $this->eaaguard->bodyOf(self::REVOKE));
        self::assertSame(FakeEaaguard::KEY, get_option('eaaguard_connection')['key']);
    }

    public function testDisconnectingEndsTheKeyOnBothSides(): void
    {
        $this->connect();
        $this->eaaguard->on(self::REVOKE, 200, []);
        self::assertSame(Screen::url(), $this->press(Action::Disconnect));
        self::assertSame(['token' => FakeEaaguard::KEY], $this->eaaguard->bodyOf(self::REVOKE));
        self::assertFalse(get_option('eaaguard_connection'));
        self::assertSame('good: The website is disconnected.', $this->message());
    }

    public function testAKeyThatCouldNotBeEndedIsNotKeptSecret(): void
    {
        $this->connect();
        $this->eaaguard->isDown(self::REVOKE);
        $this->press(Action::Disconnect);
        self::assertFalse(get_option('eaaguard_connection'));
        self::assertStringContainsString('end the access in your EAAGuard account', $this->message());
    }

    public function testACopyOfTheWebsiteLeavesTheKeyAlone(): void
    {
        $this->connect('https://live.example/');
        $page = $this->page();
        self::assertStringContainsString('This is a copy of https://live.example/', $page);
        $this->press(Action::StartScan);
        self::assertStringContainsString('connect the website again', $this->message());
        $this->press(Action::Disconnect);
        self::assertFalse(get_option('eaaguard_connection'));
        self::assertSame([], $this->eaaguard->calls());
    }

    /** @dataProvider places */
    public function testTheSameWebsiteIsRecognised(string $address, bool $isSame): void
    {
        $this->connect($address);
        $this->eaaguard->data('GET /website-access', FakeEaaguard::overview([], ['latest_scan' => null]));
        self::assertSame(!$isSame, str_contains($this->page(), 'This is a copy of'));
    }

    /** @return array<string, array{string, bool}> */
    public function places(): array
    {
        return [
            'before HTTPS' => ['http://shop.example/', true],
            'with www' => ['https://www.SHOP.example/', true],
            'in a folder' => ['https://shop.example/test/', false],
            'on another host' => ['https://test.shop.example/', false],
        ];
    }
}
