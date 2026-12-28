<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Common\Components;

use Olz\Common\Components\OlzTodo\OlzTodo;
use Olz\Tests\UnitTests\Common\UnitTestCase;

/**
 * @internal
 *
 * @covers \Olz\Common\Components\OlzTodo\OlzTodo
 */
final class OlzTodoTest extends UnitTestCase {
    public function testTodo(): void {
        $olz_todo = new OlzTodo();
        $this->assertSame(
            "<span class='olz-todo'>\u{26A0}\u{FE0F} TODO: Datum prüfen</span>",
            $olz_todo->getHtml($olz_todo->parseEmbed('Datum prüfen')),
        );
    }

    public function testTodoWithoutText(): void {
        $olz_todo = new OlzTodo();
        $this->assertSame(
            "<span class='olz-todo'>\u{26A0}\u{FE0F} TODO: Diese Stelle muss noch angepasst werden.</span>",
            $olz_todo->getHtml($olz_todo->parseEmbed('')),
        );
    }
}
