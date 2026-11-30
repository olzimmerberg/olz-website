<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Apps\Logs\Utils;

use Olz\Apps\Logs\Utils\AccessSslLogsChannel;
use Olz\Apps\Logs\Utils\LogFileInterface;
use Olz\Tests\Fake\FakeEnvUtils;
use Olz\Tests\UnitTests\Common\UnitTestCase;

class TestOnlyAccessSslLogsChannel extends AccessSslLogsChannel {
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
 * @covers \Olz\Apps\Logs\Utils\AccessSslLogsChannel
 */
final class AccessSslLogsChannelTest extends UnitTestCase {
    public function testGetIndexForFilePath(): void {
        $channel = new TestOnlyAccessSslLogsChannel();
        $syslog_path = (new FakeEnvUtils())->getSyslogPath();

        $this->assertSame(0, $channel->testOnlyGetIndexForFilePath("{$syslog_path}access_ssl_log"));
        $this->assertSame(0, $channel->testOnlyGetIndexForFilePath("{$syslog_path}access_ssl_log.gz"));
        $this->assertSame(1, $channel->testOnlyGetIndexForFilePath("{$syslog_path}access_ssl_log.processed"));
        $this->assertSame(1, $channel->testOnlyGetIndexForFilePath("{$syslog_path}access_ssl_log.processed.gz"));
        $this->assertSame(2, $channel->testOnlyGetIndexForFilePath("{$syslog_path}access_ssl_log.processed.1"));
        $this->assertSame(2, $channel->testOnlyGetIndexForFilePath("{$syslog_path}access_ssl_log.processed.1.gz"));
        $this->assertSame(43, $channel->testOnlyGetIndexForFilePath("{$syslog_path}access_ssl_log.processed.42"));
    }

    public function testGetIndexForFilePathIsInverseOfGetLogFileForIndex(): void {
        $channel = new TestOnlyAccessSslLogsChannel();
        $syslog_path = (new FakeEnvUtils())->getSyslogPath();
        mkdir($syslog_path, 0o777, true);
        file_put_contents("{$syslog_path}access_ssl_log", "line\n");
        file_put_contents("{$syslog_path}access_ssl_log.processed", "line\n");
        file_put_contents("{$syslog_path}access_ssl_log.processed.1", "line\n");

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
        $channel = new TestOnlyAccessSslLogsChannel();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Not an OLZ Log file path');
        $channel->testOnlyGetIndexForFilePath('/not/an/access_ssl_log');
    }
}
