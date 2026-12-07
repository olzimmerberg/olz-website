<?php

namespace Olz\Apps\Logs\Utils;

use Olz\Common\Utils\WithUtilsTrait;
use Psr\Log\LogLevel;

class LineLocation {
    /** @param int<-1, 1> $comparison */
    public function __construct(
        public LogFileInterface $logFile,
        public int $lineNumber, // TODO still necessary? -1 = last line
        public int $comparison,
    ) {
    }
}

class ReadResult {
    /** @param array<string> $lines */
    public function __construct(
        public array $lines,
        public ?LineLocation $previous,
        public ?LineLocation $next,
    ) {
    }
}

/**
 * @phpstan-type LogsQuery array{
 *   targetDate?: ?string,
 *   firstDate?: ?string,
 *   lastDate?: ?string,
 *   minLogLevel?: ?string,
 *   textSearch?: ?string,
 *   pageToken?: ?string,
 * }
 * @phpstan-type LogFileIndex array{
 *   version?: string,
 *   modified: int,
 *   start_date: ?string,
 *   lines: array<int>,
 * }
 */
abstract class BaseLogsChannel {
    use WithUtilsTrait;

    public const LOG_LEVELS = [
        LogLevel::DEBUG,
        LogLevel::INFO,
        LogLevel::NOTICE,
        LogLevel::WARNING,
        LogLevel::ERROR,
        LogLevel::CRITICAL,
        LogLevel::ALERT,
        LogLevel::EMERGENCY,
    ];

    public const INDEX_FILE_VERSION = '1.1';

    abstract public static function getId(): string;

    abstract public static function getName(): string;

    // Page size; number of lines of log entires.
    public static int $pageSize = 1000;

    // Assumes there are files, though...
    abstract protected function getLogFileBefore(LogFileInterface $log_file): LogFileInterface;

    abstract protected function getLogFileAfter(LogFileInterface $log_file): LogFileInterface;

    abstract protected function getLineLocationForDateTime(
        \DateTime $date_time,
    ): LineLocation;

    /** @param LogsQuery $query */
    public function continueReading(
        LineLocation $line_location,
        string $mode,
        array $query,
    ): ReadResult {
        if ($mode === 'previous') {
            $line_limit = self::$pageSize;
            $time_limit = time() + 10;
            return $this->readMatchingLinesBefore($line_location, $query, $line_limit, $time_limit);
        }
        if ($mode === 'next') {
            $line_limit = self::$pageSize;
            $time_limit = time() + 10;
            return $this->readMatchingLinesAfter($line_location, $query, $line_limit, $time_limit);
        }
        throw new \Exception("Mode must be 'previous' or 'next', was '{$mode}'.");
    }

    /**
     * Guards against stale page tokens. A page token stores a line number that is
     * only meaningful relative to the log file's current index. If the log file has
     * been rotated/replaced in the meantime, the stored line number can be out of
     * range, which previously led to an "Undefined array key" warning followed by a
     * `HybridLogFile::seek(): Argument #2 ($offset) must be of type int, null given`
     * TypeError. Instead of crashing, we detect the stale line number and re-anchor
     * from the requested target date (or stop gracefully).
     *
     * @param LogFileIndex $file_index
     * @param LogsQuery    $query
     */
    protected function revalidateLineLocation(
        LineLocation $line_location,
        array $file_index,
        array $query,
    ): ?LineLocation {
        // Valid stored line numbers range from -1 (the "last line" sentinel) up to
        // count(lines) - 1 (the file_size sentinel). Only line numbers >= count(lines)
        // would index out of bounds and must be treated as stale.
        $max_line_number = count($file_index['lines']) - 1;
        $line_number = $line_location->lineNumber;
        if ($line_number >= -1 && $line_number <= $max_line_number) {
            return $line_location;
        }
        // E.g. the log file was rotated and replaced, so the stored line number no
        // longer exists. Re-anchor instead of indexing out of bounds.
        $this->log()->warning(
            "Stale page token line number {$line_number} for {$line_location->logFile->getPath()} (max {$max_line_number})."
        );
        $target_date = $query['targetDate'] ?? null;
        if ($target_date === null) {
            return null; // No date to re-anchor to -> stop gracefully.
        }
        try {
            return $this->getLineLocationForDateTime(new \DateTime($target_date));
        } catch (\Throwable $th) {
            return null;
        }
    }

    /** @param LogsQuery $query */
    public function readAroundDateTime(\DateTime $date_time, array $query): ReadResult {
        $line_location = $this->getLineLocationForDateTime($date_time);
        $line_limit = intval(self::$pageSize / 2);
        $time_limit = time() + 5;
        $lines_before = $this->readMatchingLinesBefore($line_location, $query, $line_limit, $time_limit);
        $line_limit = self::$pageSize - count($lines_before->lines) + 1;
        $time_limit = time() + 5;
        $lines_after = $this->readMatchingLinesAfter($line_location, $query, $line_limit, $time_limit);
        return new ReadResult([
            ...$lines_before->lines,
            '---',
            ...$lines_after->lines,
        ], $lines_before->previous, $lines_after->next);
    }

    /** @return LogFileIndex */
    protected function getOrCreateIndex(LogFileInterface $log_file): array {
        $index_path = $log_file->getIndexPath();
        $index = is_file($index_path) ? $this->readIndexFile($index_path) : null;
        if ($index !== null) {
            $version_matches = self::INDEX_FILE_VERSION === ($index['version'] ?? '1.0');
            $modified_matches = $log_file->modified() === $index['modified'];
            $is_cache_hit = $version_matches && $modified_matches;
            if ($is_cache_hit) {
                return $index;
            }
            $this->log()->debug("Obsolete existing index {$index_path}");
            // Do not unlink the stale index here: the replacement is written
            // atomically (temp file + rename), so leaving the old (valid gzip)
            // file in place avoids a window in which no index exists at all.
        }
        // cache miss
        $this->log()->debug("Create new index {$index_path}");
        $index = $this->indexFile($log_file);
        try {
            $this->writeIndexFile($index_path, $index);
        } catch (\Throwable $th) {
            $this->log()->warning("Failed to write index file {$index_path}");
        }
        return $index;
    }

    /** @return LogFileIndex */
    protected function indexFile(LogFileInterface $log_file): array {
        $index = [];
        $index['version'] = self::INDEX_FILE_VERSION;
        $index['modified'] = $log_file->modified();
        $index['start_date'] = null;
        $index['lines'] = [0];
        $fp = $log_file->open('r');
        $log_file->seek($fp, 0, SEEK_END);
        $file_size = $log_file->tell($fp);
        $log_file->seek($fp, 0, SEEK_SET);
        while (!$log_file->eof($fp)) {
            $line = $log_file->gets($fp);
            if ($index['start_date'] === null) {
                $truncated_line = substr($line ?? '', 0, $this->getDateMaxPosition());
                $date_time = $this->parseDateTimeOfLine($truncated_line);
                if ($date_time) {
                    $index['start_date'] = $date_time->format('Y-m-d H:i:s');
                }
            }
            $line_index = $log_file->tell($fp);
            if ($line_index !== $file_size) {
                $index['lines'][] = $line_index;
            }
        }
        fclose($fp);
        $index['lines'][] = $file_size;
        return $index;
    }

    /** @return ?LogFileIndex */
    protected function readIndexFile(string $index_path): ?array {
        // A partially-written or corrupt index (e.g. from a concurrent write, or a
        // file removed between the is_file() check and this read) must be treated as
        // a cache miss rather than emitting PHP warnings.
        set_error_handler(static fn (int $errno, string $errstr): bool => true);
        try {
            $contents = file_get_contents($index_path);
            $decoded = $contents === false ? false : gzdecode($contents);
        } finally {
            restore_error_handler();
        }
        if ($decoded === false) {
            return null;
        }
        $index = json_decode($decoded, true);
        if (!is_array($index)) {
            return null;
        }
        // @phpstan-ignore-next-line
        return $index;
    }

    /** @param LogFileIndex $content */
    protected function writeIndexFile(string $index_path, array $content): void {
        // Write to a unique temporary file in the same directory and then rename it
        // into place atomically. This prevents concurrent readers from observing a
        // partially-written (corrupt) index file.
        $temporary_path = "{$index_path}.tmp.".getmypid().'.'.bin2hex(random_bytes(8));
        file_put_contents($temporary_path, gzencode(json_encode($content) ?: '{}'));
        if (!rename($temporary_path, $index_path)) {
            @unlink($temporary_path);
            throw new \Exception("Failed to atomically replace index file {$index_path}");
        }
    }

    /** @param LogsQuery $query */
    protected function readMatchingLinesBefore(
        LineLocation $line_location,
        array $query,
        int $line_limit,
        float $time_limit,
    ): ReadResult {
        $log_file = $line_location->logFile;
        $file_index = $this->getOrCreateIndex($log_file);
        $revalidated_location = $this->revalidateLineLocation($line_location, $file_index, $query);
        if ($revalidated_location === null) {
            return new ReadResult([], null, null);
        }
        if ($revalidated_location !== $line_location) {
            // The stale page token was re-anchored; refresh the log file and index.
            $line_location = $revalidated_location;
            $log_file = $line_location->logFile;
            $file_index = $this->getOrCreateIndex($log_file);
        }
        $fp = $log_file->open('r');

        $continuation_location = clone $line_location;
        if ($continuation_location->lineNumber === -1) {
            // last line is empty
            $continuation_location->lineNumber = count($file_index['lines']) - 2;
        }
        if ($continuation_location->comparison <= 0) {
            $continuation_location->lineNumber--;
        }
        $matching_lines = [];
        while (count($matching_lines) < $line_limit && time() <= $time_limit) {
            if ($continuation_location->lineNumber >= 0) {
                $index = $file_index['lines'][$continuation_location->lineNumber];
                $log_file->seek($fp, $index);
                $line = $this->escapeSpecialChars($log_file->gets($fp));
                if ($this->isLineMatching($line, $query)) {
                    array_unshift($matching_lines, $line);
                }
                $continuation_location->lineNumber--;
            }
            $continuation_location->comparison = -1;
            if ($continuation_location->lineNumber < 0) {
                try {
                    $log_file_before = $this->getLogFileBefore($log_file);
                    $this->log()->debug("log_file_before {$log_file_before->getPath()}");
                    $prev_file_location = new LineLocation($log_file_before, -1, 1);
                    $new_line_limit = $line_limit - count($matching_lines);
                    $result = $this->readMatchingLinesBefore($prev_file_location, $query, $new_line_limit, $time_limit);
                    $matching_lines = [
                        ...$result->lines,
                        ...$matching_lines,
                    ];
                    $continuation_location = $result->previous;
                } catch (\Throwable $th) {
                    // Then, that's all we can do
                    $continuation_location = null;
                }
                break;
            }
        }

        $log_file->close($fp);
        return new ReadResult($matching_lines, $continuation_location, $line_location);
    }

    /** @param LogsQuery $query */
    protected function readMatchingLinesAfter(
        LineLocation $line_location,
        array $query,
        int $line_limit,
        float $time_limit,
    ): ReadResult {
        $log_file = $line_location->logFile;
        $file_index = $this->getOrCreateIndex($log_file);
        $revalidated_location = $this->revalidateLineLocation($line_location, $file_index, $query);
        if ($revalidated_location === null) {
            return new ReadResult([], null, null);
        }
        if ($revalidated_location !== $line_location) {
            $line_location = $revalidated_location;
            $log_file = $line_location->logFile;
            $file_index = $this->getOrCreateIndex($log_file);
        }
        $fp = $log_file->open('r');
        // last line is empty
        $number_of_lines = count($file_index['lines']) - 1;

        $continuation_location = clone $line_location;
        if ($continuation_location->lineNumber === -1) {
            // last line is empty
            $continuation_location->lineNumber = count($file_index['lines']) - 2;
        }
        if ($continuation_location->comparison > 0) {
            $continuation_location->lineNumber++;
        }
        $matching_lines = [];
        while (count($matching_lines) < $line_limit && time() <= $time_limit) {
            if ($continuation_location->lineNumber < $number_of_lines) {
                $index = $file_index['lines'][$continuation_location->lineNumber];
                $log_file->seek($fp, $index);
                $line = $this->escapeSpecialChars($log_file->gets($fp));
                if ($this->isLineMatching($line, $query)) {
                    array_push($matching_lines, $line);
                }
                $continuation_location->lineNumber++;
            }
            $continuation_location->comparison = 1;
            if ($continuation_location->lineNumber >= $number_of_lines) {
                try {
                    $log_file_after = $this->getLogFileAfter($log_file);
                    $this->log()->debug("log_file_after {$log_file_after->getPath()}");
                    $next_file_location = new LineLocation($log_file_after, 0, -1);
                    $new_line_limit = $line_limit - count($matching_lines);
                    $result = $this->readMatchingLinesAfter($next_file_location, $query, $new_line_limit, $time_limit);
                    $matching_lines = [
                        ...$matching_lines,
                        ...$result->lines,
                    ];
                    $continuation_location = $result->next;
                } catch (\Throwable $th) {
                    // Then, that's all we can do
                    $continuation_location = null;
                }
                break;
            }
        }

        $log_file->close($fp);
        return new ReadResult($matching_lines, $line_location, $continuation_location);
    }

    /** @param LogsQuery $query */
    protected function isLineMatching(string $line, array $query): bool {
        $min_log_level = $query['minLogLevel'] ?? null;
        if (!$this->isLineMatchingMinLogLevel($line, $min_log_level)) {
            return false;
        }
        $text_search = $query['textSearch'] ?? null;
        if (!$this->isLineMatchingTextSearch($line, $text_search)) {
            return false;
        }
        return true;
    }

    protected function isLineMatchingMinLogLevel(string $line, ?string $min_log_level): bool {
        if (!$min_log_level) {
            return true;
        }
        $log_levels = self::LOG_LEVELS;
        $level_pos = array_search($min_log_level, $log_levels);
        if ($level_pos === false) {
            return true;
        }
        $matching_log_levels = array_slice($log_levels, $level_pos);
        $log_levels_regex = implode('|', array_map(function ($log_level) {
            return '\.'.strtoupper($log_level);
        }, $matching_log_levels));
        return (bool) preg_match("/{$log_levels_regex}/", $line);
    }

    protected function isLineMatchingTextSearch(string $line, ?string $text_search): bool {
        if (!$text_search) {
            return true;
        }
        $esc_text_search = preg_quote($text_search, '/');
        return (bool) preg_match("/{$esc_text_search}/i", $line);
    }

    protected function escapeSpecialChars(?string $line): string {
        $line = iconv('UTF-8', "UTF-8//IGNORE", $line ?? '');
        $this->generalUtils()->checkNotBool($line, 'BaseLogsChannel::escapeSpecialChars iconv failed');
        return html_entity_decode(htmlspecialchars($line));
    }

    // Override this function, if you have a different date format.
    protected function parseDateTimeOfLine(string $line): ?\DateTime {
        $res = preg_match('/(\d{4}\-\d{2}\-\d{2})(T|\s+)(\d{2}\:\d{2}\:\d{2})/', $line, $matches);
        if (!$res) {
            return null;
        }
        try {
            return new \DateTime("{$matches[1]} {$matches[3]}");
        } catch (\Throwable $th) {
            return null;
        }
    }

    // Override this function, if you have a different date placement within the log line.
    protected function getDateMaxPosition(): int {
        return 22;
    }
}
