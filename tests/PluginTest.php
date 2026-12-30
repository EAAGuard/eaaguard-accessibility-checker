<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Tests;

use EAAGuard\AccessibilityChecker\Admin\Action;
use EAAGuard\AccessibilityChecker\Admin\ProblemsView;
use EAAGuard\AccessibilityChecker\Admin\Screen;
use EAAGuard\AccessibilityChecker\Plugin;
use EAAGuard\AccessibilityChecker\Tests\Support\FakeEaaguard;
use EAAGuard\AccessibilityChecker\Tests\Support\PluginTestCase;
use EAAGuard\AccessibilityChecker\Translations;

final class PluginTest extends PluginTestCase
{
    private const FOLDER = __DIR__ . '/../eaaguard-accessibility-checker';

    public function testBeforeConnectingNothingIsSentAndTheExamplesAreMarked(): void
    {
        $page = $this->page();
        self::assertSame([], $this->eaaguard->calls());
        self::assertSame(3, substr_count($page, 'role="img"'));
        self::assertSame(3, substr_count($page, '>Example<'));
        foreach (['https://eaaguard.com/compare/', 'https://eaaguard.com/legal/tos/', 'https://eaaguard.com/legal/privacy/', 'https://eaaguard.com/docs/wordpress/'] as $address) {
            self::assertStringContainsString($address, $page);
        }
    }

    /** @dataProvider actions */
    public function testNoButtonWorksWithoutTheRightOrTheNonce(Action $action): void
    {
        $_REQUEST = ['_wpnonce' => 'wrong'];
        foreach (['administrator', 'editor'] as $role) {
            wp_set_current_user(self::factory()->user->create(['role' => $role]));
            try {
                do_action("admin_post_{$action->value}");
                self::fail('The button works');
            } catch (\WPDieException $e) {
                self::assertSame($role === 'editor' ? 'You are not allowed to do this.' : 'The link you followed has expired.', strtok($e->getMessage(), '<'));
            }
        }
        self::assertSame([], $this->eaaguard->calls());
    }

    /** @return array<string, array{Action}> */
    public function actions(): array
    {
        return array_column(array_map(static fn (Action $action): array => [$action->value, [$action]], Action::cases()), 1, 0);
    }

    public function testTheBoxOnTheDashboardStandsOnlyOnAConnectedWebsite(): void
    {
        global $wp_meta_boxes;
        require_once ABSPATH . 'wp-admin/includes/dashboard.php';
        set_current_screen('dashboard');
        do_action('wp_dashboard_setup');
        self::assertFalse(isset($wp_meta_boxes['dashboard']['normal']['core']['eaaguard_results']));
        $this->connect();
        do_action('wp_dashboard_setup');
        $show = $wp_meta_boxes['dashboard']['normal']['core']['eaaguard_results']['callback'];
        $this->eaaguard->data('GET /website-access', FakeEaaguard::overview())->refuse('GET /website-access', 401);
        self::assertStringContainsString('<dd>3</dd>', get_echo($show));
        delete_option('eaaguard_answers');
        self::assertStringContainsString('connect the website again', get_echo($show));
        unset($GLOBALS['current_screen']);
    }

    public function testTheStyleIsLoadedOnlyWhereThePluginShowsSomething(): void
    {
        remove_all_actions('admin_enqueue_scripts');
        (new Plugin(self::FOLDER . '/eaaguard-accessibility-checker.php'))->start();
        do_action('admin_enqueue_scripts', 'edit.php');
        self::assertFalse(wp_style_is('eaaguard-admin'));
        do_action('admin_enqueue_scripts', Screen::HOOK);
        self::assertTrue(wp_style_is('eaaguard-admin'));
    }

    public function testInTheAdminAreaThePluginSetsItsHooks(): void
    {
        remove_all_actions('admin_menu');
        require self::FOLDER . '/eaaguard-accessibility-checker.php';
        self::assertTrue(has_action('admin_menu'));
        self::assertTrue(has_action('admin_post_eaaguard_connect'));
    }

    public function testTheListOfPluginsLeadsToThePage(): void
    {
        $links = apply_filters('plugin_action_links_eaaguard-accessibility-checker/eaaguard-accessibility-checker.php', ['deactivate' => 'x']);
        self::assertSame(['eaaguard', 'deactivate'], array_keys($links));
    }

    public function testOnThePublicWebsiteOnlyTheConfirmationFileIsAnswered(): void
    {
        set_current_screen('front');
        remove_all_actions('admin_menu');
        remove_all_actions('init');
        (new Plugin(self::FOLDER . '/eaaguard-accessibility-checker.php'))->start();
        self::assertFalse(has_action('admin_menu'));
        self::assertTrue(has_action('init'));
        unset($GLOBALS['current_screen']);
    }

    /** @dataProvider locales */
    public function testEveryFormOfADeliveredLanguageIsTranslated(string $locale, string $text, string $page): void
    {
        add_filter('determine_locale', static fn (): string => $locale);
        (new Translations(self::FOLDER . '/languages'))->load();
        self::assertSame($text, __('Problems', 'eaaguard-accessibility-checker'));
        self::assertStringContainsString("href=\"https://eaaguard.com{$page}\"", $this->page());
        unload_textdomain('eaaguard-accessibility-checker');
    }

    public function testOneEnglishWordWithTwoMeaningsHasTwoTranslations(): void
    {
        add_filter('determine_locale', static fn (): string => 'de_DE');
        (new Translations(self::FOLDER . '/languages'))->load();
        self::assertSame('Offen', ProblemsView::state(null));
        self::assertSame('Öffnen', __('Open', 'eaaguard-accessibility-checker'));
        unload_textdomain('eaaguard-accessibility-checker');
    }

    /** @return array<string, array{string, string, string}> */
    public function locales(): array
    {
        return ['Austria' => ['de_AT', 'Fehler', '/de/compare/'], 'Poland' => ['pl_PL', 'Problems', '/compare/']];
    }

    public function testDeletingThePluginEndsTheAccessAndRemovesItsData(): void
    {
        $post = self::factory()->post->create();
        $this->leaveTraces($post);
        $this->eaaguard->on('POST /oauth/revoke', 200, []);
        $this->uninstall();
        self::assertSame(['POST /oauth/revoke'], $this->eaaguard->calls());
        $this->assertNothingIsLeft($post);
    }

    /** @group ms-required */
    public function testOnANetworkEveryWebsiteIsCleaned(): void
    {
        $this->eaaguard->on('POST /oauth/revoke', 200, []);
        $sites = [get_current_blog_id(), self::factory()->blog->create()];
        foreach ($sites as $site) {
            switch_to_blog($site);
            $this->leaveTraces(self::factory()->post->create());
            update_option('home', 'https://shop.example');
            restore_current_blog();
        }
        $this->uninstall();
        self::assertCount(2, $this->eaaguard->calls());
        foreach ($sites as $site) {
            switch_to_blog($site);
            $this->assertNothingIsLeft((int) get_posts(['fields' => 'ids'])[0]);
            restore_current_blog();
        }
    }

    private function leaveTraces(int $post): void
    {
        $this->connect();
        update_option('eaaguard_answers', ['x' => ['at' => 1, 'data' => []]]);
        update_option('eaaguard_confirmation', FakeEaaguard::TOKEN);
        update_post_meta($post, '_eaaguard_statement', 'de');
    }

    private function assertNothingIsLeft(int $post): void
    {
        foreach (['connection', 'answers', 'confirmation'] as $option) {
            self::assertFalse(get_option("eaaguard_{$option}"));
        }
        self::assertSame('', get_post_meta($post, '_eaaguard_statement', true));
    }

    private function uninstall(): void
    {
        if (!defined('WP_UNINSTALL_PLUGIN')) {
            define('WP_UNINSTALL_PLUGIN', 'eaaguard-accessibility-checker/eaaguard-accessibility-checker.php');
        }
        require self::FOLDER . '/uninstall.php';
    }
}
