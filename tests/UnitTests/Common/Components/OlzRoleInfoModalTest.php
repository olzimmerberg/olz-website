<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Common\Components;

use Olz\Roles\Components\OlzRoleInfoModal\OlzRoleInfoModal;
use Olz\Tests\UnitTests\Common\UnitTestCase;

/**
 * @internal
 *
 * @covers \Olz\Roles\Components\OlzRoleInfoModal\OlzRoleInfoModal
 */
final class OlzRoleInfoModalTest extends UnitTestCase {
    public function testRoleInfoModal(): void {
        $html = OlzRoleInfoModal::render(['username' => 'vorstand-role']);

        $this->assertStringContainsString("class='linkrole'", $html);
        $this->assertStringContainsString('initOlzRoleInfoModal(3)', $html);
        $this->assertSame([], $this->getLogs());
    }

    public function testRoleInfoModalAssignees(): void {
        $html = OlzRoleInfoModal::render(['username' => 'vorstand-role', 'mode' => 'assignees']);

        $this->assertStringContainsString('<h3>', $html);
        $this->assertStringContainsString('initOlzRoleInfoModal(3)', $html);
        $this->assertStringContainsString('Vorstand Mitglied', $html);
        $this->assertStringContainsString('olz-role-info-modal', $html);
        $this->assertSame([], $this->getLogs());
    }

    public function testParseEmbed(): void {
        $args = (new OlzRoleInfoModal())->parseEmbed('vorstand-role');

        $this->assertSame([
            'username' => 'vorstand-role',
            'mode' => 'assignees',
        ], $args);
    }

    public function testRoleInfoModalMissing(): void {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Ressort nicht gefunden: inexistent');

        OlzRoleInfoModal::render(['username' => 'inexistent', 'mode' => 'assignees']);
    }

    public function testRoleInfoModalOldUsername(): void {
        $html = OlzRoleInfoModal::render(['username' => 'old-test-role']);

        $this->assertStringContainsString('initOlzRoleInfoModal(1234)', $html);
        $this->assertStringContainsString('Test Role', $html);
        $this->assertSame(
            ['NOTICE Old username old-test-role of Role 1234 is still used. Use test-role instead!'],
            $this->getLogs(),
        );
    }
}
