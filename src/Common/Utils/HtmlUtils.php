<?php

namespace Olz\Common\Utils;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Attributes\AttributesExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;
use Olz\Captcha\Components\OlzEmailModal\OlzEmailModal;
use Olz\Common\Components\OlzComponent;
use Olz\Common\Components\OlzEmbedInterface;
use Olz\Common\Components\OlzGraph\OlzGraph;
use Olz\Common\Components\OlzTodo\OlzTodo;
use Olz\Entity\Roles\Role;
use Olz\Roles\Components\OlzRoleInfoModal\OlzRoleInfoModal;

class HtmlUtils {
    use WithUtilsTrait;

    /** @return array<string, class-string<OlzEmbedInterface<array<string, mixed>>>> */
    protected function getEmbedComponents(): array {
        return [
            'GRAPH' => OlzGraph::class,
            'RESSORT' => OlzRoleInfoModal::class,
            'TODO' => OlzTodo::class,
        ];
    }
    protected const EMBED_TOKEN_REGEX = '/\{\{\s*([A-Z][A-Z0-9_]*)\s*(?::\s*([^}]*?)\s*)?\}\}/';
    protected const EMBED_BLOCK_REGEX = '~<p>\s*\{\{\s*([A-Z][A-Z0-9_]*)\s*(?::\s*([^}]*?)\s*)?\}\}\s*</p>~';
    protected const EMBED_PLACEHOLDER_PREFIX = 'OLZTOKENPLACEHOLDER';
    protected const EMBED_PLACEHOLDER_SUFFIX = 'ENDOLZTOKEN';

    public string $subject_regex = '\?subject=([^\'"]*)';
    public string $olz_email_regex = '';
    public string $email_regex = '([A-Z0-9a-z._%+-]+)@([A-Za-z0-9.-]+\.[A-Za-z]{2,64})';

    public function escapeMarkdown(string $text): string {
        $esc_text = preg_replace('/([\`\*\_\{\}\[\]\(\)\#\+\-\.\!\\\])/', '\\\$1', $text);
        $this->generalUtils()->checkNotNull($esc_text, 'esc_text must not be null');
        return $esc_text;
    }

    /** @param array<string, mixed> $override_config */
    public function renderMarkdown(string $markdown, array $override_config = []): string {
        $default_config = [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 100,
        ];
        $config = array_merge($default_config, $override_config);

        $environment = new Environment($config);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());
        $environment->addExtension(new AttributesExtension());
        $converter = new MarkdownConverter($environment);
        // The attributes extension (`{.class}`, `{#id}`) would otherwise treat
        // `{{KEY:key=value}}` embeds as attribute lists and drop them. Protect the
        // embed tokens during conversion, then restore them before postprocessing.
        [$protected_markdown, $embeds] = $this->protectEmbeds($markdown);
        $rendered = $converter->convert($protected_markdown);
        $restored = $this->restoreEmbeds(strval($rendered), $embeds);
        $postprocessed = $this->postprocess($restored);
        return "<div class='rendered-markdown'>{$postprocessed}</div>";
    }

    /** @return array{0: string, 1: array<int, string>} */
    protected function protectEmbeds(string $markdown): array {
        /** @var array<int, string> $embeds */
        $embeds = [];
        $protected = preg_replace_callback(
            self::EMBED_TOKEN_REGEX,
            function (array $matches) use (&$embeds): string {
                $index = count($embeds);
                $embeds[$index] = $matches[0];
                return self::EMBED_PLACEHOLDER_PREFIX.$index.self::EMBED_PLACEHOLDER_SUFFIX;
            },
            $markdown,
        );
        return [$protected ?? $markdown, $embeds];
    }

    /** @param array<int, string> $embeds */
    protected function restoreEmbeds(string $html, array $embeds): string {
        foreach ($embeds as $index => $token) {
            $placeholder = self::EMBED_PLACEHOLDER_PREFIX.$index.self::EMBED_PLACEHOLDER_SUFFIX;
            $html = str_replace($placeholder, $token, $html);
        }
        return $html;
    }

    public function postprocess(string $html): string {
        $html = $this->replaceEmbeds($html, $this->getEmbedComponents());
        return $this->replaceEmailAdresses($html);
    }

    /**
     * Renders a non-markdown (raw-text) user input field as safe HTML: escapes the
     * text and renders any embeds it contains.
     */
    public function renderRaw(string $text): string {
        $escaped = htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return $this->replaceEmbeds($escaped, ['TODO' => OlzTodo::class]);
    }

    /**
     * Replaces each matching {{KEY:args}} token with the rendered embed.
     * Tokens whose key is not in $embed_components are rendered as an error.
     *
     * @param array<string, class-string<OlzEmbedInterface<array<string, mixed>>>> $embed_components
     */
    protected function replaceEmbeds(string $html, array $embed_components): string {
        $render = fn (array $matches): string => $this->renderEmbed($matches[1], $matches[2] ?? '', $embed_components);
        $html = preg_replace_callback(self::EMBED_BLOCK_REGEX, $render, $html) ?? $html;
        return preg_replace_callback(self::EMBED_TOKEN_REGEX, $render, $html) ?? $html;
    }

    /**
     * @param array<string, class-string<OlzEmbedInterface<array<string, mixed>>>> $embed_components
     */
    protected function renderEmbed(string $key, string $args, array $embed_components): string {
        $class_name = $embed_components[$key] ?? null;
        if ($class_name === null) {
            $this->log()->warning("Embed: Unknown embed key: {$key}");
            return $this->renderEmbedError("Unbekannter Embed: {$key}");
        }
        try {
            /** @var OlzEmbedInterface<array<string, mixed>>&OlzComponent<array<string, mixed>> $instance */
            $instance = new $class_name();
            $instance->setAllUtils($this->getAllUtils());
            $parsed_args = $instance->parseEmbed($args);
            return $instance->getHtml($parsed_args);
        } catch (\InvalidArgumentException $exception) {
            $message = $exception->getMessage();
            $this->log()->warning("Embed: {$message}");
            return $this->renderEmbedError($message);
        }
    }

    protected function renderEmbedError(string $message): string {
        $esc_message = htmlspecialchars($message, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return "<span class='olz-embed-error'>[Embed-Fehler: {$esc_message}]</span>";
    }

    public function replaceEmailAdresses(string $html): string {
        $host = $this->envUtils()->getEmailForwardingHost();
        $esc_host = preg_quote($host);
        $this->olz_email_regex = '([A-Z0-9a-z._%+-]+)@'.$esc_host;

        $html = preg_replace(
            "/(\\s|^){$this->email_regex}([\\s,\\.!\\?]|$)/",
            "\$1<a href='mailto:\$2@\$3'></a>\$4",
            $html
        );
        $this->generalUtils()->checkNotNull($html, "String replacement failed");

        $doc = \DOM\HTMLDocument::createFromString(
            "<div id='root'>{$html}</div>",
            LIBXML_NOERROR
        );
        $links = [...$doc->getElementsByTagName('a')];
        foreach ($links as $link) {
            $this->replaceMailtoLink($link);
        }
        $root = $doc->getElementById('root');
        $this->generalUtils()->checkNotNull($root, 'Root not found anymore');
        return $this->getDOMNodeInnerHtml($root);
    }

    protected function replaceMailtoLink(\DOM\Element $link): void {
        $href_attr = $link->attributes->getNamedItem('href');
        if (!$href_attr) {
            return;
        }
        $olz_email_pattern = "/^mailto:{$this->olz_email_regex}(?:{$this->subject_regex})?\$/";
        $is_olz_email = preg_match($olz_email_pattern, $href_attr->value, $matches);
        if ($is_olz_email) {
            $username = $matches[1];
            // Note: Subject remains unused
            $role_repo = $this->entityManager()->getRepository(Role::class);
            $role = $role_repo->findActiveByUsername($username);
            if ($role) {
                $text = $this->getDOMNodeInnerHtml($link) ?: null;
                if (preg_match("/{$this->email_regex}/", $text ?? '')) {
                    $text = null;
                }
                $this->replaceNodeWithHtml($link, OlzRoleInfoModal::render([
                    'role' => $role,
                    'text' => $text,
                ]));
                return;
            }
        }
        $email_pattern = "/^mailto:{$this->email_regex}(?:{$this->subject_regex})?\$/";
        $is_email = preg_match($email_pattern, $href_attr->value, $matches);
        if ($is_email) {
            $username = $matches[1];
            $domain = $matches[2];
            $subject = $matches[3] ?? null;
            $text = $this->getDOMNodeInnerHtml($link) ?: null;
            if (preg_match("/{$this->email_regex}/", $text ?? '')) {
                $text = null;
            }
            $this->replaceNodeWithHtml($link, OlzEmailModal::render([
                'email' => "{$username}@{$domain}",
                'text' => $text,
                'subject' => $subject ?: null,
            ]));
            return;
        }
    }

    protected function replaceNodeWithHtml(\DOM\Element $old, string $new): void {
        $replacement_nodes = $this->getDOMNode($new)->childNodes ?? [];
        $doc = $old->ownerDocument;
        $this->generalUtils()->checkNotNull($doc, 'No owner doc');
        foreach ($replacement_nodes as $replacement_node) {
            $imported_node = $doc->importNode($replacement_node, true);
            $old->parentNode?->insertBefore($imported_node, $old);
        }
        $old->parentNode?->removeChild($old);
    }

    protected function getDOMNodeInnerHtml(\DOM\Element $node): string {
        $innerHTML = "";
        $doc = $node->ownerDocument;
        if (!$doc instanceof \DOM\HTMLDocument) {
            throw new \Exception('No owner HTML doc');
        }
        $children = $node->childNodes;
        foreach ($children as $child) {
            $innerHTML .= $doc->saveHTML($child) ?: '';
        }
        return $innerHTML;
    }

    protected function getDOMNode(string $html): ?\DOM\Node {
        $tmp_doc = \DOM\HTMLDocument::createFromString(
            "<div id='root'>{$html}</div>",
            LIBXML_NOERROR
        );
        return $tmp_doc->getElementById('root');
    }

    /** @param array<string, string> $image_hrefs */
    public function getImageSrcHtml(array $image_hrefs): string {
        $keys = array_keys($image_hrefs);
        if (count($keys) < 1) {
            return '';
        }
        $default_src = $image_hrefs['1x'] ?? $image_hrefs[$keys[0]];
        if (count($keys) < 2) {
            return <<<ZZZZZZZZZZ
                src='{$default_src}'
                ZZZZZZZZZZ;
        }
        $srcset = implode(",\n    ", array_map(function ($key) use ($image_hrefs) {
            $value = $image_hrefs[$key];
            return "{$value} {$key}";
        }, $keys));
        return <<<ZZZZZZZZZZ
            srcset='
                {$srcset}
            '
            src='{$default_src}'
            ZZZZZZZZZZ;
    }

    /** @return array<non-empty-string> */
    public function getLinkedReactions(string $html): array {
        $num_matches = preg_match_all('/#react-([^\"\']+)[\"\']/u', $html, $matches);
        $count_by_reaction = [];
        for ($i = 0; $i < $num_matches ?: 0; $i++) {
            $emoji = urldecode($matches[1][$i]);
            $count_by_reaction[$emoji] ??= 0;
            $count_by_reaction[$emoji]++;
        }
        $reactions = array_keys($count_by_reaction);
        usort($reactions, fn ($a, $b) => $count_by_reaction[$b] <=> $count_by_reaction[$a]);
        return $reactions;
    }
}
