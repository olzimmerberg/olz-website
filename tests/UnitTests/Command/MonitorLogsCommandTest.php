<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Command;

use Olz\Command\MonitorLogsCommand;
use Olz\Tests\Fake\FakeEnvUtils;
use Olz\Tests\UnitTests\Common\UnitTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

class TestOnlyMonitorLogsCommand extends MonitorLogsCommand {
    public function testOnlyIsEmergencyLine(string $line): bool {
        return $this->isEmergencyLine($line);
    }

    public function testOnlyIsAlertLine(string $line): bool {
        return $this->isAlertLine($line);
    }

    public function testOnlyIsCriticalLine(string $line): bool {
        return $this->isCriticalLine($line);
    }

    public function testOnlyIsErrorLine(string $line): bool {
        return $this->isErrorLine($line);
    }

    public function testOnlyIsWarningLine(string $line): bool {
        return $this->isWarningLine($line);
    }

    public function testOnlyIsNoticeLine(string $line): bool {
        return $this->isNoticeLine($line);
    }

    /** @param array<string> $lines */
    public function testOnlyCheckEmergencies(array $lines): void {
        $this->checkEmergencies($lines);
    }

    /** @param array<string> $lines */
    public function testOnlyCheckManyErrors(array $lines): void {
        $this->checkManyErrors($lines);
    }

    /** @param array<string> $lines */
    public function testOnlyCheckManyWarnings(array $lines): void {
        $this->checkManyWarnings($lines);
    }
}

/**
 * @internal
 *
 * @covers \Olz\Command\MonitorLogsCommand
 */
final class MonitorLogsCommandTest extends UnitTestCase {
    public function testIsLineClassification(): void {
        $command = new TestOnlyMonitorLogsCommand();
        $this->assertTrue($command->testOnlyIsEmergencyLine('[2020-03-13T12:00:00] X.EMERGENCY: msg'));
        $this->assertTrue($command->testOnlyIsAlertLine('[2020-03-13T12:00:00] X.ALERT: msg'));
        $this->assertTrue($command->testOnlyIsCriticalLine('[2020-03-13T12:00:00] X.CRITICAL: msg'));
        $this->assertTrue($command->testOnlyIsErrorLine('[2020-03-13T12:00:00] X.ERROR: msg'));
        $this->assertTrue($command->testOnlyIsWarningLine('[2020-03-13T12:00:00] X.WARNING: msg'));
        $this->assertTrue($command->testOnlyIsNoticeLine('[2020-03-13T12:00:00] X.NOTICE: msg'));

        $this->assertFalse($command->testOnlyIsErrorLine('[2020-03-13T12:00:00] X.INFO: msg'));
        $this->assertFalse($command->testOnlyIsErrorLine('[2020-03-13T12:00:00] Tool:foo-monitoring.ERROR: msg'));
        $this->assertFalse($command->testOnlyIsErrorLine('Olz\Command\MonitorLogsCommand run .ERROR: msg'));
    }

    public function testCheckManyErrorsThrowsOnTooMany(): void {
        $command = new TestOnlyMonitorLogsCommand();
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Expected fewer error log entries per hour (2 > 1)');
        $command->testOnlyCheckManyErrors([
            '[2020-03-13T12:00:00] X.ERROR: first',
            '[2020-03-13T12:00:00] X.ERROR: second',
        ]);
    }

    public function testCheckManyErrorsAllowsSingle(): void {
        $command = new TestOnlyMonitorLogsCommand();
        $command->testOnlyCheckManyErrors(['[2020-03-13T12:00:00] X.ERROR: only']);
        // Reaching this point means no exception was thrown for a single error.
        $this->addToAssertionCount(1);
    }

    public function testCheckEmergenciesThrows(): void {
        $command = new TestOnlyMonitorLogsCommand();
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Expected no emergencies');
        $command->testOnlyCheckEmergencies(['[2020-03-13T12:00:00] X.EMERGENCY: bad']);
    }

    public function testHandleSuccess(): void {
        $private_path = (new FakeEnvUtils())->getPrivatePath();
        mkdir("{$private_path}logs/", 0o777, true);
        $iso_now = date('Y-m-d\TH:i:s');
        file_put_contents("{$private_path}logs/merged-test.log", "[{$iso_now}] OlzEndpoint.INFO: hello\n");

        $command = new MonitorLogsCommand();
        $input = new ArrayInput([]);
        $output = new BufferedOutput();
        $result = $command->run($input, $output);

        $output_text = $output->fetch();
        $this->assertStringContainsString('Last hour: 1 logs', $output_text);
        $this->assertStringContainsString('Last hour: 0 error logs', $output_text);
        $this->assertSame(Command::SUCCESS, $result);
    }
}
