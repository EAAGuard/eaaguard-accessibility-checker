<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Tests;

use EAAGuard\AccessibilityChecker\Admin\Action;
use EAAGuard\AccessibilityChecker\Admin\Screen;
use EAAGuard\AccessibilityChecker\Tests\Support\FakeEaaguard;
use EAAGuard\AccessibilityChecker\Tests\Support\PluginTestCase;

final class StatementTest extends PluginTestCase
{
    private const DRAFT = 'GET /website-access/statements/de';

    /** @param list<string> $languages */
    private function show(array $languages): string
    {
        $this->connect();
        $this->eaaguard->data('GET /website-access', FakeEaaguard::overview([], ['latest_scan' => null, 'statement_languages' => $languages]));
        return $this->page();
    }

    public function testADraftBecomesADraftPageWithoutScripts(): void
    {
        $this->connect();
        $this->eaaguard->data(self::DRAFT, ['content_html' => '<article lang="de"><h1>Erkl&auml;rung f&uuml;r A &amp; B</h1><p>Text \\ und <b>mehr</b></p><script>alert(1)</script></article>']);
        $target = $this->press(Action::CreateStatement, ['language' => 'de']);
        $page = get_posts(['post_type' => 'page', 'post_status' => 'draft'])[0];
        self::assertStringContainsString("post.php?post={$page->ID}&action=edit", $target);
        self::assertSame('Erklärung für A & B', $page->post_title);
        // Older versions of WordPress leave the words of a script as text.
        self::assertSame('<article lang="de"><p>Text \\ und <b>mehr</b></p></article>', str_replace('alert(1)', '', $page->post_content));
        $html = $this->show(['de']);
        self::assertStringContainsString('Create a new draft page: German', $html);
        self::assertStringContainsString('Open the page: German', $html);
    }

    public function testEveryLanguageHasItsButton(): void
    {
        $page = $this->show(['en', 'de', 'fr', 'es', 'it', 'nl', 'pt']);
        foreach (['English', 'German', 'French', 'Spanish', 'Italian', 'Dutch', 'pt'] as $language) {
            self::assertStringContainsString("Create a draft page: {$language}<", $page);
        }
    }

    public function testWithoutADraftTheAccountIsNamed(): void
    {
        self::assertStringContainsString('https://eaaguard.com/app/statements/?site=' . FakeEaaguard::WEBSITE, $this->show([]));
    }

    public function testADraftThatIsGoneOrUnreadableMakesNoPage(): void
    {
        $this->connect();
        $this->eaaguard->refuse(self::DRAFT, 404)->data(self::DRAFT, ['content_html' => null]);
        self::assertSame(Screen::url(), $this->press(Action::CreateStatement, ['language' => 'de']));
        self::assertStringContainsString('no longer exists', $this->message());
        $this->press(Action::CreateStatement, ['language' => 'de']);
        self::assertStringContainsString('could not read the answer', $this->message());
        self::assertSame([], get_posts(['post_type' => 'page', 'post_status' => 'draft']));
    }

    public function testAPageWordPressDoesNotTakeIsNamed(): void
    {
        $this->connect();
        $this->eaaguard->data(self::DRAFT, ['content_html' => '<p>Text</p>']);
        add_filter('wp_insert_post_empty_content', '__return_true');
        self::assertSame(Screen::url(), $this->press(Action::CreateStatement, ['language' => 'de']));
        self::assertSame('bad: WordPress could not create the page.', $this->message());
    }
}
