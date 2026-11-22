<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Common\Utils;

use Olz\Common\Utils\EmbedUtils;
use Olz\Entity\Measurement;
use Olz\Tests\Fake\Entity\FakeMeasurementRepository;
use Olz\Tests\UnitTests\Common\UnitTestCase;

/**
 * @internal
 *
 * @covers \Olz\Common\Utils\EmbedUtils
 */
final class EmbedUtilsTest extends UnitTestCase {
    public function testReplaceInlineTodo(): void {
        $embed_utils = new EmbedUtils();

        $this->assertSame(
            "Vorher <div class='olz-embed olz-embed-todo'>⚠ TODO: Datum prüfen</div> Nachher",
            $embed_utils->replaceInHtml('Vorher {{TODO:Datum prüfen}} Nachher'),
        );
        $this->assertSame([], $this->getLogs());
    }

    public function testReplaceBlockTodo(): void {
        $embed_utils = new EmbedUtils();

        $this->assertSame(
            "<div class='olz-embed olz-embed-todo'>⚠ TODO: noch offen</div>\n",
            $embed_utils->replaceInHtml("<p>{{TODO:noch offen}}</p>\n"),
        );
    }

    public function testReplaceTodoWithoutText(): void {
        $embed_utils = new EmbedUtils();

        $this->assertSame(
            "<div class='olz-embed olz-embed-todo'>⚠ TODO: Diese Stelle muss noch angepasst werden.</div>",
            $embed_utils->replaceInHtml('{{TODO}}'),
        );
    }

    public function testReplaceUnknownKey(): void {
        $embed_utils = new EmbedUtils();

        $html = $embed_utils->replaceInHtml('{{FOO:bar}}');

        $this->assertStringContainsString('Embed-Fehler', $html);
        $this->assertStringContainsString('Unbekannter Embed: FOO', $html);
        $this->assertSame(['WARNING Embed: Unknown embed key: FOO'], $this->getLogs());
    }

    public function testReplaceRessort(): void {
        $embed_utils = new EmbedUtils();

        $html = $embed_utils->replaceInHtml('{{RESSORT:vorstand-role}}');

        $this->assertStringContainsString("class='olz-embed olz-embed-ressort'", $html);
        $this->assertStringContainsString('initOlzRoleInfoModal(3)', $html);
        $this->assertStringContainsString('Vorstand Mitglied', $html);
        $this->assertSame([], $this->getLogs());
    }

    public function testReplaceMissingRessort(): void {
        $embed_utils = new EmbedUtils();

        $html = $embed_utils->replaceInHtml('{{RESSORT:inexistent}}');

        $this->assertStringContainsString('Embed-Fehler', $html);
        $this->assertStringContainsString('Ressort nicht gefunden: inexistent', $html);
        $this->assertSame(['WARNING Embed: Ressort not found: inexistent'], $this->getLogs());
    }

    public function testReplacePhotos(): void {
        $embed_utils = new EmbedUtils();

        $html = $embed_utils->replaceInHtml('{{PHOTOS:training}}');

        $this->assertStringContainsString('olz-embed-photos', $html);
        $this->assertStringContainsString('/data-href/img/fuer_einsteiger/thumb/trainings_001.jpg', $html);
        $this->assertStringContainsString('/data-href/img/fuer_einsteiger/thumb/trainings_016.jpg', $html);
    }

    public function testReplaceUnknownPhotos(): void {
        $embed_utils = new EmbedUtils();

        $html = $embed_utils->replaceInHtml('{{PHOTOS:nope}}');

        $this->assertStringContainsString('Embed-Fehler', $html);
        $this->assertStringContainsString('Unbekannte Foto-Sammlung: nope', $html);
        $this->assertSame(['WARNING Embed: Unknown photo collection: nope'], $this->getLogs());
    }

    public function testReplaceGraph(): void {
        $measurement = new Measurement();
        $measurement->setName('num_members');
        $measurement->setYear(2020);
        $measurement->setMonth(3);
        $measurement->setValue(42.0);
        $measurement->setVersion(1);
        /** @var FakeMeasurementRepository $measurement_repo */
        $measurement_repo = $this->entityManager()->getRepository(Measurement::class);
        $measurement_repo->entitiesToBeFoundForQuery = fn (array $criteria): array => [$measurement];
        $embed_utils = new EmbedUtils();

        $html = $embed_utils->replaceInHtml('{{GRAPH:Mitglieder=num_members}}');

        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString("aria-label='Statistik'", $html);
        $this->assertStringContainsString('Mitglieder', $html);
    }

    public function testRenderMarkdownIntegration(): void {
        $html = $this->htmlUtils()->renderMarkdown("Ein Absatz.\n\n{{TODO:noch offen}}\n\nNoch ein Absatz.");

        $this->assertStringContainsString("<div class='rendered-markdown'>", $html);
        $this->assertStringContainsString('olz-embed-todo', $html);
        $this->assertStringContainsString('noch offen', $html);
        $this->assertStringNotContainsString('{{TODO', $html);
    }

    public function testReplaceGraphWithoutSeries(): void {
        $embed_utils = new EmbedUtils();

        $html = $embed_utils->replaceInHtml('{{GRAPH:}}');

        $this->assertStringContainsString('Embed-Fehler', $html);
        $this->assertStringContainsString('mindestens eine Messreihe', $html);
    }
}
