<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Apps\Logs\Utils;

use Olz\Apps\Logs\Utils\BaseLogsChannel;
use Olz\Apps\Logs\Utils\LineLocation;
use Olz\Apps\Logs\Utils\LogFileInterface;
use Olz\Apps\Logs\Utils\PlainLogFile;
use Olz\Common\Utils\WithUtilsCache;
use Olz\Tests\UnitTests\Common\UnitTestCase;

/**
 * @phpstan-import-type LogsQuery from BaseLogsChannel
 */
class TestOnlyBaseLogsChannel extends BaseLogsChannel {
    public static function getId(): string {
        return 'base-logs-channel-id';
    }

    public static function getName(): string {
        return 'BaseLogsChannel name';
    }

    protected function getLineLocationForDateTime(
        \DateTime $date_time,
    ): LineLocation {
        $realpath = realpath(__DIR__.'/../../../tmp/private/logs/fake.log');
        assert($realpath);
        $index_path = "{$realpath}.index.json.gz";
        $log_file = new PlainLogFile($realpath, $index_path);
        return new LineLocation($log_file, 1, 0);
    }

    protected function getLogFileBefore(LogFileInterface $log_file): LogFileInterface {
        if (preg_match('/fake-before\.log$/', $log_file->getPath())) {
            throw new \Exception("No such file: {$log_file->getPath()}");
        }
        $realpath = realpath(__DIR__.'/../../../tmp/private/logs/fake-before.log');
        assert($realpath);
        $index_path = "{$realpath}.index.json.gz";
        return new PlainLogFile($realpath, $index_path);
    }

    protected function getLogFileAfter(LogFileInterface $log_file): LogFileInterface {
        if (preg_match('/fake-after\.log$/', $log_file->getPath())) {
            throw new \Exception("No such file: {$log_file->getPath()}");
        }
        $realpath = realpath(__DIR__.'/../../../tmp/private/logs/fake-after.log');
        assert($realpath);
        $index_path = "{$realpath}.index.json.gz";
        return new PlainLogFile($realpath, $index_path);
    }

    /** @param LogsQuery $query */
    public function testOnlyIsLineMatching(string $line, array $query): bool {
        return $this->isLineMatching($line, $query);
    }
}

/**
 * @internal
 *
 * @covers \Olz\Apps\Logs\Utils\BaseLogsChannel
 */
final class BaseLogsChannelTest extends UnitTestCase {
    public function testBaseLogsChannelTargetDate(): void {
        $channel = new TestOnlyBaseLogsChannel();
        WithUtilsCache::get('session')->session_storage = [
            'auth' => 'all',
            'root' => '',
            'user' => 'admin',
        ];

        mkdir(__DIR__.'/../../../tmp/private/logs/');
        file_put_contents(
            __DIR__.'/../../../tmp/private/logs/fake-before.log',
            "[2020-03-12 12:00:00] tick 2020-03-12 \xc3\xb1 ~*%&*)(öä\n", // valid UTF-8
        );
        file_put_contents(
            __DIR__.'/../../../tmp/private/logs/fake.log',
            "[2020-03-13 12:00:00] tick 2020-03-13 \xc3\x28\n", // invalid UTF-8
        );
        file_put_contents(
            __DIR__.'/../../../tmp/private/logs/fake-after.log',
            "[2020-03-14 12:00:00] tick 2020-03-14 \xf0\x28\x8c\x28\n", // invalid UTF-8
        );

        $date_time = new \DateTime('2020-03-13 18:30:00');
        $result = $channel->readAroundDateTime($date_time, [
            'targetDate' => '2020-03-13 18:30:00',
            'firstDate' => null,
            'lastDate' => null,
            'minLogLevel' => null,
            'textSearch' => null,
            'pageToken' => null,
        ]);

        $this->assertSame([
            'DEBUG Create new index data-realpath//private/logs/fake.log.index.json.gz',
            'DEBUG log_file_before data-realpath//private/logs/fake-before.log',
            'DEBUG Create new index data-realpath//private/logs/fake-before.log.index.json.gz',
            'DEBUG log_file_after data-realpath//private/logs/fake-after.log',
            'DEBUG Create new index data-realpath//private/logs/fake-after.log.index.json.gz',
        ], $this->getLogs());
        $this->assertSame([
            "[2020-03-12 12:00:00] tick 2020-03-12 \xc3\xb1 ~*%&*)(öä\n",
            "[2020-03-13 12:00:00] tick 2020-03-13 (\n",
            "---",
            "[2020-03-14 12:00:00] tick 2020-03-14 ((\n",
        ], $result->lines);
        $this->assertNull($result->previous);
        $this->assertNull($result->next);
    }

    public function testIsLineMatchingMinLogLevel(): void {
        $channel = new TestOnlyBaseLogsChannel();

        $query = ['minLogLevel' => 'warning'];
        $this->assertTrue($channel->testOnlyIsLineMatching('[2020-03-13 12:00:00] OlzEndpoint.WARNING: x', $query));
        $this->assertTrue($channel->testOnlyIsLineMatching('[2020-03-13 12:00:00] OlzEndpoint.ERROR: x', $query));
        $this->assertTrue($channel->testOnlyIsLineMatching('[2020-03-13 12:00:00] OlzEndpoint.CRITICAL: x', $query));
        $this->assertFalse($channel->testOnlyIsLineMatching('[2020-03-13 12:00:00] OlzEndpoint.INFO: x', $query));
        $this->assertFalse($channel->testOnlyIsLineMatching('[2020-03-13 12:00:00] OlzEndpoint.DEBUG: x', $query));
        // An unknown level is treated as "no filter".
        $this->assertTrue($channel->testOnlyIsLineMatching('[2020-03-13 12:00:00] OlzEndpoint.INFO: x', ['minLogLevel' => 'nonsense']));
    }

    public function testIsLineMatchingTextSearch(): void {
        $channel = new TestOnlyBaseLogsChannel();

        $this->assertTrue($channel->testOnlyIsLineMatching('Hello World', ['textSearch' => 'hello']));
        $this->assertTrue($channel->testOnlyIsLineMatching('Hello World', ['textSearch' => 'WORLD']));
        $this->assertFalse($channel->testOnlyIsLineMatching('Hello World', ['textSearch' => 'nope']));
        // Regex-special characters are matched literally.
        $this->assertTrue($channel->testOnlyIsLineMatching('a.b', ['textSearch' => 'a.b']));
        $this->assertFalse($channel->testOnlyIsLineMatching('axb', ['textSearch' => 'a.b']));
    }

    public function testContinueReadingInvalidMode(): void {
        $channel = new TestOnlyBaseLogsChannel();
        $location = new LineLocation(new PlainLogFile('fake-path', 'fake-index-path'), 0, 0);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Mode must be 'previous' or 'next'");
        $channel->continueReading($location, 'sideways', []);
    }

    public function testCorruptIndexIsRebuilt(): void {
        $channel = new TestOnlyBaseLogsChannel();
        mkdir(__DIR__.'/../../../tmp/private/logs/');
        file_put_contents(__DIR__.'/../../../tmp/private/logs/fake-before.log', "[2020-03-12 12:00:00] before line\n");
        file_put_contents(__DIR__.'/../../../tmp/private/logs/fake.log', "[2020-03-13 12:00:00] target line\n");
        file_put_contents(__DIR__.'/../../../tmp/private/logs/fake-after.log', "[2020-03-14 12:00:00] after line\n");
        $realpath = realpath(__DIR__.'/../../../tmp/private/logs/fake.log');
        assert($realpath);
        // Write a corrupt (non-gzip) index file.
        file_put_contents("{$realpath}.index.json.gz", 'this is not a valid gzip index');

        $result = $channel->readAroundDateTime(new \DateTime('2020-03-13 18:30:00'), [
            'targetDate' => '2020-03-13 18:30:00',
            'firstDate' => null,
            'lastDate' => null,
            'minLogLevel' => null,
            'textSearch' => null,
            'pageToken' => null,
        ]);

        // Reading must succeed despite the corrupt index (it is rebuilt).
        $this->assertContains("[2020-03-13 12:00:00] target line\n", $result->lines);
        // The corrupt index must have been replaced by a valid gzip index.
        $this->assertNotFalse(gzdecode(file_get_contents("{$realpath}.index.json.gz") ?: ''));
    }

    public function testContinueReadingReanchorsStalePageToken(): void {
        $channel = new TestOnlyBaseLogsChannel();
        mkdir(__DIR__.'/../../../tmp/private/logs/');
        file_put_contents(__DIR__.'/../../../tmp/private/logs/fake-before.log', "[2020-03-12 12:00:00] before line\n");
        file_put_contents(__DIR__.'/../../../tmp/private/logs/fake.log', "[2020-03-13 12:00:00] target line\n");
        file_put_contents(__DIR__.'/../../../tmp/private/logs/fake-after.log', "[2020-03-14 12:00:00] after line\n");
        $realpath = realpath(__DIR__.'/../../../tmp/private/logs/fake.log');
        assert($realpath);
        $log_file = new PlainLogFile($realpath, "{$realpath}.index.json.gz");
        // A line number far beyond the current index (stale page token, e.g. after
        // the log file was rotated and replaced). This used to emit "Undefined array
        // key" and then crash in `seek()` with a `null` offset.
        $line_location = new LineLocation($log_file, 17972, 0);

        $result = $channel->continueReading($line_location, 'previous', [
            'targetDate' => '2020-03-13 18:30:00',
            'firstDate' => null,
            'lastDate' => null,
            'minLogLevel' => null,
            'textSearch' => null,
            'pageToken' => null,
        ]);

        // It must not crash; instead it re-anchors to the target date and returns
        // the content around it (via the test channel's fixed line location).
        $this->assertContains("[2020-03-13 12:00:00] target line\n", $result->lines);
    }

    public function testContinueReadingStalePageTokenWithoutTargetDateStopsGracefully(): void {
        $channel = new TestOnlyBaseLogsChannel();
        mkdir(__DIR__.'/../../../tmp/private/logs/');
        file_put_contents(__DIR__.'/../../../tmp/private/logs/fake.log', "[2020-03-13 12:00:00] target line\n");
        $realpath = realpath(__DIR__.'/../../../tmp/private/logs/fake.log');
        assert($realpath);
        $log_file = new PlainLogFile($realpath, "{$realpath}.index.json.gz");
        $line_location = new LineLocation($log_file, 17972, 0);

        $result = $channel->continueReading($line_location, 'next', [
            'targetDate' => null,
            'firstDate' => null,
            'lastDate' => null,
            'minLogLevel' => null,
            'textSearch' => null,
            'pageToken' => null,
        ]);

        // Without a target date there is nothing to re-anchor to, so pagination
        // must simply stop instead of crashing.
        $this->assertSame([], $result->lines);
        $this->assertNull($result->previous);
        $this->assertNull($result->next);
    }
}
