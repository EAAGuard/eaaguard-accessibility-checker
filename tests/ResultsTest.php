<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Tests;

use EAAGuard\AccessibilityChecker\Admin\Action;
use EAAGuard\AccessibilityChecker\Admin\ProblemsView;
use EAAGuard\AccessibilityChecker\Tests\Support\FakeEaaguard;
use EAAGuard\AccessibilityChecker\Tests\Support\PluginTestCase;

final class ResultsTest extends PluginTestCase
{
    private const OVERVIEW = 'GET /website-access';
    private const PROBLEMS = 'GET /website-access/problems?offset=0';

    /** @param array<string, mixed> $website @param array<string, mixed> $more @param array<string, mixed> $list */
    private function results(array $website = [], array $more = [], array $list = []): void
    {
        $this->connect();
        $this->eaaguard->data(self::OVERVIEW, FakeEaaguard::overview($website, $more))
            ->data(self::PROBLEMS, $list + ['scan' => FakeEaaguard::scan(), 'problems' => [FakeEaaguard::problem()], 'total' => 1, 'next_offset' => null]);
    }

    /** Everything kept is as old as if it had come this long ago. */
    private function age(int $seconds): void
    {
        update_option('eaaguard_answers', array_map(static fn (array $kept): array => ['at' => $kept['at'] - $seconds] + $kept, get_option('eaaguard_answers')));
    }

    public function testFiguresAndProblemsAreShownAsText(): void
    {
        $this->results();
        $page = $this->page();
        self::assertStringContainsString('<dt>Critical problems</dt><dd>3</dd>', $page);
        self::assertStringContainsString('lang="de">Bilder haben &lt;keine&gt; Beschreibung</a>', $page);
        self::assertStringContainsString('page=eaaguard&#038;problem=abc123', $page);
        self::assertStringContainsString('My &lt;shop&gt;', $page);
        self::assertStringContainsString('You can still start 3 of 4 scans yourself.', $page);
        self::assertStringContainsString('Next scheduled scan:', $page);
        self::assertStringContainsString('value="eaaguard_start_scan"', $page);
        self::assertStringNotContainsString(FakeEaaguard::KEY, $page);
        self::assertStringNotContainsString('did not open', $page);
    }

    public function testAnswersAreKeptForAQuarterOfAnHour(): void
    {
        $this->results();
        $this->page();
        $this->page();
        self::assertCount(2, $this->eaaguard->calls());
        $this->age(901);
        $this->page();
        self::assertCount(4, $this->eaaguard->calls());
        $this->press(Action::Refresh);
        $this->page();
        self::assertCount(6, $this->eaaguard->calls());
    }

    public function testWhileAScanRunsTheFiguresAreAskedMoreOften(): void
    {
        $this->results(['scan_job' => ['status' => 'running', 'pages_checked' => 4, 'pages_planned' => 30]]);
        $page = $this->page();
        self::assertStringContainsString('4 of 30 pages checked', $page);
        self::assertStringNotContainsString('value="eaaguard_start_scan"', $page);
        $this->age(31);
        $this->page();
        self::assertSame([self::OVERVIEW, self::PROBLEMS, self::OVERVIEW], $this->eaaguard->calls());
    }

    /** @dataProvider jobs @param array<string, mixed> $job */
    public function testTheScanIsNamedByWhatItDoes(array $job, string $text): void
    {
        $this->results(['scan_job' => $job + ['pages_checked' => null, 'pages_planned' => null]], ['latest_scan' => null]);
        $page = $this->page();
        self::assertStringContainsString($text, $page);
        self::assertStringContainsString('There is no result yet.', $page);
        self::assertSame([self::OVERVIEW], $this->eaaguard->calls());
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public function jobs(): array
    {
        return ['waiting' => [['status' => 'pending'], 'waiting to start'], 'failed' => [['status' => 'failed'], 'did not finish']];
    }

    public function testEaaguardDownShowsTheOldFiguresWithTheirDate(): void
    {
        $this->connect();
        $this->eaaguard->data(self::OVERVIEW, FakeEaaguard::overview())->isDown(self::OVERVIEW)
            ->data(self::PROBLEMS, ['scan' => FakeEaaguard::scan(), 'problems' => [], 'total' => 0, 'next_offset' => null]);
        $this->page();
        $this->age(901);
        $page = $this->page();
        self::assertStringContainsString('is not answering at the moment. Please try again in a few minutes. These figures are from', $page);
        self::assertStringContainsString('<dt>Critical problems</dt><dd>3</dd>', $page);
        self::assertStringContainsString('The latest scan found no problems.', $page);
        // For a minute nobody waits for it again.
        $before = count($this->eaaguard->calls());
        $this->page();
        self::assertCount($before, $this->eaaguard->calls());
    }

    /** @dataProvider failures */
    public function testAFailureWithoutOldFiguresHasItsSentence(int $status, mixed $body, string $text): void
    {
        $this->connect();
        $this->eaaguard->on(self::OVERVIEW, $status, $body);
        $page = $this->page();
        self::assertStringContainsString($text, $page);
        self::assertStringContainsString('value="eaaguard_disconnect"', $page);
    }

    /** @return array<string, array{int, mixed, string}> */
    public function failures(): array
    {
        return [
            'no JSON' => [200, '<html>', 'could not read the answer'],
            'no data' => [200, ['data' => null], 'could not read the answer'],
            'other data' => [200, ['data' => ['website' => 'x']], 'could not read the answer'],
            'an error of the server' => [502, 'Bad gateway', 'is not answering'],
            'too many requests' => [429, [], 'too many requests'],
            'a locked account' => [423, [], 'account is locked'],
        ];
    }

    public function testAnEndedConnectionCanBeMadeAgain(): void
    {
        $this->connect();
        $this->eaaguard->refuse(self::OVERVIEW, 401);
        $page = $this->page();
        self::assertStringContainsString('connect the website again', $page);
        self::assertStringContainsString('value="eaaguard_connect"', $page);
    }

    public function testWithoutAPaidPlanTheConnectionStays(): void
    {
        $this->connect();
        $this->eaaguard->refuse(self::OVERVIEW, 402, ['code' => 'plan_needed']);
        $page = $this->page();
        self::assertStringContainsString('has no paid plan', $page);
        self::assertStringContainsString('https://eaaguard.com/app/billing/plans/', $page);
        self::assertStringNotContainsString('value="eaaguard_connect"', $page);
        self::assertIsArray(get_option('eaaguard_connection'));
    }

    public function testAProblemLeadsToTheEditorOfItsPage(): void
    {
        $this->set_permalink_structure('/%postname%/');
        $page = self::factory()->post->create(['post_type' => 'page', 'post_title' => 'Shoes', 'post_name' => 'shoes']);
        $this->results();
        $this->eaaguard->data('GET /website-access/problems/abc123?offset=0', [
            'scan' => FakeEaaguard::scan(),
            'problem' => FakeEaaguard::problem(['pages' => 30, 'why_not_a_problem' => 'The <logo>']),
            'places' => [FakeEaaguard::place(['page' => 'https://shop.example/shoes/']), FakeEaaguard::place(['page' => 'https://shop.example/unknown/', 'view' => 'phone']), FakeEaaguard::place(['page' => 'javascript:alert(1)', 'view' => 'desktop'])],
            'total' => 45,
            'next_offset' => 20,
        ]);
        $html = $this->page(['problem' => 'abc123']);
        self::assertSame(1, substr_count($html, 'Edit this page'));
        self::assertStringContainsString("post.php?post={$page}&#038;action=edit", $html);
        self::assertStringContainsString('&lt;img src=&quot;x.jpg&quot; onerror', $html);
        self::assertStringNotContainsString('href="javascript', $html);
        self::assertStringContainsString('Critical, 12 places on 30 pages.', $html);
        self::assertStringContainsString('probably in the theme', $html);
        self::assertStringContainsString('Marked in your account as not a problem: The &lt;logo&gt;', $html);
        self::assertStringContainsString('Only on phones', $html);
        self::assertStringContainsString('Only on computers', $html);
        self::assertStringContainsString('1 to 20 of 45', $html);
        self::assertStringContainsString('problem=abc123&#038;offset=20', $html);
    }

    public function testTheLastPartOfTheListLeadsBack(): void
    {
        $this->results();
        $this->eaaguard->data('GET /website-access/problems?offset=20', ['scan' => FakeEaaguard::scan(), 'problems' => [FakeEaaguard::problem(['cause' => ''])], 'total' => 21, 'next_offset' => null]);
        $page = $this->page(['offset' => '20']);
        self::assertStringContainsString('21 to 21 of 21', $page);
        self::assertStringContainsString('page=eaaguard&#038;offset=0', $page);
        self::assertStringNotContainsString('<code></code>', $page);
    }

    public function testTheStateFromTheAccountIsNamed(): void
    {
        $names = array_map(ProblemsView::state(...), ['repaired', 'confirmed', 'not_looked_at', 'back', 'not_a_problem', 'open', null]);
        self::assertSame(['Marked as repaired', 'Repaired', 'Not checked yet', 'Still there', 'Not a problem', 'Open', 'Open'], $names);
    }

    public function testAScanIsStarted(): void
    {
        $this->results();
        $this->page();
        $this->eaaguard->on('POST /website-access/scans', 201, ['data' => []]);
        $this->press(Action::StartScan);
        self::assertStringContainsString('will start soon', $this->message());
        self::assertFalse(get_option('eaaguard_answers'));
        self::assertStringContainsString('notice-success', $this->page());
        self::assertSame('', $this->message());
    }

    /** @dataProvider refusedScans @param array<string, mixed> $errors */
    public function testARefusedScanSaysWhy(int $status, array $errors, string $text): void
    {
        $this->connect();
        $this->eaaguard->refuse('POST /website-access/scans', $status, $errors);
        $this->press(Action::StartScan);
        self::assertStringContainsString($text, $this->message());
    }

    /** @return array<string, array{int, array<string, mixed>, string}> */
    public function refusedScans(): array
    {
        return [
            'no scans left' => [403, ['code' => 'plan_limit'], 'used all the scans'],
            'paused by the plan' => [409, ['code' => 'paused_by_plan_limit'], 'includes fewer websites'],
            'one is running' => [409, ['code' => 'scan_in_progress'], 'already waiting or running'],
            'not confirmed' => [403, ['verification_required' => true], 'first has to check'],
            'gone' => [404, [], 'no longer exists'],
            'something new' => [418, [], 'did not accept'],
        ];
    }

    public function testNoScansLeftNamesALargerPlanOnlyWhereThereIsOne(): void
    {
        $this->results(['is_paused' => 1], ['plan' => ['name' => 'Starter', 'has_higher_plan' => true, 'own_scans' => ['used' => 4, 'limit' => 4]], 'latest_scan' => FakeEaaguard::scan(['pages_failed' => 2])]);
        $page = $this->page();
        self::assertStringContainsString('A larger plan includes more.', $page);
        self::assertStringNotContainsString('value="eaaguard_start_scan"', $page);
        self::assertStringNotContainsString('Next scheduled scan', $page);
        self::assertStringContainsString('2 pages did not open.', $page);
        $this->press(Action::Refresh);
        $this->setUp();
        $this->results([], ['plan' => ['name' => 'Business', 'has_higher_plan' => false, 'own_scans' => ['used' => 60, 'limit' => 60]]]);
        self::assertStringNotContainsString('A larger plan', $this->page());
    }

    public function testOnlyTheNewestAnswersAreKept(): void
    {
        $this->results();
        foreach (range(0, 35) as $part) {
            $this->eaaguard->data("GET /website-access/problems?offset={$part}", ['scan' => FakeEaaguard::scan(), 'problems' => [], 'total' => 0, 'next_offset' => null]);
            $this->page(['offset' => (string) $part]);
        }
        self::assertCount(30, get_option('eaaguard_answers'));
    }

    /** @group woocommerce */
    public function testAProductOfWooCommerceIsFoundToo(): void
    {
        if (!class_exists('WooCommerce')) {
            self::markTestSkipped('Runs with WITH_WOOCOMMERCE=1');
        }
        // The test case of WordPress makes a new $wp for every test, without what the plugins have added at the start.
        $GLOBALS['wp']->add_query_var('product');
        $this->set_permalink_structure('/%postname%/');
        $product = new \WC_Product_Simple();
        $product->set_name('Mug');
        $product->set_slug('mug');
        $product->set_status('publish');
        $id = $product->save();
        $this->results();
        $this->eaaguard->data('GET /website-access/problems/abc123?offset=0', ['scan' => FakeEaaguard::scan(), 'problem' => FakeEaaguard::problem(), 'places' => [FakeEaaguard::place(['page' => (string) get_permalink($id)])], 'total' => 1, 'next_offset' => null]);
        self::assertStringContainsString("post.php?post={$id}&#038;action=edit", $this->page(['problem' => 'abc123']));
    }
}
