<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Common\Utils;

use Olz\Common\Utils\HtmlUtils;
use Olz\Common\Utils\WithUtilsCache;
use Olz\Entity\Measurement;
use Olz\Tests\Fake\Entity\FakeMeasurementRepository;
use Olz\Tests\UnitTests\Common\UnitTestCase;

/**
 * @internal
 *
 * @covers \Olz\Common\Utils\HtmlUtils
 */
final class HtmlUtilsTest extends UnitTestCase {
    public function testRenderMarkdownEmbeds(): void {
        $html_utils = new HtmlUtils();

        $html = $html_utils->renderMarkdown("Vorher.\n\n{{TODO:noch offen}}\n\nNachher.");
        $this->assertStringContainsString('olz-todo', $html);
        $this->assertStringContainsString('noch offen', $html);
        $this->assertStringNotContainsString('{{TODO', $html);

        $html = $html_utils->renderMarkdown('Vorher {{TODO:x}} nachher');
        $this->assertStringContainsString('olz-todo', $html);
        $this->assertStringNotContainsString('{{TODO', $html);

        $html = $html_utils->renderMarkdown('{{NOPE:x}}');
        $this->assertStringContainsString('Embed-Fehler', $html);
        $this->assertStringContainsString('Unbekannter Embed: NOPE', $html);
        $this->assertSame(['WARNING Embed: Unknown embed key: NOPE'], $this->getLogs());
    }

    public function testRenderMarkdownEmbedWithEquals(): void {
        $html_utils = new HtmlUtils();
        /** @var FakeMeasurementRepository $measurement_repo */
        $measurement_repo = $this->entityManager()->getRepository(Measurement::class);
        $measurement_repo->entitiesToBeFoundForQuery = fn (array $criteria): array => [];

        $html = $html_utils->renderMarkdown("Vorher.\n\n{{GRAPH:Mitglieder=num_members}}\n\nNachher.");

        $this->assertStringContainsString('olz-graph', $html);
        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString('Mitglieder', $html);
        $this->assertStringContainsString('Vorher.', $html);
        $this->assertStringContainsString('Nachher.', $html);
        $this->assertStringNotContainsString('{{GRAPH', $html);
    }

    public function testRenderMarkdownEmbedMultiline(): void {
        $html_utils = new HtmlUtils();
        /** @var FakeMeasurementRepository $measurement_repo */
        $measurement_repo = $this->entityManager()->getRepository(Measurement::class);
        $measurement_repo->entitiesToBeFoundForQuery = fn (array $criteria): array => [];

        $html = $html_utils->renderMarkdown("{{GRAPH:\n  Mitglieder=num_members,\n  Benutzer=num_users\n}}");

        $this->assertStringContainsString('olz-graph', $html);
        $this->assertStringContainsString('Mitglieder', $html);
        $this->assertStringContainsString('Benutzer', $html);
        $this->assertStringNotContainsString('{{GRAPH', $html);
    }

    public function testRenderMarkdownRessortEmbed(): void {
        $html_utils = new HtmlUtils();

        $html = $html_utils->renderMarkdown('{{RESSORT:vorstand-role}}');

        $this->assertStringContainsString('olz-role-info-modal', $html);
        $this->assertStringContainsString('initOlzRoleInfoModal(3)', $html);
        $this->assertStringContainsString('Vorstand Mitglied', $html);
        $this->assertStringNotContainsString('{{RESSORT', $html);
    }

    public function testRenderRaw(): void {
        $html_utils = new HtmlUtils();

        // TODOs are rendered inline.
        $html = $html_utils->renderRaw('Vorher {{TODO:noch offen}} Nachher');
        $this->assertStringContainsString('Vorher ', $html);
        $this->assertStringContainsString('TODO: noch offen', $html);
        $this->assertStringContainsString(' Nachher', $html);
        $this->assertStringNotContainsString('{{TODO', $html);
        $this->assertStringContainsString("<span class='olz-todo'>", $html);

        // Unknown embeds are flagged as errors.
        $html = $html_utils->renderRaw('{{NOPE:x}}');
        $this->assertStringContainsString('Embed-Fehler', $html);
        $this->assertStringContainsString('Unbekannter Embed: NOPE', $html);
        $this->assertSame(['WARNING Embed: Unknown embed key: NOPE'], $this->getLogs());

        // Literal HTML is escaped.
        $this->assertSame(
            'A &lt;b&gt; &amp; B',
            $html_utils->renderRaw('A <b> & B'),
        );

        // Escaped literals + rendered TODO.
        $html = $html_utils->renderRaw('A & B {{TODO:x}}');
        $this->assertStringContainsString('A &amp; B', $html);
        $this->assertStringContainsString('TODO: x', $html);
        $this->assertStringNotContainsString('{{TODO', $html);
    }

    public function testEscapeMarkdown(): void {
        $html_utils = new HtmlUtils();

        $this->assertSame('Accent grave: \` \(sans lettre\)', $html_utils->escapeMarkdown('Accent grave: ` (sans lettre)'));
        $this->assertSame('Mitarbeiter\*innen', $html_utils->escapeMarkdown('Mitarbeiter*innen'));
        $this->assertSame('Datei: 2020\_corona', $html_utils->escapeMarkdown('Datei: 2020_corona'));
        $this->assertSame('A = \{1, 2, \.\.\., n\}', $html_utils->escapeMarkdown('A = {1, 2, ..., n}'));
        $this->assertSame('Ich \[\.\.\.\] bin', $html_utils->escapeMarkdown('Ich [...] bin'));
        $this->assertSame('Au \(ZH\)', $html_utils->escapeMarkdown('Au (ZH)'));
        $this->assertSame('\# Test', $html_utils->escapeMarkdown('# Test'));
        $this->assertSame('1 \+ 2', $html_utils->escapeMarkdown('1 + 2'));
        $this->assertSame('2 \- 1', $html_utils->escapeMarkdown('2 - 1'));
        $this->assertSame('Sic\!', $html_utils->escapeMarkdown('Sic!'));
        $this->assertSame('C:\\\Documents', $html_utils->escapeMarkdown('C:\Documents'));
    }

    public function testRenderMarkdown(): void {
        $html_utils = new HtmlUtils();

        // Ignore HTML
        $html = $html_utils->renderMarkdown("Normal<h1>H1</h1><script>alert('not good!');</script>");
        $this->assertSame("<div class='rendered-markdown'><p>Normal&lt;h1&gt;H1&lt;/h1&gt;&lt;script&gt;alert('not good!');&lt;/script&gt;</p>\n</div>", $html);

        // Headings
        $html = $html_utils->renderMarkdown("Normal\n# H1\n## H2\n### H3\nNormal");
        $this->assertSame("<div class='rendered-markdown'><p>Normal</p>\n<h1>H1</h1>\n<h2>H2</h2>\n<h3>H3</h3>\n<p>Normal</p>\n</div>", $html);

        // Font style
        $html = $html_utils->renderMarkdown("Normal **fe\\*\\*tt** __fe\\_\\_tt__");
        $this->assertSame("<div class='rendered-markdown'><p>Normal <strong>fe**tt</strong> <strong>fe__tt</strong></p>\n</div>", $html);
        $html = $html_utils->renderMarkdown("Normal *kur\\*siv* _kur\\_siv_");
        $this->assertSame("<div class='rendered-markdown'><p>Normal <em>kur*siv</em> <em>kur_siv</em></p>\n</div>", $html);
        $html = $html_utils->renderMarkdown("Normal ~~durch\\~\\~gestrichen~~");
        $this->assertSame("<div class='rendered-markdown'><p>Normal <del>durch~~gestrichen</del></p>\n</div>", $html);

        // Quotes
        $html = $html_utils->renderMarkdown("Normal\n> quote\nstill quote\n\nnot anymore");
        $this->assertSame("<div class='rendered-markdown'><p>Normal</p>\n<blockquote>\n<p>quote\nstill quote</p>\n</blockquote>\n<p>not anymore</p>\n</div>", $html);

        // Ordered lists
        $html = $html_utils->renderMarkdown("Normal\n1. one\n2. two\n3. three\nstill three\n\nnot anymore");
        $this->assertSame("<div class='rendered-markdown'><p>Normal</p>\n<ol>\n<li>one</li>\n<li>two</li>\n<li>three\nstill three</li>\n</ol>\n<p>not anymore</p>\n</div>", $html);

        // Unordered lists
        $html = $html_utils->renderMarkdown("Normal\n- one\n- two\n- three\nstill three\n\nnot anymore");
        $this->assertSame("<div class='rendered-markdown'><p>Normal</p>\n<ul>\n<li>one</li>\n<li>two</li>\n<li>three\nstill three</li>\n</ul>\n<p>not anymore</p>\n</div>", $html);

        // Code
        $html = $html_utils->renderMarkdown("Normal `co\\`de`");
        $this->assertSame("<div class='rendered-markdown'><p>Normal <code>co\\</code>de`</p>\n</div>", $html);
        $html = $html_utils->renderMarkdown("Normal ```co`de```");
        $this->assertSame("<div class='rendered-markdown'><p>Normal <code>co`de</code></p>\n</div>", $html);
        $html = $html_utils->renderMarkdown("Normal\n```python\nco`de\n```");
        $this->assertSame("<div class='rendered-markdown'><p>Normal</p>\n<pre><code class=\"language-python\">co`de\n</code></pre>\n</div>", $html);

        // Horizontal rule
        $html = $html_utils->renderMarkdown("something\n\n---\n\ndifferent");
        $this->assertSame("<div class='rendered-markdown'><p>something</p>\n<hr>\n<p>different</p>\n</div>", $html);

        // Links
        $html = $html_utils->renderMarkdown("Normal [link](http://127.0.0.1/)");
        $this->assertSame("<div class='rendered-markdown'><p>Normal <a href=\"http://127.0.0.1/\">link</a></p>\n</div>", $html);
        $html = $html_utils->renderMarkdown("Normal http://127.0.0.1/");
        $this->assertSame("<div class='rendered-markdown'><p>Normal <a href=\"http://127.0.0.1/\">http://127.0.0.1/</a></p>\n</div>", $html);
        $html = $html_utils->renderMarkdown("Hier:\nhttps://docs.google.com/spreadsheets/d/1234567890abcdefghijklmnopqrstuvwxyzABCDEFGH/edit#gid=0");
        $this->assertSame("<div class='rendered-markdown'><p>Hier:\n<a href=\"https://docs.google.com/spreadsheets/d/1234567890abcdefghijklmnopqrstuvwxyzABCDEFGH/edit#gid=0\">https://docs.google.com/spreadsheets/d/1234567890abcdefghijklmnopqrstuvwxyzABCDEFGH/edit#gid=0</a></p>\n</div>", $html);
        $html = $html_utils->renderMarkdown("user+olz@gmail.com");
        $this->assertSame(<<<'ZZZZZZZZZZ'
            <div class='rendered-markdown'><p><a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJkUnE3QXRKekNKVFhoc1VadlM2SUpnIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFlTi1zaVZPWUYtT05iYU0xUWJMbFM2VTB3MGI0dkRzRGZ2QXRGVjZIeG5qa3ItcFNsUVRDcVp1M2NsS2xHY3E2cmtha1EifQ&quot;/*)test-flaky*/)" class="linkmail">
                E-Mail
            </a></p>
            </div>
            ZZZZZZZZZZ, $html);

        // Image
        $html = $html_utils->renderMarkdown("Normal ![bird](img/bird.jpg)");
        $this->assertSame("<div class='rendered-markdown'><p>Normal <img src=\"img/bird.jpg\" alt=\"bird\"></p>\n</div>", $html);

        // Table
        $html = $html_utils->renderMarkdown("Normal\n\n| left | middle | right |\n| --- | --- | --- |\n| 1 | 2 | 3 |\n\nafter");
        $this->assertSame("<div class='rendered-markdown'><p>Normal</p>\n<table>\n<thead>\n<tr>\n<th>left</th>\n<th>middle</th>\n<th>right</th>\n</tr>\n</thead>\n<tbody>\n<tr>\n<td>1</td>\n<td>2</td>\n<td>3</td>\n</tr>\n</tbody>\n</table>\n<p>after</p>\n</div>", $html);

        // Footnote
        $html = $html_utils->renderMarkdown("This. [^1]\n\n[^1]: explains everything\n");
        // does not work
        $this->assertSame("<div class='rendered-markdown'><p>This. [^1]</p>\n<p>[^1]: explains everything</p>\n</div>", $html);

        // Heading ID
        $html = $html_utils->renderMarkdown("# So linkable {#anchor}\n");
        // does not work
        $this->assertSame("<div class='rendered-markdown'><h1 id=\"anchor\">So linkable</h1>\n</div>", $html);

        // CSS Class
        $html = $html_utils->renderMarkdown("So classy {.test}\n");
        $this->assertSame("<div class='rendered-markdown'><p class=\"test\">So classy</p>\n</div>", $html);
        $html = $html_utils->renderMarkdown("# So classy {.test}\n");
        $this->assertSame("<div class='rendered-markdown'><h1 class=\"test\">So classy</h1>\n</div>", $html);

        // Checkbox list
        $html = $html_utils->renderMarkdown("- [x] finish\n- [ ] this\n- [ ] list\n");
        $this->assertSame("<div class='rendered-markdown'><ul>\n<li><input checked=\"\" disabled=\"\" type=\"checkbox\"> finish</li>\n<li><input disabled=\"\" type=\"checkbox\"> this</li>\n<li><input disabled=\"\" type=\"checkbox\"> list</li>\n</ul>\n</div>", $html);
    }

    public function testPostprocess(): void {
        $html_utils = new HtmlUtils();
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJDYWxXSkxPUWZuXzB5ZUdmMlNvSHBBIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmTWp1allNWXhpQUVLS1Y5QURUMHlpSmswdFlyZVhnRzZHQjRSb2RIbmIybnF2X1JFeENPdWxKMmNOU2xIRm03S0FVaGtqTnoxYWJIdXgzR3VzIn0&quot;/*)test-flaky*/)" class="linkmail">
                    E-Mail
                </a>
                ZZZZZZZZZZ,
            $html_utils->postprocess('e.mail+test@other-domain.com')
        );
    }

    public function testReplacePureEmailAdresses(): void {
        $html_utils = new HtmlUtils();
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJDYWxXSkxPUWZuXzB5ZUdmMlNvSHBBIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmTWp1allNWXhpQUVLS1Y5QURUMHlpSmswdFlyZVhnRzZHQjRSb2RIbmIybnF2X1JFeENPdWxKMmNOU2xIRm03S0FVaGtqTnoxYWJIdXgzR3VzIn0&quot;/*)test-flaky*/)" class="linkmail">
                    E-Mail
                </a>
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('e.mail+test@other-domain.com')
        );
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                Mail: <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJDYWxXSkxPUWZuXzB5ZUdmMlNvSHBBIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmTWp1allNWXhpQUVLS1Y5QURUMHlpSmswdFlyZVhnRzZHQjRSb2RIbmIybnF2X1JFeENPdWxKMmNOU2xIRm03S0FVaGtqTnoxYWJIdXgzR3VzIn0&quot;/*)test-flaky*/)" class="linkmail">
                    E-Mail
                </a>.
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('Mail: e.mail+test@other-domain.com.')
        );
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                Mails: <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJDYWxXSkxPUWZuXzB5ZUdmMlNvSHBBIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmTWp1allNWXhpQUVLS1Y5QURUMHlpSmswdFlyZVhnRzZHQjRSb2RIbmIybnF2X1JFeENPdWxKMmNOU2xIRm03S0FVaGtqTnoxYWJIdXgzR3VzIn0&quot;/*)test-flaky*/)" class="linkmail">
                    E-Mail
                </a>, <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJ3VHZZbHE5R09JOWtJTmtmRDJJeUpnIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmTWp1allNWTNPYkFibUV4a0xEMUNDYTEwRVpvLXZrVjZQQS1oSkhSbmE0MlphbUt4Y0pFLVlvbXRsTDFEY2hfS0ZVMWtQYjF4amMifQ&quot;/*)test-flaky*/)" class="linkmail">
                    E-Mail
                </a>.
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('Mails: e.mail+test@other-domain.com, e.mail@other-domain.com.')
        );
    }

    public function testReplaceMailToLinksWithoutSubject(): void {
        $html_utils = new HtmlUtils();
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJMVmFicDM4eEZhd2hfWWFaZjRlMVNRIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmTWp1allNWXhpQUVLS1Y5QURUMHlpSmswdFlyZVhnRzZHQjRSb2RIbmIybnF2X1JFeENLNkYzeklnU2xDNHhfYjhUajFtTWdSclVIUFZtIn0&quot;/*)test-flaky*/)" class="linkmail">
                    Test
                </a>
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('<a href="mailto:e.mail+test@other-domain.com">Test</a>')
        );
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                Mail: <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiIycGYxUHhSajE0ZXViczFWR2NlaFlRIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmTWp1allNWXhpQUVLS1Y5QURUMHlpSmswdFlyZVhnRzZHQjRSb2RIbmIybnF2X1JFeENQS3Rxek10ZHduMHAtdmRhemw3YjJSN0VFLTA1VFBndjRtMzUifQ&quot;/*)test-flaky*/)" class="linkmail">
                    Contact me
                </a>!
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('Mail: <a name="" href="mailto:e.mail+test@other-domain.com" class="linkmail">Contact me</a>!')
        );
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                Mails: <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiIycGYxUHhSajE0ZXViczFWR2NlaFlRIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmTWp1allNWXhpQUVLS1Y5QURUMHlpSmswdFlyZVhnRzZHQjRSb2RIbmIybnF2X1JFeENQS3Rxek10ZHduMHAtdmRhemw3YjJSN0VFLTA1VFBndjRtMzUifQ&quot;/*)test-flaky*/)" class="linkmail">
                    Contact me
                </a> <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJ2R195bFJaOWZFd2J1cERiRkhJdUVBIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmTWp1allNWTNPYkFibUV4a0xEMUNDYTEwRVpvLXZrVjZQQS1oSkhSbmE0MlpEa0NBSUJITEFrMWM4Y21uODM2cmNjaVU3YW1VN1BCZlYzQ3cifQ&quot;/*)test-flaky*/)" class="linkmail">
                    Contact me
                </a>!
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('Mails: <a href="mailto:e.mail+test@other-domain.com" class="linkmail">Contact me</a> <a name="" href="mailto:e.mail@other-domain.com">Contact me</a>!')
        );
    }

    public function testReplaceMailToLinksWithSubject(): void {
        $html_utils = new HtmlUtils();
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJpeWtxRlB2eVp6VmQzYl9BQ1NyN0ZBIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmTWp1allNWXhpQUVLS1Y5QURUMHlpSmswdFlyZVhnRzZHQjRSb2RIbmIybnF2X1JFeENLNkYzeklnU2xDNHhfYjhUajFtTWdWYlZGZXB2Vk9zIn0&quot;/*)test-flaky*/)" class="linkmail">
                    Test
                </a>
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('<a href="mailto:e.mail+test@other-domain.com?subject=test">Test</a>')
        );
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                Mail: <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiI4enljekFXQWRfTHlhYnBNMW84RWZ3IiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmTWp1allNWXhpQUVLS1Y5QURUMHlpSmswdFlyZVhnRzZHQjRSb2RIbmIybnF2X1JFeENQS3Rxek10ZHduMHAtdmRhemw3YjJSN0VFLTA1VExRNzRHN3c2Vl9Ca19rMV9jeHVRNGpPIn0&quot;/*)test-flaky*/)" class="linkmail">
                    Contact me
                </a>!
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('Mail: <a name="" href="mailto:e.mail+test@other-domain.com?subject=another%20test" class="linkmail">Contact me</a>!')
        );
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                Mails: <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiI4enljekFXQWRfTHlhYnBNMW84RWZ3IiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmTWp1allNWXhpQUVLS1Y5QURUMHlpSmswdFlyZVhnRzZHQjRSb2RIbmIybnF2X1JFeENQS3Rxek10ZHduMHAtdmRhemw3YjJSN0VFLTA1VExRNzRHN3c2Vl9Ca19rMV9jeHVRNGpPIn0&quot;/*)test-flaky*/)" class="linkmail">
                    Contact me
                </a>, <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJTQUtlZGxHQlhSRF8wckl1NENsTURRIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmTWp1allNWTNPYkFibUV4a0xEMUNDYTEwRVpvLXZrVjZQQS1oSkhSbmE0MlpEa0NBSUJITEFrMWM4Y21uODM2cmNjaVU3YW1VNkRFZmQwQXY0X19DUzJzVTdXeGI4bjlBIn0&quot;/*)test-flaky*/)" class="linkmail">
                    Contact me
                </a>!
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('Mails: <a href="mailto:e.mail+test@other-domain.com?subject=another%20test" class="linkmail">Contact me</a>, <a name="" href="mailto:e.mail@other-domain.com?subject=another%20test">Contact me</a>!')
        );
    }

    public function testReplacePureOlzAdresses(): void {
        $html_utils = new HtmlUtils();
        WithUtilsCache::get('authUtils')->has_permission_by_query = ['user_email' => true];
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                <a href="#" onclick="return olz.initOlzRoleInfoModal(3)" class="linkrole">
                    Vorstand
                </a>
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('vorstand-role@staging.olzimmerberg.ch')
        );
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                Mail: <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJGUlNlOV90VVZGa3drWDlYZ3JOS2RRIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmOWpzaThNZkVlUkc2V2h4eHZHM0NTVjJRRllyUDdnR09LSF9CVmFRRE9zbUx1cFNsUVVHcnh3bXBBYzgzQUpfcndhemdHTXlBSERHdng0QXJSZzRIVG83VWMifQ&quot;/*)test-flaky*/)" class="linkmail">
                    E-Mail
                </a>.
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('Mail: inexistent@staging.olzimmerberg.ch.')
        );
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                Mails: <a href="#" onclick="return olz.initOlzRoleInfoModal(2)" class="linkrole">
                    Administrator
                </a>, <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJGUlNlOV90VVZGa3drWDlYZ3JOS2RRIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmOWpzaThNZkVlUkc2V2h4eHZHM0NTVjJRRllyUDdnR09LSF9CVmFRRE9zbUx1cFNsUVVHcnh3bXBBYzgzQUpfcndhemdHTXlBSERHdng0QXJSZzRIVG83VWMifQ&quot;/*)test-flaky*/)" class="linkmail">
                    E-Mail
                </a>.
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('Mails: admin_role@staging.olzimmerberg.ch, inexistent@staging.olzimmerberg.ch.')
        );
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJLS2U0NGRETks3bHlVMWNJNUlhOG5BIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFlQmlwU1FSYmwyUU5hS1YxUWpPMVNyVjBVTk5xZW5rRVAyQTZ3VllIRGZxMmYtcEVoTVlDLVktbXU4VC16d3Q4X2Rhemw3YjJSN0VFLTA1VFBndjRtMzUifQ&quot;/*)test-flaky*/)" class="linkmail">
                    E-Mail
                </a>
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('vorstand@staging.olzimmerberg.ch')
        );
    }

    public function testReplacePureOlzAdressesWithoutPermission(): void {
        $html_utils = new HtmlUtils();
        WithUtilsCache::get('authUtils')->has_permission_by_query = ['user_email' => false];
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                <a href="#" onclick="return olz.initOlzRoleInfoModal(3)" class="linkrole">
                    Vorstand
                </a>
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('vorstand-role@staging.olzimmerberg.ch')
        );
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                Mail: <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJGUlNlOV90VVZGa3drWDlYZ3JOS2RRIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmOWpzaThNZkVlUkc2V2h4eHZHM0NTVjJRRllyUDdnR09LSF9CVmFRRE9zbUx1cFNsUVVHcnh3bXBBYzgzQUpfcndhemdHTXlBSERHdng0QXJSZzRIVG83VWMifQ&quot;/*)test-flaky*/)" class="linkmail">
                    E-Mail
                </a>.
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('Mail: inexistent@staging.olzimmerberg.ch.')
        );
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                Mails: <a href="#" onclick="return olz.initOlzRoleInfoModal(2)" class="linkrole">
                    Administrator
                </a>, <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJGUlNlOV90VVZGa3drWDlYZ3JOS2RRIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmOWpzaThNZkVlUkc2V2h4eHZHM0NTVjJRRllyUDdnR09LSF9CVmFRRE9zbUx1cFNsUVVHcnh3bXBBYzgzQUpfcndhemdHTXlBSERHdng0QXJSZzRIVG83VWMifQ&quot;/*)test-flaky*/)" class="linkmail">
                    E-Mail
                </a>.
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('Mails: admin_role@staging.olzimmerberg.ch, inexistent@staging.olzimmerberg.ch.')
        );
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJLS2U0NGRETks3bHlVMWNJNUlhOG5BIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFlQmlwU1FSYmwyUU5hS1YxUWpPMVNyVjBVTk5xZW5rRVAyQTZ3VllIRGZxMmYtcEVoTVlDLVktbXU4VC16d3Q4X2Rhemw3YjJSN0VFLTA1VFBndjRtMzUifQ&quot;/*)test-flaky*/)" class="linkmail">
                    E-Mail
                </a>
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('vorstand@staging.olzimmerberg.ch')
        );
    }

    public function testReplaceOlzMailToLinksWithoutSubject(): void {
        $html_utils = new HtmlUtils();
        WithUtilsCache::get('authUtils')->has_permission_by_query = ['user_email' => true];
        $html = $html_utils->replaceEmailAdresses('<a href="mailto:vorstand-role@staging.olzimmerberg.ch">Test</a>');
        $this->assertSame(<<<'ZZZZZZZZZZ'
            <a href="#" onclick="return olz.initOlzRoleInfoModal(3)" class="linkrole">
                Test
            </a>
            ZZZZZZZZZZ, $html);
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                Mail: <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJack40TUNPWHNRWkMzMlhmcFdOQkpnIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmOWpzaThNZkVlUkc2V2h4eHZHM0NTVjJRRllyUDdnR09LSF9CVmFRRE9zbUx1cFNsUVVHcnh3bXBBYzlUSXE2N1FWbUEzRDNsYU5VdXB1RlB3XzdYV211MVRHMnFkNCJ9&quot;/*)test-flaky*/)" class="linkmail">
                    Contact me
                </a>!
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('Mail: <a name="" href="mailto:inexistent@staging.olzimmerberg.ch" class="linkmail">Contact me</a>!')
        );
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                Mails: <a href="#" onclick="return olz.initOlzRoleInfoModal(2)" class="linkrole">
                    Contact me
                </a> <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJack40TUNPWHNRWkMzMlhmcFdOQkpnIiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmOWpzaThNZkVlUkc2V2h4eHZHM0NTVjJRRllyUDdnR09LSF9CVmFRRE9zbUx1cFNsUVVHcnh3bXBBYzlUSXE2N1FWbUEzRDNsYU5VdXB1RlB3XzdYV211MVRHMnFkNCJ9&quot;/*)test-flaky*/)" class="linkmail">
                    Contact me
                </a>!
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('Mails: <a href="mailto:admin_role@staging.olzimmerberg.ch" class="linkmail">Contact me</a> <a name="" href="mailto:inexistent@staging.olzimmerberg.ch">Contact me</a>!')
        );
    }

    public function testReplaceOlzMailToLinksWithSubject(): void {
        $html_utils = new HtmlUtils();
        WithUtilsCache::get('authUtils')->has_permission_by_query = ['user_email' => true];
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                <a href="#" onclick="return olz.initOlzRoleInfoModal(3)" class="linkrole">
                    <b>Bold</b> Test
                </a>
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('<a href="mailto:vorstand-role@staging.olzimmerberg.ch?subject=test"><b>Bold</b> Test</a>')
        );
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                Mail: <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJMeFk3dlMzTXVrekZSQXEtWmJTNW13IiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmOWpzaThNZkVlUkc2V2h4eHZHM0NTVjJRRllyUDdnR09LSF9CVmFRRE9zbUx1cFNsUVVHcnh3bXBBYzlUSXE2N1FWbUEzRDNsYU5VdXB1RlB3XzdYV211eGpTMktSeDRjeHZFcGlETlEyY2ZlS0kifQ&quot;/*)test-flaky*/)" class="linkmail">
                    Contact me
                </a>!
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('Mail: <a name="" href="mailto:inexistent@staging.olzimmerberg.ch?subject=another%20test" class="linkmail">Contact me</a>!')
        );
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                Mails: <a href="#" onclick="return olz.initOlzEmailModal(/*test-flaky(*/&quot;eyJhbGdvIjoiYWVzLTI1Ni1nY20iLCJpdiI6IlFVRkJRVUZCUVVGQlFVRkIiLCJ0YWciOiJMeFk3dlMzTXVrekZSQXEtWmJTNW13IiwiY2lwaGVydGV4dCI6IlVLMW00TlJxY2FOUWFmOWpzaThNZkVlUkc2V2h4eHZHM0NTVjJRRllyUDdnR09LSF9CVmFRRE9zbUx1cFNsUVVHcnh3bXBBYzlUSXE2N1FWbUEzRDNsYU5VdXB1RlB3XzdYV211eGpTMktSeDRjeHZFcGlETlEyY2ZlS0kifQ&quot;/*)test-flaky*/)" class="linkmail">
                    Contact me
                </a>, <a href="#" onclick="return olz.initOlzRoleInfoModal(2)" class="linkrole">
                    Contact me
                </a>!
                ZZZZZZZZZZ,
            $html_utils->replaceEmailAdresses('Mails: <a href="mailto:inexistent@staging.olzimmerberg.ch?subject=another%20test" class="linkmail">Contact me</a>, <a name="" href="mailto:admin_role@staging.olzimmerberg.ch?subject=another%20test">Contact me</a>!')
        );
        $this->assertSame([], $this->getLogs());
    }

    public function testGetImageSrcHtml(): void {
        $html_utils = new HtmlUtils();
        $this->assertSame(
            '',
            $html_utils->getImageSrcHtml([])
        );
        $this->assertSame(
            "src='fake-image.jpg'",
            $html_utils->getImageSrcHtml(['1x' => 'fake-image.jpg'])
        );
        $this->assertSame(
            <<<'ZZZZZZZZZZ'
                srcset='
                    fake-image.jpg 1x,
                    fake-image@2x.jpg 2x
                '
                src='fake-image.jpg'
                ZZZZZZZZZZ,
            $html_utils->getImageSrcHtml(['1x' => 'fake-image.jpg', '2x' => 'fake-image@2x.jpg'])
        );
    }

    public function testGetLinkedReactions(): void {
        $html_utils = new HtmlUtils();
        $this->assertSame(
            ['👟'],
            $html_utils->getLinkedReactions('<a href="#react-👟">Schuh</a>'),
        );
        $url_shoe = urlencode('👟');
        $this->assertSame(
            ['👟'],
            $html_utils->getLinkedReactions("<a href='#react-{$url_shoe}'>Schuh</a>"),
        );
        $this->assertSame(
            ['🧭', '🌲'],
            $html_utils->getLinkedReactions('<a href="#react-🧭">Kompass</a><a href="#react-🌲">Baum</a>'),
        );
        $this->assertSame(
            ['🌲', '🌳', '🏃'],
            $html_utils->getLinkedReactions(<<<'ZZZZZZZZZZ'
                <a href="#react-🌲">Baum</a>
                <a href="#react-🌳">Baum</a>
                <a href="#react-🏃">Läufer</a>
                <a href="#react-🌲">Baum</a>
                <a href="#react-🌳">Baum</a>
                <a href="#react-🌲">Baum</a>
                ZZZZZZZZZZ),
        );
        $this->assertSame(
            ['🌳', '🌲', '🏃'],
            $html_utils->getLinkedReactions(<<<'ZZZZZZZZZZ'
                <a href="#react-🌲">Baum</a>
                <a href="#react-🌳">Baum</a>
                <a href="#react-🏃">Läufer</a>
                <a href="#react-🌲">Baum</a>
                <a href="#react-🌳">Baum</a>
                <a href="#react-🌳">Baum</a>
                ZZZZZZZZZZ),
        );
    }
}
