<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker;

use EAAGuard\AccessibilityChecker\Admin\Actions;
use EAAGuard\AccessibilityChecker\Admin\ConfirmationView;
use EAAGuard\AccessibilityChecker\Admin\CopyView;
use EAAGuard\AccessibilityChecker\Admin\DashboardBox;
use EAAGuard\AccessibilityChecker\Admin\FiguresView;
use EAAGuard\AccessibilityChecker\Admin\IntroductionView;
use EAAGuard\AccessibilityChecker\Admin\Menu;
use EAAGuard\AccessibilityChecker\Admin\Message;
use EAAGuard\AccessibilityChecker\Admin\Page;
use EAAGuard\AccessibilityChecker\Admin\PagerView;
use EAAGuard\AccessibilityChecker\Admin\ProblemView;
use EAAGuard\AccessibilityChecker\Admin\ProblemsView;
use EAAGuard\AccessibilityChecker\Admin\ResultsView;
use EAAGuard\AccessibilityChecker\Admin\StatementView;
use EAAGuard\AccessibilityChecker\Api\Addresses;
use EAAGuard\AccessibilityChecker\Api\Client;
use EAAGuard\AccessibilityChecker\Api\WebsiteAccess;
use EAAGuard\AccessibilityChecker\Confirmation\Confirmation;
use EAAGuard\AccessibilityChecker\Confirmation\ConfirmationFile;
use EAAGuard\AccessibilityChecker\Connection\ConnectionStore;
use EAAGuard\AccessibilityChecker\Connection\Connector;
use EAAGuard\AccessibilityChecker\Connection\PendingConnections;
use EAAGuard\AccessibilityChecker\Connection\Website;
use EAAGuard\AccessibilityChecker\Results\Answers;
use EAAGuard\AccessibilityChecker\Results\Results;
use EAAGuard\AccessibilityChecker\Statement\StatementPages;

/** The only place where objects are made and hooks are set. */
final class Plugin
{
    public const VERSION = '1.0.0';
    private const ORIGIN = 'https://eaaguard.com';

    private readonly Addresses $addresses;
    private readonly Client $client;
    private readonly ConnectionStore $store;
    private readonly Connector $connector;
    private readonly Answers $answers;
    private readonly ConfirmationFile $confirmationFile;

    /** @param string $file the main file of the plugin */
    public function __construct(
        private readonly string $file,
    ) {
        // For the development of the plugin: another EAAGuard, named in wp-config.php.
        $this->addresses = new Addresses(defined('EAAGUARD_ORIGIN') ? (string) constant('EAAGUARD_ORIGIN') : self::ORIGIN);
        $this->client = new Client($this->addresses, self::VERSION);
        $this->store = new ConnectionStore();
        $this->connector = new Connector($this->client, $this->addresses, new PendingConnections(), $this->store);
        $this->answers = new Answers();
        $this->confirmationFile = new ConfirmationFile(static function (): void { exit; });
    }

    /** On the public website only the confirmation file is answered; everything else belongs to the admin area. */
    public function start(): void
    {
        add_action('init', $this->confirmationFile->answer(...), 1);
        if (!is_admin()) {
            return;
        }
        $access = new WebsiteAccess($this->client);
        $results = new Results($access, $this->answers);
        $message = new Message();
        $figures = new FiguresView();
        $pager = new PagerView();
        $pages = new StatementPages();
        $actions = new Actions($this->connector, $this->store, new Confirmation($access, $this->confirmationFile), $access, $this->answers, $pages, $message);
        $page = new Page(
            $this->store,
            $results,
            $message,
            new IntroductionView($this->addresses),
            new CopyView(),
            new ConfirmationView($this->addresses),
            new ResultsView($this->addresses, $figures, new ProblemsView($pager), new StatementView($this->addresses, $pages)),
            new ProblemView($pager),
        );
        $menu = new Menu($page, $actions, $this->file, self::VERSION);
        $actions->register();
        add_action('init', (new Translations(dirname($this->file) . '/languages'))->load(...));
        add_action('admin_menu', $menu->add(...));
        add_action('admin_enqueue_scripts', $menu->addStyle(...));
        add_action('wp_dashboard_setup', (new DashboardBox($this->store, $results, $figures))->add(...));
        add_filter('plugin_action_links_' . plugin_basename($this->file), $menu->addLink(...));
    }

    /** Ends the access and leaves nothing behind, on this website. Pages made from the statement are the owner's and stay. */
    public function remove(): void
    {
        $this->connector->end(Website::here());
        $this->answers->forget();
        $this->confirmationFile->remove();
        delete_metadata('post', 0, StatementPages::META, '', true);
    }
}
