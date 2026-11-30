<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Apps\Logs\Endpoints;

use Olz\Apps\Logs\Endpoints\GetLogsEndpoint;
use Olz\Apps\Logs\Utils\BaseLogsChannel;
use Olz\Apps\Logs\Utils\HybridLogFile;
use Olz\Apps\Logs\Utils\LineLocation;
use Olz\Apps\Logs\Utils\PlainLogFile;
use Olz\Common\Utils\WithUtilsCache;
use Olz\Tests\Fake\Entity\Users\FakeUser;
use Olz\Tests\UnitTests\Common\UnitTestCase;
use PhpTypeScriptApi\HttpError;

class TestOnlyGetLogsEndpoint extends GetLogsEndpoint {
    public function testOnlySerializePageToken(
        ?LineLocation $line_location,
        ?string $mode,
    ): ?string {
        return $this->serializePageToken($line_location, $mode);
    }

    /** @return array{lineLocation: LineLocation, mode: ?string} */
    public function testOnlyDeserializePageToken(
        string $serialized,
    ): array {
        return $this->deserializePageToken($serialized);
    }
}

/**
 * @internal
 *
 * @covers \Olz\Apps\Logs\Endpoints\GetLogsEndpoint
 */
final class GetLogsEndpointTest extends UnitTestCase {
    public function testGetLogsEndpointTargetDate(): void {
        WithUtilsCache::get('authUtils')->has_permission_by_query = ['all' => true];
        WithUtilsCache::get('authUtils')->current_user = FakeUser::adminUser();
        $endpoint = new GetLogsEndpoint();
        $endpoint->setup();

        $num_fake = intval(BaseLogsChannel::$pageSize);
        mkdir(__DIR__.'/../../../tmp/private/logs/', 0o777, true);
        $fake_content = [];
        for ($i = 0; $i < $num_fake; $i++) {
            $iso_date = date('Y-m-d H:i:s', strtotime('2020-03-12') + $i * 600);
            $fake_content[] = "[{$iso_date}] tick 2020-03-12\n";
        }
        file_put_contents(
            __DIR__.'/../../../tmp/private/logs/merged-2020-03-12.log',
            implode('', $fake_content),
        );
        file_put_contents(
            __DIR__.'/../../../tmp/private/logs/merged-2020-03-13.log',
            implode('', [
                "[2020-03-13 12:00:00] tick 2020-03-13\n",
                "[2020-03-13 14:00:00] OlzEndpoint.WARNING test log entry I\n",
                "[2020-03-13 18:00:00] OlzEndpoint.INFO test log entry II\n",
                "[2020-03-13 19:30:00] OlzEndpoint.INFO test log entry III\n",
            ]),
        );
        file_put_contents(
            __DIR__.'/../../../tmp/private/logs/merged-2020-03-14.log',
            "[2020-03-14 12:00:00] tick 2020-03-14\n",
        );

        // Target is between two log entries
        $result = $endpoint->call([
            'query' => [
                'channel' => 'olz-logs',
                'targetDate' => '2020-03-13 19:29:00',
                'firstDate' => null,
                'lastDate' => null,
                'minLogLevel' => null,
                'textSearch' => null,
                'pageToken' => null,
            ],
        ]);
        $num_fake_on_page = intval(BaseLogsChannel::$pageSize / 2 - 3);
        $this->assertSame([
            ...array_slice($fake_content, $num_fake - $num_fake_on_page, $num_fake_on_page),
            "[2020-03-13 12:00:00] tick 2020-03-13\n",
            "[2020-03-13 14:00:00] OlzEndpoint.WARNING test log entry I\n",
            "[2020-03-13 18:00:00] OlzEndpoint.INFO test log entry II\n",
            '---',
            "[2020-03-13 19:30:00] OlzEndpoint.INFO test log entry III\n",
            "[2020-03-14 12:00:00] tick 2020-03-14\n",
        ], $result['content']);
        $previous = json_decode($result['pagination']['previous'], true);
        $this->assertMatchesRegularExpression(
            '/\\\\\/tmp\\\\\/private\\\\\/logs\\\\\/merged-2020-03-12\.log/',
            $previous['logFile'],
        );
        $this->assertSame($num_fake - $num_fake_on_page - 1, $previous['lineNumber']);
        $this->assertSame(-1, $previous['comparison']);
        $this->assertNull($result['pagination']['next']);

        // Target is exact date of one log entry
        $result = $endpoint->call([
            'query' => [
                'channel' => 'olz-logs',
                'targetDate' => '2020-03-13 18:00:00',
                'firstDate' => null,
                'lastDate' => null,
                'minLogLevel' => null,
                'textSearch' => null,
                'pageToken' => null,
            ],
        ]);
        $num_fake_on_page = intval(BaseLogsChannel::$pageSize / 2 - 2);
        $this->assertSame([
            ...array_slice($fake_content, $num_fake - $num_fake_on_page, $num_fake_on_page),
            "[2020-03-13 12:00:00] tick 2020-03-13\n",
            "[2020-03-13 14:00:00] OlzEndpoint.WARNING test log entry I\n",
            '---',
            "[2020-03-13 18:00:00] OlzEndpoint.INFO test log entry II\n",
            "[2020-03-13 19:30:00] OlzEndpoint.INFO test log entry III\n",
            "[2020-03-14 12:00:00] tick 2020-03-14\n",
        ], $result['content']);
        $previous = json_decode($result['pagination']['previous'], true);
        $this->assertMatchesRegularExpression(
            '/\\\\\/tmp\\\\\/private\\\\\/logs\\\\\/merged-2020-03-12\.log/',
            $previous['logFile'],
        );
        $this->assertSame($num_fake - $num_fake_on_page - 1, $previous['lineNumber']);
        $this->assertSame(-1, $previous['comparison']);
        $this->assertNull($result['pagination']['next']);

        // Target is early
        $result = $endpoint->call([
            'query' => [
                'channel' => 'olz-logs',
                'targetDate' => '2020-03-12 00:00:01',
                'firstDate' => null,
                'lastDate' => null,
                'minLogLevel' => null,
                'textSearch' => null,
                'pageToken' => null,
            ],
        ]);
        $this->assertSame([
            $fake_content[0],
            '---',
            ...array_slice($fake_content, 1, $num_fake - 1),
            "[2020-03-13 12:00:00] tick 2020-03-13\n",
        ], $result['content']);
        $this->assertNull($result['pagination']['previous']);
        $next = json_decode($result['pagination']['next'], true);
        $this->assertMatchesRegularExpression(
            '/\\\\\/tmp\\\\\/private\\\\\/logs\\\\\/merged-2020-03-13\.log/',
            $next['logFile'],
        );
        $this->assertSame(1, $next['lineNumber']);
        $this->assertSame(1, $next['comparison']);

        $this->assertSame([
            'INFO Valid user request',
            'INFO Logs access by admin.',
            'DEBUG Create new index private-path/logs/merged-2020-03-13.log.index.json.gz',
            'DEBUG log_file_before private-path/logs/merged-2020-03-12.log.gz',
            'DEBUG Create new index private-path/logs/merged-2020-03-12.log.index.json.gz',
            'DEBUG log_file_after private-path/logs/merged-2020-03-14.log',
            'DEBUG Create new index private-path/logs/merged-2020-03-14.log.index.json.gz',
            'INFO Valid user response',
            'INFO Valid user request',
            'INFO Logs access by admin.',
            'DEBUG log_file_before private-path/logs/merged-2020-03-12.log.gz',
            'DEBUG log_file_after private-path/logs/merged-2020-03-14.log',
            'INFO Valid user response',
            'INFO Valid user request',
            'INFO Logs access by admin.',
            'DEBUG log_file_after private-path/logs/merged-2020-03-13.log',
            'INFO Valid user response',
        ], $this->getLogs());
    }

    public function testGetLogsEndpointNotAuthorized(): void {
        WithUtilsCache::get('authUtils')->has_permission_by_query = ['all' => false];
        $endpoint = new GetLogsEndpoint();
        $endpoint->setup();

        try {
            $endpoint->call([
                'query' => [
                    'channel' => 'olz-logs',
                    'targetDate' => null,
                    'firstDate' => null,
                    'lastDate' => null,
                    'minLogLevel' => null,
                    'textSearch' => null,
                    'pageToken' => null,
                ],
            ]);
            $this->fail('Exception expected.');
        } catch (HttpError $httperr) {
            $this->assertSame([
                'INFO Valid user request',
                'NOTICE HTTP error 403 Kein Zugriff!',
            ], $this->getLogs());
            $this->assertSame('Kein Zugriff!', $httperr->getMessage());
        }
    }

    public function testGetLogsEndpointSerializePageToken(): void {
        $endpoint = new TestOnlyGetLogsEndpoint();
        $log_file = new PlainLogFile('fake-path', 'fake-index-path');
        $line_location = new LineLocation($log_file, 123, 1);

        $serialized = $endpoint->testOnlySerializePageToken($line_location, 'previous');

        $this->assertSame('{"logFile":"{\"class\":\"Olz\\\\\\\Apps\\\\\\\Logs\\\\\\\Utils\\\\\\\PlainLogFile\",\"path\":\"fake-path\",\"indexPath\":\"fake-index-path\"}","lineNumber":123,"comparison":1,"mode":"previous"}', $serialized);
    }

    public function testGetLogsEndpointDeserializePageToken(): void {
        $endpoint = new TestOnlyGetLogsEndpoint();
        $serialized = '{"logFile":"{\"class\":\"Olz\\\\\\\Apps\\\\\\\Logs\\\\\\\Utils\\\\\\\GzLogFile\",\"path\":\"fake-path\",\"indexPath\":\"fake-index-path\"}","lineNumber":321,"comparison":-1,"mode":"next"}';

        $result = $endpoint->testOnlyDeserializePageToken($serialized);

        $this->assertSame('{"class":"Olz\\\Apps\\\Logs\\\Utils\\\GzLogFile","path":"fake-path","indexPath":"fake-index-path"}', $result['lineLocation']->logFile->serialize());
        $this->assertSame(321, $result['lineLocation']->lineNumber);
        $this->assertSame(-1, $result['lineLocation']->comparison);
        $this->assertSame('next', $result['mode']);
    }

    public function testGetLogsEndpointHybridPageTokenRoundTrip(): void {
        $endpoint = new TestOnlyGetLogsEndpoint();
        $log_file = new HybridLogFile('/a/log.gz', '/a/log', '/a/log.index.json.gz');
        $line_location = new LineLocation($log_file, 7, -1);

        $serialized = $endpoint->testOnlySerializePageToken($line_location, 'previous');
        $this->assertNotNull($serialized);
        $deserialized = $endpoint->testOnlyDeserializePageToken($serialized);

        // The gz/plain paths must survive the round-trip (they used to be swapped).
        $this->assertSame('/a/log.gz', $deserialized['lineLocation']->logFile->getPath());
        $this->assertSame('/a/log.index.json.gz', $deserialized['lineLocation']->logFile->getIndexPath());
        $this->assertSame(7, $deserialized['lineLocation']->lineNumber);
        $this->assertSame(-1, $deserialized['lineLocation']->comparison);
        $this->assertSame('previous', $deserialized['mode']);
    }

    public function testGetLogsEndpointChannelNotFound(): void {
        WithUtilsCache::get('authUtils')->has_permission_by_query = ['all' => true];
        WithUtilsCache::get('authUtils')->current_user = FakeUser::adminUser();
        $endpoint = new GetLogsEndpoint();
        $endpoint->setup();

        try {
            $endpoint->call([
                'query' => [
                    'channel' => 'does-not-exist',
                    'targetDate' => '2020-03-13 12:00:00',
                    'firstDate' => null,
                    'lastDate' => null,
                    'minLogLevel' => null,
                    'textSearch' => null,
                    'pageToken' => null,
                ],
            ]);
            $this->fail('Exception expected.');
        } catch (HttpError $httperr) {
            $this->assertSame('Channel not found', $httperr->getMessage());
        }
    }

    public function testGetLogsEndpointMissingTargetDateOrPageToken(): void {
        WithUtilsCache::get('authUtils')->has_permission_by_query = ['all' => true];
        WithUtilsCache::get('authUtils')->current_user = FakeUser::adminUser();
        $endpoint = new GetLogsEndpoint();
        $endpoint->setup();

        try {
            $endpoint->call([
                'query' => [
                    'channel' => 'olz-logs',
                    'targetDate' => null,
                    'firstDate' => null,
                    'lastDate' => null,
                    'minLogLevel' => null,
                    'textSearch' => null,
                    'pageToken' => null,
                ],
            ]);
            $this->fail('Exception expected.');
        } catch (HttpError $httperr) {
            $this->assertSame('Need to provide targetDate or pageToken', $httperr->getMessage());
        }
    }

    public function testGetLogsEndpointFiltersByMinLogLevelAndTextSearch(): void {
        WithUtilsCache::get('authUtils')->has_permission_by_query = ['all' => true];
        WithUtilsCache::get('authUtils')->current_user = FakeUser::adminUser();
        $endpoint = new GetLogsEndpoint();
        $endpoint->setup();

        mkdir(__DIR__.'/../../../tmp/private/logs/', 0o777, true);
        $warning = "[2020-03-13 10:00:00] OlzEndpoint.WARNING foo warning\n";
        $info = "[2020-03-13 11:00:00] OlzEndpoint.INFO bar info\n";
        $error = "[2020-03-13 12:00:00] OlzEndpoint.ERROR foo error\n";
        file_put_contents(
            __DIR__.'/../../../tmp/private/logs/merged-2020-03-13.log',
            "{$warning}{$info}{$error}",
        );

        $by_level = $endpoint->call(['query' => [
            'channel' => 'olz-logs',
            'targetDate' => '2020-03-13 12:00:00',
            'firstDate' => null,
            'lastDate' => null,
            'minLogLevel' => 'error',
            'textSearch' => null,
            'pageToken' => null,
        ]]);
        $this->assertContains($error, $by_level['content']);
        $this->assertNotContains($info, $by_level['content']);
        $this->assertNotContains($warning, $by_level['content']);

        $by_text = $endpoint->call(['query' => [
            'channel' => 'olz-logs',
            'targetDate' => '2020-03-13 12:00:00',
            'firstDate' => null,
            'lastDate' => null,
            'minLogLevel' => null,
            'textSearch' => 'foo',
            'pageToken' => null,
        ]]);
        $this->assertContains($warning, $by_text['content']);
        $this->assertContains($error, $by_text['content']);
        $this->assertNotContains($info, $by_text['content']);
    }
}
