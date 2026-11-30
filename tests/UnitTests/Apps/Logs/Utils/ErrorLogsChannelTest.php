<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Apps\Logs\Utils;

use Olz\Apps\Logs\Utils\ErrorLogsChannel;
use Olz\Apps\Logs\Utils\LogFileInterface;
use Olz\Tests\Fake\FakeEnvUtils;
use Olz\Tests\UnitTests\Common\UnitTestCase;

class TestOnlyErrorLogsChannel extends ErrorLogsChannel {
    public function testOnlyGetIndexForFilePath(string $file_path): int {
        return $this->getIndexForFilePath($file_path);
    }

    /** @param non-negative-int $index */
    public function testOnlyGetLogFileForIndex(int $index): LogFileInterface {
        return $this->getLogFileForIndex($index);
    }
}

/**
 * @internal
 *
 * @covers \Olz\Apps\Logs\Utils\ErrorLogsChannel
 */
final class ErrorLogsChannelTest extends UnitTestCase {
    public function testGetIndexForFilePath(): void {
        $channel = new TestOnlyErrorLogsChannel();
        $syslog_path = (new FakeEnvUtils())->getSyslogPath();

        $this->assertSame(0, $channel->testOnlyGetIndexForFilePath("{$syslog_path}error_log"));
        $this->assertSame(0, $channel->testOnlyGetIndexForFilePath("{$syslog_path}error_log.gz"));
        $this->assertSame(1, $channel->testOnlyGetIndexForFilePath("{$syslog_path}error_log.1"));
        $this->assertSame(1, $channel->testOnlyGetIndexForFilePath("{$syslog_path}error_log.1.gz"));
        $this->assertSame(2, $channel->testOnlyGetIndexForFilePath("{$syslog_path}error_log.2"));
        $this->assertSame(42, $channel->testOnlyGetIndexForFilePath("{$syslog_path}error_log.42"));
    }

    public function testGetIndexForFilePathIsInverseOfGetLogFileForIndex(): void {
        $channel = new TestOnlyErrorLogsChannel();
        $syslog_path = (new FakeEnvUtils())->getSyslogPath();
        mkdir($syslog_path, 0o777, true);
        file_put_contents("{$syslog_path}error_log", "line\n");
        file_put_contents("{$syslog_path}error_log.1", "line\n");
        file_put_contents("{$syslog_path}error_log.2", "line\n");

        /** @var array<non-negative-int> $indexes */
        $indexes = [0, 1, 2];
        foreach ($indexes as $expected_index) {
            $log_file = $channel->testOnlyGetLogFileForIndex($expected_index);
            $this->assertSame(
                $expected_index,
                $channel->testOnlyGetIndexForFilePath($log_file->getPath()),
            );
        }
    }

    public function testGetIndexForFilePathRejectsInvalidPath(): void {
        $channel = new TestOnlyErrorLogsChannel();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Not an OLZ Log file path');
        $channel->testOnlyGetIndexForFilePath('/not/an/error_log');
    }
}
