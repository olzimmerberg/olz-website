<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Apps\Logs\Utils;

use Olz\Apps\Logs\Utils\HybridLogFile;
use Olz\Tests\Fake\FakeEnvUtils;
use Olz\Tests\UnitTests\Common\UnitTestCase;

/**
 * @internal
 *
 * @covers \Olz\Apps\Logs\Utils\HybridLogFile
 */
final class HybridLogFileTest extends UnitTestCase {
    public function testSerializeDeserializeRoundTrip(): void {
        $log_file = new HybridLogFile('fake-gz-path', 'fake-plain-path', 'fake-index-path');

        $serialized = $log_file->serialize();
        $deserialized = HybridLogFile::deserialize($serialized);
        $this->assertNotNull($deserialized);

        // `getPath()` returns the gz path, so swapped gz/plain paths would be caught here.
        $this->assertSame('fake-gz-path', $deserialized->getPath());
        $this->assertSame('fake-index-path', $deserialized->getIndexPath());
        // Serializing the round-tripped file must yield the exact same JSON again.
        $this->assertSame($serialized, $deserialized->serialize());
    }

    public function testDeserializeIgnoresOtherClasses(): void {
        $serialized = json_encode([
            'class' => 'Some\Other\Class',
            'gzPath' => 'fake-gz-path',
            'plainPath' => 'fake-plain-path',
            'indexPath' => 'fake-index-path',
        ]) ?: '{}';

        $this->assertNull(HybridLogFile::deserialize($serialized));
    }

    public function testOpenReadsDecompressedContentAndCloseRemovesCache(): void {
        $path = $this->getTestPath('open-close');
        $gz_path = "{$path}.gz";
        $plain_path = $path;
        $index_path = "{$path}.index.json.gz";
        file_put_contents($gz_path, gzencode("[2020-03-12 12:00:00] line A\n[2020-03-12 12:01:00] line B\n"));

        // The plain cache does not exist yet, so open() must decompress it.
        $log_file = new HybridLogFile($gz_path, $plain_path, $index_path);
        $fp = $log_file->open('r');
        $this->assertFileExists($plain_path);
        $this->assertSame("[2020-03-12 12:00:00] line A\n", $log_file->gets($fp));
        $this->assertSame("[2020-03-12 12:01:00] line B\n", $log_file->gets($fp));
        // Since the gz file still exists, close() removes the decompressed cache.
        $log_file->close($fp);
        $this->assertFileDoesNotExist($plain_path);
    }

    public function testOptimizeCompressesPlainFileIntoGz(): void {
        $path = $this->getTestPath('optimize');
        $gz_path = "{$path}.gz";
        $plain_path = $path;
        $index_path = "{$path}.index.json.gz";
        file_put_contents($plain_path, "[2020-03-12 12:00:00] hello\n");

        $log_file = new HybridLogFile($gz_path, $plain_path, $index_path);
        $log_file->optimize();

        $this->assertFileExists($gz_path);
        $this->assertFileDoesNotExist($plain_path);
        $this->assertSame("[2020-03-12 12:00:00] hello\n", gzdecode(file_get_contents($gz_path) ?: ''));
    }

    public function testOptimizeRemovesRedundantPlainWhenGzExists(): void {
        $path = $this->getTestPath('optimize-both');
        $gz_path = "{$path}.gz";
        $plain_path = $path;
        $index_path = "{$path}.index.json.gz";
        file_put_contents($gz_path, gzencode("original gz\n"));
        file_put_contents($plain_path, "redundant plain\n");

        $log_file = new HybridLogFile($gz_path, $plain_path, $index_path);
        $log_file->optimize();

        $this->assertFileExists($gz_path);
        $this->assertFileDoesNotExist($plain_path);
        $this->assertSame("original gz\n", gzdecode(file_get_contents($gz_path) ?: ''));
    }

    public function testPurgeRemovesAllFiles(): void {
        $path = $this->getTestPath('purge');
        $gz_path = "{$path}.gz";
        $plain_path = $path;
        $index_path = "{$path}.index.json.gz";
        file_put_contents($gz_path, gzencode("gz\n"));
        file_put_contents($plain_path, "plain\n");
        file_put_contents($index_path, gzencode("index\n"));

        $log_file = new HybridLogFile($gz_path, $plain_path, $index_path);
        $log_file->purge();

        $this->assertFileDoesNotExist($gz_path);
        $this->assertFileDoesNotExist($plain_path);
        $this->assertFileDoesNotExist($index_path);
    }

    private function getTestPath(string $name): string {
        $private_path = (new FakeEnvUtils())->getPrivatePath();
        $dir = "{$private_path}hybrid-{$name}/";
        mkdir($dir, 0o777, true);
        return "{$dir}test.log";
    }
}
