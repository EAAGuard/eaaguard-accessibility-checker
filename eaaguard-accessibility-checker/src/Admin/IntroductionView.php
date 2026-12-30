<?php

declare(strict_types=1);

namespace EAAGuard\AccessibilityChecker\Admin;

use EAAGuard\AccessibilityChecker\Api\Addresses;
use EAAGuard\AccessibilityChecker\Connection\Website;

/** For everybody who is not connected or has no paid plan: what the plugin does, what it needs, what is sent. */
final class IntroductionView
{
    public function __construct(
        private readonly Addresses $addresses,
    ) {
    }

    /** @param bool $isConnected there is a connection, only the plan is missing */
    public function show(Website $website, bool $isConnected): void
    {
        ?>
        <p class="eaaguard-lead"><?php esc_html_e('EAAGuard scans your website for accessibility problems, for example pictures without a description, text with too little contrast or form fields without a label. Here you see what it found, and you can open the editor of the page right away.', 'eaaguard-accessibility-checker'); ?></p>
        <div class="eaaguard-examples">
            <?php
            $this->example(__('The latest scan in figures', 'eaaguard-accessibility-checker'), $this->figures(...), __('Example: 48 pages checked, 3 critical, 9 serious, 5 moderate and 2 minor problems.', 'eaaguard-accessibility-checker'));
            $this->example(__('The problems, the most serious first', 'eaaguard-accessibility-checker'), $this->problems(...), __('Example: a list with three problems, how serious they are and on how many pages they appear.', 'eaaguard-accessibility-checker'));
            $this->example(__('Each place, with a link to the editor', 'eaaguard-accessibility-checker'), $this->place(...), __('Example: a picture without a description on the page "Summer shoes", what to change, and the link "Edit this page".', 'eaaguard-accessibility-checker'));
            ?>
        </div>
        <h2><?php esc_html_e('What you need', 'eaaguard-accessibility-checker'); ?></h2>
        <p><?php esc_html_e('The plugin is free. The results come from your EAAGuard account and are part of the paid plans: Starter, Pro and Business. If you have no account yet, you can create one when you connect.', 'eaaguard-accessibility-checker'); ?></p>
        <?php
        if ($website->isOnAComputer()) {
            Message::box('warning', __('This website runs on your computer. You can connect it, but EAAGuard cannot reach it to scan it.', 'eaaguard-accessibility-checker'));
        }
        ?>
        <div class="eaaguard-actions">
            <a class="button <?php echo $isConnected ? 'button-primary' : ''; ?>" href="<?php echo esc_url($isConnected ? $this->addresses->plans() : $this->addresses->page('/compare/')); ?>"><?php esc_html_e('See the plans', 'eaaguard-accessibility-checker'); ?></a>
            <?php
            if ($isConnected) {
                Action::Refresh->button(__('Check the plan again', 'eaaguard-accessibility-checker'));
            } elseif ($website->canConnect()) {
                Action::Connect->button(__('Connect', 'eaaguard-accessibility-checker'), true);
            }
            ?>
        </div>
        <?php
        if (!$website->canConnect()) {
            Message::box('error', __('Only a website with HTTPS can be connected. The address of this one under Settings, General begins with http://.', 'eaaguard-accessibility-checker'));
        }
        ?>
        <h2><?php esc_html_e('What is sent to EAAGuard', 'eaaguard-accessibility-checker'); ?></h2>
        <p><?php esc_html_e('Nothing before you press "Connect". Then the plugin sends the address of this website and of this page. After that it fetches your results when you open this page or the dashboard, and starts a scan when you press the button. It sends no data about your visitors, customers or orders.', 'eaaguard-accessibility-checker'); ?></p>
        <p>
            <a href="<?php echo esc_url($this->addresses->page('/docs/wordpress/')); ?>"><?php esc_html_e('How the plugin works', 'eaaguard-accessibility-checker'); ?></a>,
            <a href="<?php echo esc_url($this->addresses->page('/legal/tos/')); ?>"><?php esc_html_e('Terms of Service', 'eaaguard-accessibility-checker'); ?></a>,
            <a href="<?php echo esc_url($this->addresses->page('/legal/privacy/')); ?>"><?php esc_html_e('Privacy Policy', 'eaaguard-accessibility-checker'); ?></a>
        </p>
        <?php
    }

    /** A picture made of text, so it needs no file for each language. For a screen reader it is one picture with a description. */
    private function example(string $caption, callable $picture, string $description): void
    {
        ?>
        <figure class="eaaguard-example">
            <div role="img" aria-label="<?php echo esc_attr($description); ?>">
                <span class="eaaguard-example-mark"><?php esc_html_e('Example', 'eaaguard-accessibility-checker'); ?></span>
                <?php $picture(); ?>
            </div>
            <figcaption><?php echo esc_html($caption); ?></figcaption>
        </figure>
        <?php
    }

    private function figures(): void
    {
        foreach (['critical' => 3, 'serious' => 9, 'moderate' => 5, 'minor' => 2] as $severity => $count) {
            printf('<span class="eaaguard-example-line"><b>%d</b> %s</span>', (int) $count, esc_html(Severity::from($severity)->problems()));
        }
    }

    private function problems(): void
    {
        $problems = [
            [__('Pictures have no description', 'eaaguard-accessibility-checker'), Severity::Critical, 12],
            [__('Text has too little contrast', 'eaaguard-accessibility-checker'), Severity::Serious, 48],
            [__('Links have no text', 'eaaguard-accessibility-checker'), Severity::Serious, 7],
        ];
        foreach ($problems as [$text, $severity, $pages]) {
            /* translators: %d: number of pages */
            printf('<span class="eaaguard-example-line"><b>%s</b><br>%s, %s</span>', esc_html($text), esc_html($severity->name()), esc_html(sprintf(_n('%d page', '%d pages', $pages, 'eaaguard-accessibility-checker'), $pages)));
        }
    }

    private function place(): void
    {
        printf(
            '<span class="eaaguard-example-line"><b>%s</b></span><code>&lt;img src="shoes.jpg"&gt;</code><span class="eaaguard-example-line">%s</span><span class="eaaguard-example-line"><u>%s</u></span>',
            esc_html__('Summer shoes', 'eaaguard-accessibility-checker'),
            esc_html__('Add a description to the picture.', 'eaaguard-accessibility-checker'),
            esc_html__('Edit this page', 'eaaguard-accessibility-checker'),
        );
    }
}
