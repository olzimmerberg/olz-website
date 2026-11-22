<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Common;

use Monolog\LogRecord;
use Olz\Apps\Members\Utils\MembersUtils;
use Olz\Apps\Oev\Utils\CoordinateUtils;
use Olz\Common\Utils\EmbedUtils;
use Olz\Common\Utils\GeneralUtils;
use Olz\Common\Utils\MapUtils;
use Olz\Common\Utils\StatisticsUtils;
use Olz\Common\Utils\WithUtilsCache;
use Olz\Common\Utils\WithUtilsTrait;
use Olz\Tests\Fake\Entity\Common\FakeEntity;
use Olz\Tests\Fake\FakeAuthUtils;
use Olz\Tests\Fake\FakeCaptchaUtils;
use Olz\Tests\Fake\FakeDateUtils;
use Olz\Tests\Fake\FakeDbUtils;
use Olz\Tests\Fake\FakeDevDataUtils;
use Olz\Tests\Fake\FakeEmailUtils;
use Olz\Tests\Fake\FakeEntityManager;
use Olz\Tests\Fake\FakeEntityUtils;
use Olz\Tests\Fake\FakeEnvUtils;
use Olz\Tests\Fake\FakeGeneralUtils;
use Olz\Tests\Fake\FakeHtmlUtils;
use Olz\Tests\Fake\FakeHttpUtils;
use Olz\Tests\Fake\FakeIdUtils;
use Olz\Tests\Fake\FakeImageUtils;
use Olz\Tests\Fake\FakeLogHandler;
use Olz\Tests\Fake\FakeNewsUtils;
use Olz\Tests\Fake\FakeSearchUtils;
use Olz\Tests\Fake\FakeSession;
use Olz\Tests\Fake\FakeStravaUtils;
use Olz\Tests\Fake\FakeSymfonyUtils;
use Olz\Tests\Fake\FakeTelegramUtils;
use Olz\Tests\Fake\FakeTermineUtils;
use Olz\Tests\Fake\FakeUploadUtils;
use PhpTypeScriptApi\Translator;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 */
class UnitTestCase extends TestCase {
    use WithUtilsTrait;

    /** @var array<string, mixed> */
    protected array $previous_server;
    protected float $setUpAt;
    protected FakeLogHandler $fakeLogHandler;

    /** @var array<array{name: string, duration: float}> */
    protected static array $slowestTests = [];
    protected static int $numSlowestTests = 25;
    protected static bool $shutdownFunctionRegistered = false;

    protected function setUp(): void {
        global $_SERVER;
        $this->previous_server = $_SERVER;
        $_SERVER = [];

        $_SERVER['argv'] = $this->previous_server['argv'];
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'de-CH,de';
        $_SERVER['PHP_SELF'] = 'fake-php-self';
        $translator = Translator::getInstance();
        $translator->setAcceptLangs($_SERVER['HTTP_ACCEPT_LANGUAGE']);

        date_default_timezone_set('UTC');

        $env_utils = new FakeEnvUtils();
        $general_utils = new GeneralUtils();
        $data_path = $env_utils->getDataPath();
        $private_path = $env_utils->getPrivatePath();
        $general_utils->removeRecursive($data_path);
        mkdir($data_path);
        mkdir($private_path);

        FakeEntity::reset();
        $logger = new \Monolog\Logger('Fake');
        $handler = new FakeLogHandler();
        $this->fakeLogHandler = $handler;
        $logger->pushHandler($handler);
        WithUtilsCache::setAll([
            'authUtils' => new FakeAuthUtils(),
            'captchaUtils' => new FakeCaptchaUtils(),
            'coordinateUtils' => new CoordinateUtils(),
            'dateUtils' => new FakeDateUtils(),
            'devDataUtils' => new FakeDevDataUtils(),
            'dbUtils' => new FakeDbUtils(),
            'emailUtils' => new FakeEmailUtils(),
            'embedUtils' => new EmbedUtils(),
            'entityManager' => new FakeEntityManager(),
            'entityUtils' => new FakeEntityUtils(),
            'envUtils' => new FakeEnvUtils(),
            'generalUtils' => new FakeGeneralUtils(),
            'httpUtils' => new FakeHttpUtils(),
            'htmlUtils' => new FakeHtmlUtils(),
            'idUtils' => new FakeIdUtils(),
            'imageUtils' => new FakeImageUtils(),
            'log' => $logger,
            'logger' => $logger,
            'mapUtils' => new MapUtils(),
            'membersUtils' => new MembersUtils(),
            'newsUtils' => new FakeNewsUtils(),
            'searchUtils' => new FakeSearchUtils(),
            'session' => new FakeSession(),
            'statisticsUtils' => new StatisticsUtils(),
            'stravaUtils' => new FakeStravaUtils(),
            'symfonyUtils' => new FakeSymfonyUtils(),
            'telegramUtils' => new FakeTelegramUtils(),
            'termineUtils' => new FakeTermineUtils(),
            'uploadUtils' => new FakeUploadUtils(),
        ]);

        $this->setUpAt = microtime(true);
    }

    protected function tearDown(): void {
        $_SERVER = $this->previous_server;

        $duration = microtime(true) - $this->setUpAt;
        self::$slowestTests[] = [
            'name' => $this->name(),
            'duration' => $duration,
        ];
    }

    public static function tearDownAfterClass(): void {
        if (!self::$shutdownFunctionRegistered) {
            register_shutdown_function(function () {
                echo "Slowest tests:\n";
                usort(self::$slowestTests, function ($a, $b) {
                    return $a['duration'] < $b['duration'] ? 1 : -1;
                });
                for ($i = 0; $i < self::$numSlowestTests; $i++) {
                    $test = self::$slowestTests[$i] ?? [];
                    $name = $test['name'] ?? '';
                    $duration = number_format($test['duration'] ?? 0, 3);
                    echo "{$name}: {$duration}s\n";
                }
            });
            self::$shutdownFunctionRegistered = true;
        }
    }

    /**
     * @param ?callable(LogRecord, string, string): ?string $formatter
     *
     * @return array<string>
     */
    protected function getLogs(?callable $formatter = null): array {
        return $this->fakeLogHandler->getPrettyRecords($formatter);
    }

    protected function resetLogs(): void {
        $this->fakeLogHandler->resetRecords();
    }
}
