<?php

namespace Olz\Common\Utils;

use Ifsnop\Mysqldump\Mysqldump;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

class DevDataUtils {
    use WithUtilsTrait;

    protected const FIXTURES_DIR = __DIR__.'/../../../fixtures/';
    protected const TMP_DIR = __DIR__.'/../../../var/tmp/';

    /** @var array<string> */
    private array $enqueuedForTouch = [];

    /** DO NOT CALL THIS FUNCTION ON PROD! */
    public function fullResetDb(): void {
        if ($this->envUtils()->getAppEnv() === 'prod') {
            throw new \Exception("Are you fucking insane? You're on prod!");
        }
        // Overwrite database with dev content.
        $this->dropDbTables();
        $this->addDbStructure();
        $this->addDbContent();
        $this->migrateTo('latest');

        // Initialize the non-code data file system at $data_path
        $this->clearFiles();
        $this->addFiles();
    }

    /** DO NOT CALL THIS FUNCTION ON PROD! */
    public function resetDbStructure(): void {
        if ($this->envUtils()->getAppEnv() === 'prod') {
            throw new \Exception("Are you fucking insane? You're on prod!");
        }
        // Overwrite database with dev content.
        $this->dropDbTables();
        $this->addDbStructure();
        $this->addDbContent();
        $this->migrateTo('latest');

        // Initialize the non-code data file system at $data_path
        $this->addFiles();
    }

    /** DO NOT CALL THIS FUNCTION ON PROD! */
    public function resetDbContent(): void {
        if ($this->envUtils()->getAppEnv() === 'prod') {
            throw new \Exception("Are you fucking insane? You're on prod!");
        }
        $this->truncateDbTables();
        $this->addDbContent();
    }

    /** DO NOT CALL THIS FUNCTION ON PROD! */
    public function dropDbTables(): void {
        if ($this->envUtils()->getAppEnv() === 'prod') {
            throw new \Exception("Are you fucking insane? You're on prod!");
        }
        $db = $this->dbUtils()->getDb();

        // Remove all database tables.
        $beg = microtime(true);
        $result = $db->query("SHOW TABLES");
        assert(!is_bool($result));
        $table_names = [];
        while ($row = $result->fetch_array()) {
            $table_name = $row[0];
            $table_names[] = $table_name;
        }
        $db->query('SET foreign_key_checks = 0');
        foreach ($table_names as $table_name) {
            $sql = "DROP TABLE `{$table_name}`";
            $db->query($sql);
        }
        $db->query('SET foreign_key_checks = 1');
        $duration = round(microtime(true) - $beg, 3);
        $this->log()->debug("Dropping took {$duration}s");
    }

    /** DO NOT CALL THIS FUNCTION ON PROD! */
    public function truncateDbTables(): void {
        if ($this->envUtils()->getAppEnv() === 'prod') {
            throw new \Exception("Are you fucking insane? You're on prod!");
        }
        $db = $this->dbUtils()->getDb();

        // Remove all database tables.
        $beg = microtime(true);
        $result = $db->query("SHOW TABLES");
        assert(!is_bool($result));
        $table_names = [];
        while ($row = $result->fetch_array()) {
            $table_name = $row[0];
            $table_names[] = $table_name;
        }
        $db->query('SET foreign_key_checks = 0');
        foreach ($table_names as $table_name) {
            $sql = "TRUNCATE TABLE `{$table_name}`";
            $db->query($sql);
        }
        $db->query('SET foreign_key_checks = 1');
        $duration = round(microtime(true) - $beg, 3);
        $this->log()->debug("Truncating took {$duration}s");
    }

    /** DO NOT CALL THIS FUNCTION ON PROD! */
    public function addDbStructure(): void {
        if ($this->envUtils()->getAppEnv() === 'prod') {
            throw new \Exception("Are you fucking insane? You're on prod!");
        }
        $db = $this->dbUtils()->getDb();
        $dev_data_dir = self::FIXTURES_DIR.'db/';

        // Overwrite database structure with dev content.
        $beg = microtime(true);
        $sql_content = file_get_contents("{$dev_data_dir}structure.sql") ?: '';
        if ($db->multi_query($sql_content)) {
            while ($db->next_result()) {
                $result = $db->store_result();
                if ($result) {
                    $result->free();
                }
            }
        }
        $duration = round(microtime(true) - $beg, 3);
        $this->log()->debug("Adding structure took {$duration}s");
    }

    /** DO NOT CALL THIS FUNCTION ON PROD! */
    public function addDbContent(): void {
        if ($this->envUtils()->getAppEnv() === 'prod') {
            throw new \Exception("Are you fucking insane? You're on prod!");
        }
        $db = $this->dbUtils()->getDb();
        $dev_data_dir = self::FIXTURES_DIR.'db/';

        // Insert dev content into database.
        $beg = microtime(true);
        $db->query('SET foreign_key_checks = 0');
        $sql_content = file_get_contents("{$dev_data_dir}content.sql") ?: '';
        if ($db->multi_query($sql_content)) {
            while ($db->next_result()) {
                $result = $db->store_result();
                if ($result) {
                    $result->free();
                }
            }
        }
        $db->query('SET foreign_key_checks = 1');
        $duration = round(microtime(true) - $beg, 3);
        $this->log()->debug("Adding content took {$duration}s");
    }

    public function getCurrentMigration(): ?string {
        $input = new ArrayInput(['--no-interaction' => true]);
        $input->setInteractive(false);
        $output = new BufferedOutput();
        $this->symfonyUtils()->callCommand(
            'doctrine:migrations:current',
            $input,
            $output
        );
        $is_match = preg_match('/^\s*([a-zA-Z0-9\\\]+)(\s|$)/', $output->fetch(), $matches);
        return $is_match ? $matches[1] : null;
    }

    public function generateMigration(): string {
        $input = new ArrayInput([
            '--no-interaction' => true,
        ]);
        $input->setInteractive(false);
        $output = new BufferedOutput();
        $this->symfonyUtils()->callCommand(
            'doctrine:migrations:diff',
            $input,
            $output
        );
        return $output->fetch();
    }

    public function migrateTo(string $version = 'latest'): string {
        $input = new ArrayInput([
            'version' => $version,
            '--no-interaction' => true,
        ]);
        $input->setInteractive(false);
        $output = new BufferedOutput();
        $this->symfonyUtils()->callCommand(
            'doctrine:migrations:migrate',
            $input,
            $output
        );
        return $output->fetch();
    }

    /**
     * Writes an encrypted, self-contained database backup to the given file.
     * The file can be decrypted with tools/decrypt_backup/decrypt_backup.php.
     */
    public function writeDbBackup(string $key, string $file_path): void {
        if (!$key || strlen($key) < 10) {
            throw new \Exception("No valid key");
        }

        $tmp_dir = $this->tmpdir();
        $plain_path = "{$tmp_dir}backup.plain.sql";
        $plain_fp = fopen($plain_path, 'w+');
        assert((bool) $plain_fp);

        $structure_path = $this->getDbStructureSqlFile();
        $structure_fp = fopen($structure_path, 'r');
        assert((bool) $structure_fp);
        while ($chunk = fread($structure_fp, 1024)) {
            fwrite($plain_fp, $chunk);
        }
        fclose($structure_fp);

        fwrite($plain_fp, "\n\n----------\n\n\n");

        $content_path = $this->getDbContentSqlFile();
        $content_fp = fopen($content_path, 'r');
        assert((bool) $content_fp);
        while ($chunk = fread($content_fp, 1024)) {
            fwrite($plain_fp, $chunk);
        }
        fclose($content_fp);

        fclose($plain_fp);
        unlink($structure_path);
        unlink($content_path);

        $cipher_path = "{$tmp_dir}backup.cipher.sql";
        $cipher_fp = fopen($cipher_path, 'w+');
        assert((bool) $cipher_fp);
        $algo = 'aes-256-gcm';
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($algo) ?: 0);
        fwrite($cipher_fp, openssl_encrypt(file_get_contents($plain_path) ?: '', $algo, $key, OPENSSL_RAW_DATA, $iv, $tag) ?: '');
        fclose($cipher_fp);
        unlink($plain_path);

        $file_fp = fopen($file_path, 'w+');
        assert((bool) $file_fp);
        fwrite($file_fp, json_encode([
            'algo' => $algo,
            'iv' => base64_encode($iv),
            'tag' => base64_encode($tag),
        ]) ?: '{}');
        fwrite($file_fp, "\n\n");
        $cipher_fp = fopen($cipher_path, 'r');
        assert((bool) $cipher_fp);
        while (!feof($cipher_fp)) {
            $chunk = fread($cipher_fp, 57 * 143);
            $encoded = base64_encode($chunk ?: '');
            $splitted = chunk_split($encoded, 76, "\r\n");
            fwrite($file_fp, $splitted);
        }
        fclose($cipher_fp);
        fclose($file_fp);
        unlink($cipher_path);
    }

    public function dumpDb(): void {
        $dev_data_dir = self::FIXTURES_DIR.'db/';

        $sql_structure = $this->getDbStructureSql();
        $sql_content = $this->getDbContentSql();
        $sql_structure_path = "{$dev_data_dir}structure.sql";
        $sql_content_path = "{$dev_data_dir}content.sql";
        file_put_contents($sql_structure_path, $sql_structure);
        file_put_contents($sql_content_path, $sql_content);
    }

    public function getDbStructureSql(): string {
        $path = $this->getDbStructureSqlFile();
        $content = file_get_contents($path) ?: '';
        unlink($path);
        return $content;
    }

    public function getDbStructureSqlFile(): string {
        $tmp_dir = $this->tmpdir();
        $env_utils = $this->envUtils();

        $path_tmp = "{$tmp_dir}structure_tmp.sql";
        $mysql_server = $env_utils->getMysqlServer();
        $mysql_schema = $env_utils->getMysqlSchema();
        $dump = new Mysqldump(
            "mysql:host={$mysql_server};dbname={$mysql_schema}",
            $env_utils->getMysqlUsername(),
            $env_utils->getMysqlPassword(),
            [
                'skip-comments' => true,
                'no-data' => true,
                // Otherwise causes noisy diffs in fixtures/db/structure.sql for ignored tables.
                'reset-auto-increment' => true,
                // This is the only way to exclude all views:
                'include-views' => [''], // include only a view which does not exist.
            ],
        );
        $dump->start($path_tmp);

        $path = "{$tmp_dir}structure.sql";
        $fp = fopen($path, 'w+');
        assert((bool) $fp);

        $current_migration = $this->getCurrentMigration();
        fwrite(
            $fp,
            "-- Die Struktur der Datenbank der Webseite der OL Zimmerberg\n"
            ."-- MIGRATION: {$current_migration}\n"
            ."\n"
        );
        $fp_tmp = fopen($path_tmp, 'r');
        assert((bool) $fp_tmp);
        while ($chunk = fread($fp_tmp, 1024)) {
            fwrite($fp, $chunk);
        }
        fclose($fp_tmp);
        fclose($fp);
        unlink($path_tmp);

        return $path;
    }

    public function getDbContentSql(): string {
        $path = $this->getDbContentSqlFile();
        $content = file_get_contents($path) ?: '';
        unlink($path);
        return $content;
    }

    public function getDbContentSqlFile(): string {
        $ignored_tables = [
            'counter' => true,
            'auth_requests' => true,
            'messenger_messages' => true,
            'sessions' => true,
        ];
        $batch_size = 100;

        $tmp_dir = $this->tmpdir();
        $db = $this->dbUtils()->getDb();
        $current_migration = $this->getCurrentMigration();

        $path = "{$tmp_dir}content.sql";
        $fp = fopen($path, 'w+');
        assert((bool) $fp);

        fwrite(
            $fp,
            "-- Der Test-Inhalt der Datenbank der Webseite der OL Zimmerberg\n"
            ."-- MIGRATION: {$current_migration}\n"
            ."\n"
            ."SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n"
            ."SET AUTOCOMMIT = 0;\n"
            ."START TRANSACTION;\n"
            ."SET time_zone = \"+00:00\";\n"
        );

        $res_tables = $db->query('SHOW TABLES');
        assert(!is_bool($res_tables));
        while ($row_tables = $res_tables->fetch_row()) {
            $table_name = $row_tables[0];
            fwrite($fp, "\n");
            fwrite($fp, "-- Table {$table_name}\n");
            if ($ignored_tables[$table_name] ?? false) {
                fwrite($fp, "-- ({$table_name} omitted)\n");
                continue;
            }
            $offset = 0;
            while (true) {
                $res_contents = $db->query("SELECT * FROM `{$table_name}` LIMIT {$offset},{$batch_size}");
                assert(!is_bool($res_contents));
                if ($res_contents->num_rows === 0) {
                    unset($res_contents);
                    gc_collect_cycles();
                    break;
                }
                fwrite($fp, "INSERT INTO {$table_name}\n");
                $content_fields = $res_contents->fetch_fields();
                $field_names = [];
                foreach ($content_fields as $field) {
                    $field_names[] = $field->name;
                }
                $field_names_sql = implode('`, `', $field_names);
                fwrite($fp, "    (`{$field_names_sql}`)\n");
                fwrite($fp, "VALUES\n");
                $first = true;
                while ($row_contents = $res_contents->fetch_assoc()) {
                    if ($first) {
                        $first = false;
                    } else {
                        fwrite($fp, ",\n");
                    }
                    $field_values = [];
                    foreach ($field_names as $name) {
                        $content = $row_contents[$name] ?? null;
                        if ($content === null) {
                            $field_values[] = 'NULL';
                        } else {
                            $sane_content = $db->escape_string("{$content}");
                            $field_values[] = "'{$sane_content}'";
                        }
                    }
                    $field_values_sql = implode(', ', $field_values);
                    fwrite($fp, "    ({$field_values_sql})");
                }
                fwrite($fp, ";\n");
                $offset += $batch_size;
                unset($res_contents);
                gc_collect_cycles();
            }
        }
        fwrite($fp, "\n");
        fwrite($fp, "COMMIT;\n");
        fclose($fp);
        return $path;
    }

    /** DO NOT CALL THIS FUNCTION ON PROD! */
    public function clearFiles(): void {
        if ($this->envUtils()->getAppEnv() === 'prod') {
            throw new \Exception("Are you fucking insane? You're on prod!");
        }
        $data_path = $this->envUtils()->getDataPath();
        $general_utils = $this->generalUtils();

        // Remove existing data.
        $general_utils->removeRecursive("{$data_path}downloads");
        $general_utils->removeRecursive("{$data_path}files");
        $general_utils->removeRecursive("{$data_path}img");
        $general_utils->removeRecursive("{$data_path}movies");
        $general_utils->removeRecursive("{$data_path}olz_mitglieder");
        $general_utils->removeRecursive("{$data_path}OLZimmerbergAblage");
        $general_utils->removeRecursive("{$data_path}panini_data");
        $general_utils->removeRecursive("{$data_path}pdf");
        $general_utils->removeRecursive("{$data_path}results");
        $general_utils->removeRecursive("{$data_path}temp");
    }

    /** DO NOT CALL THIS FUNCTION ON PROD! */
    public function addFiles(): void {
        if ($this->envUtils()->getAppEnv() === 'prod') {
            throw new \Exception("Are you fucking insane? You're on prod!");
        }
        $private_path = $this->envUtils()->getPrivatePath();
        $data_path = $this->envUtils()->getDataPath();

        $sample_path = self::FIXTURES_DIR.'sample-data/';

        $this->enqueuedForTouch = [];

        // Build downloads/
        $this->mkdir("{$data_path}downloads");

        // Build files/
        $this->mkdir("{$data_path}files");
        $this->mkdir("{$data_path}files/downloads");
        $this->mkdir("{$data_path}files/downloads/1");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/downloads/1/MIGRATED0000000000010001.pdf");
        $this->mkdir("{$data_path}files/downloads/3");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/downloads/3/XV4x94BJaf2JCPWvB8DDqTyt.pdf");

        $this->mkdir("{$data_path}files/news");
        $this->mkdir("{$data_path}files/news/3");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/news/3/MIGRATED0000000000030001.pdf");
        $this->mkdir("{$data_path}files/news/4");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/news/4/xMpu3ExjfBKa8Cp35bcmsDgq.pdf");
        $this->mkdir("{$data_path}files/news/10");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/news/10/gAQa_kYXqXTP1_DKKU1s1pGr.csv");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/news/10/8kCalo9sQtu2mrgrmMjoGLUW.pdf");
        $this->mkdir("{$data_path}files/news/6403");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/news/6403/MIGRATED0000000064030001.pdf");

        $this->mkdir("{$data_path}files/questions");
        $this->mkdir("{$data_path}files/questions/1");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/questions/1/4a7J72vVQFrqkboyD358S4cf.pdf");

        $this->mkdir("{$data_path}files/roles");
        $this->mkdir("{$data_path}files/roles/5");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/roles/5/c44s3s8QjwZd2WYTEVg3iW9k.pdf");

        $this->mkdir("{$data_path}files/snippets");
        $this->mkdir("{$data_path}files/snippets/24");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/snippets/24/AXfZYP3eyLKTWJmfBRGTua7H.pdf");

        $this->mkdir("{$data_path}files/termine");
        $this->mkdir("{$data_path}files/termine/2");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/termine/2/MIGRATED0000000000020001.pdf");
        $this->mkdir("{$data_path}files/termine/5");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/termine/5/MIGRATED0000000000050001.pdf");
        $this->mkdir("{$data_path}files/termine/7");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/termine/7/Kzt5p5g6cjM5k9CXdVaSsGFx.pdf");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/termine/7/p4d8NzGMiQXuGEfnAHVbbkwc.pdf");

        $this->mkdir("{$data_path}files/termin_labels");
        $this->mkdir("{$data_path}files/termin_labels/3");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/termin_labels/3/6f6novQPv2fjHGzzguXE6nzi.pdf");
        $this->mkdir("{$data_path}files/termin_labels/4");
        $this->copy("{$sample_path}sample-icon_20.svg", "{$data_path}files/termin_labels/4/EM8hA6vye74doeon2RWzZyRf.svg");

        $this->mkdir("{$data_path}files/termin_locations");
        $this->mkdir("{$data_path}files/termin_locations/3");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/termin_locations/3/3aF9qLbM7wXkS2vNcR8pYtGd.pdf");

        $this->mkdir("{$data_path}files/termin_templates");
        $this->mkdir("{$data_path}files/termin_templates/2");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}files/termin_templates/2/qjhUey6Lc6svXsmUcSaguWkJ.pdf");

        // Build img/
        $this->mkdir("{$data_path}img");
        $this->mkdir("{$data_path}img/weekly_picture");
        $this->mkdir("{$data_path}img/weekly_picture/1");
        $this->mkdir("{$data_path}img/weekly_picture/1/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/weekly_picture/1/img/ed48ksmyjVgRsaKXUXmmcbRN.jpg", 800, 600);
        $this->mkdir("{$data_path}img/weekly_picture/2");
        $this->mkdir("{$data_path}img/weekly_picture/2/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/weekly_picture/2/img/C8k84ncvWyVptk6kjtMJxTUu.jpg", 800, 600);
        $this->mkdir("{$data_path}img/fuer_einsteiger");
        $this->mkdir("{$data_path}img/fuer_einsteiger/img");
        $this->mkdir("{$data_path}img/fuer_einsteiger/thumb");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/orientierungslauf_001.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/orientierungslauf_002.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/orientierungslauf_003.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/orientierungslauf_004.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/was_ist_ol_001.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ol_zimmerberg_001.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ol_zimmerberg_002.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ol_zimmerberg_003.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ol_zimmerberg_004.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ol_zimmerberg_005.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ol_zimmerberg_006.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ol_zimmerberg_007.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ol_zimmerberg_008.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ol_zimmerberg_009.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ol_zimmerberg_010.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ol_zimmerberg_011.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ol_zimmerberg_012.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ol_zimmerberg_013.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ol_zimmerberg_014.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ol_zimmerberg_015.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ol_zimmerberg_016.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/wie_anfangen_001.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/wie_anfangen_002.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/wie_anfangen_003.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/wie_anfangen_004.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/trainings_001.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/trainings_002.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/trainings_003.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/trainings_004.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/trainings_005.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/trainings_006.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/trainings_007.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/trainings_008.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/trainings_009.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/trainings_010.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/trainings_011.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/trainings_012.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/trainings_013.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/trainings_014.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/trainings_015.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/trainings_016.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/pack_die_chance_001.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ansprechperson_001.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ansprechperson_002.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ansprechperson_003.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/fuer_einsteiger/img/ansprechperson_004.jpg", 800, 600);

        // Generate thumbs
        if (function_exists('shell_exec')) {
            $thumbize_src = __DIR__."/../../../tools/fuer_einsteiger/thumbize.sh";
            $thumbize_dest = "{$data_path}img/fuer_einsteiger/thumbize.sh";
            if (is_file($thumbize_dest)) {
                unlink($thumbize_dest);
            }
            $this->copy($thumbize_src, $thumbize_dest);
            $pwd = getcwd();
            chdir("{$data_path}img/fuer_einsteiger");
            shell_exec("sh ./thumbize.sh");
            if ($pwd) {
                chdir($pwd);
            }
        }

        $this->mkdir("{$data_path}img/karten");
        $this->mkdir("{$data_path}img/karten/1");
        $this->mkdir("{$data_path}img/karten/1/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/karten/1/img/MIGRATED0000000000010001.jpg", 800, 600);
        $this->mkdir("{$data_path}img/karten/3");
        $this->mkdir("{$data_path}img/karten/3/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/karten/3/img/6R3bpgwcCU3SfUF8vCpepzRJ.jpg", 800, 600);

        $this->mkdir("{$data_path}img/news");
        $this->mkdir("{$data_path}img/news/3");
        $this->mkdir("{$data_path}img/news/3/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/3/img/MIGRATED0000000000030001.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/3/img/MIGRATED0000000000030002.jpg", 800, 600);
        $this->mkdir("{$data_path}img/news/4");
        $this->mkdir("{$data_path}img/news/4/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/4/img/xkbGJQgO5LFXpTSz2dCnvJzu.jpg", 800, 600);
        $this->mkdir("{$data_path}img/news/6");
        $this->mkdir("{$data_path}img/news/6/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/6/img/eGbiJQgOyLF5p6S92kC3vTzE.jpg", 600, 800);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/6/img/Frw83uTOyLF5p6S92kC7zpEW.jpg", 800, 600);
        $this->mkdir("{$data_path}img/news/7");
        $this->mkdir("{$data_path}img/news/7/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/7/img/aRJIflbxtkF5p6S92k470912.jpg", 800, 600);
        $this->mkdir("{$data_path}img/news/8");
        $this->mkdir("{$data_path}img/news/8/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/8/img/9GjbtlsSu96AWZ-oH0rHjxup.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/8/img/zUXE3aKfbK3edmqS35FhaF8g.jpg", 800, 600);
        $this->mkdir("{$data_path}img/news/10");
        $this->mkdir("{$data_path}img/news/10/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/10/img/DvDB8QkHcGuxQ4lAFwyvHnVd.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/10/img/OOVJIqrWlitR_iTZuIIhztKC.jpg", 800, 600);
        $this->mkdir("{$data_path}img/news/1201");
        $this->mkdir("{$data_path}img/news/1201/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/1201/img/MIGRATED0000000012010001.jpg", 800, 600);
        $this->mkdir("{$data_path}img/news/1202");
        $this->mkdir("{$data_path}img/news/1202/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/1202/img/MIGRATED0000000012020001.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/1202/img/MIGRATED0000000012020002.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/1202/img/MIGRATED0000000012020003.jpg", 600, 800);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/1202/img/MIGRATED0000000012020004.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/1202/img/MIGRATED0000000012020005.jpg", 800, 300);
        $this->mkdir("{$data_path}img/news/1203");
        $this->mkdir("{$data_path}img/news/1203/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/1203/img/MIGRATED0000000012030001.jpg", 800, 600);
        $this->mkdir("{$data_path}img/news/1203/thumb");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/1203/thumb/MIGRATED0000000012030001.jpg\$128.jpg", 128, 96);
        $this->mkdir("{$data_path}img/news/1206");
        $this->mkdir("{$data_path}img/news/1206/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/1206/img/MIGRATED0000000012060001.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/1206/img/MIGRATED0000000012060002.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/1206/img/MIGRATED0000000012060003.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/1206/img/MIGRATED0000000012060004.jpg", 800, 600);
        $this->mkdir("{$data_path}img/news/1206/thumb");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/1206/thumb/MIGRATED0000000012060001.jpg\$128.jpg", 128, 96);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/1206/thumb/MIGRATED0000000012060002.jpg\$128.jpg", 128, 96);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/1206/thumb/MIGRATED0000000012060003.jpg\$128.jpg", 128, 96);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/1206/thumb/MIGRATED0000000012060004.jpg\$128.jpg", 128, 96);
        $this->mkdir("{$data_path}img/news/6401");
        $this->mkdir("{$data_path}img/news/6401/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/6401/img/MIGRATED0000000064010001.jpg", 800, 600);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/6401/img/MIGRATED0000000064010002.jpg", 800, 600);
        $this->mkdir("{$data_path}img/news/6403");
        $this->mkdir("{$data_path}img/news/6403/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/news/6403/img/MIGRATED0000000064030001.jpg", 800, 600);

        $this->mkdir("{$data_path}img/questions");
        $this->mkdir("{$data_path}img/questions/1");
        $this->mkdir("{$data_path}img/questions/1/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/questions/1/img/bKfDuE4hocQhbw9FGMD7WCW3.jpg", 800, 600);

        $this->mkdir("{$data_path}img/roles");
        $this->mkdir("{$data_path}img/roles/5");
        $this->mkdir("{$data_path}img/roles/5/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/roles/5/img/ZntVatFCHj3h8KZh7LyiB9x5.jpg", 800, 600);

        $this->mkdir("{$data_path}img/snippets");
        $this->mkdir("{$data_path}img/snippets/14");
        $this->mkdir("{$data_path}img/snippets/14/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/snippets/14/img/myjGV7ADStN8rITm5OSy9c48.jpg", 800, 800);
        $this->mkdir("{$data_path}img/snippets/24");
        $this->mkdir("{$data_path}img/snippets/24/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/snippets/24/img/oCGvpb96V6bZNLoQNe8djJgw.jpg", 800, 600);

        $this->mkdir("{$data_path}img/termine");
        $this->mkdir("{$data_path}img/termine/5");
        $this->mkdir("{$data_path}img/termine/5/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/termine/5/img/Ffpi3PK5wBjKfN4etpvGK3ti.jpg", 800, 600);
        $this->mkdir("{$data_path}img/termine/10");
        $this->mkdir("{$data_path}img/termine/10/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/termine/10/img/659gCbqzigX8D37XgWMbedB3.jpg", 800, 600);
        $this->mkdir("{$data_path}img/termine/13");
        $this->mkdir("{$data_path}img/termine/13/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/termine/13/img/8EKYh2n8DZWShYMWo9ZRnor5.jpg", 800, 600);

        $this->mkdir("{$data_path}img/termin_labels");
        $this->mkdir("{$data_path}img/termin_labels/3");
        $this->mkdir("{$data_path}img/termin_labels/3/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/termin_labels/3/img/QQ8ZApZjsNSBM2wKrkRQxXZG.jpg", 800, 600);

        $this->mkdir("{$data_path}img/termin_locations");
        $this->mkdir("{$data_path}img/termin_locations/1");
        $this->mkdir("{$data_path}img/termin_locations/1/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/termin_locations/1/img/2ZiW6T9biPNjEERzj5xjLRDz.jpg", 800, 600);
        $this->mkdir("{$data_path}img/termin_locations/3");
        $this->mkdir("{$data_path}img/termin_locations/3/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/termin_locations/3/img/7HdE5kTqX2ZvN8RfQbC4lJmW.jpg", 800, 600);

        $this->mkdir("{$data_path}img/termin_templates");
        $this->mkdir("{$data_path}img/termin_templates/2");
        $this->mkdir("{$data_path}img/termin_templates/2/img");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/termin_templates/2/img/bv3KeYVKDJNg3MTyjhSQsDRx.jpg", 800, 600);

        $this->mkdir("{$data_path}img/users");
        $this->mkdir("{$data_path}img/users/1");
        $this->mkdir("{$data_path}img/users/1/img");
        $this->mkdir("{$data_path}img/users/1/thumb");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/users/1/img/8sVwnV3aAEtQUUxmQYFmojMs.jpg", 300, 300);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/users/1/thumb/8sVwnV3aAEtQUUxmQYFmojMs.jpg\$256.jpg", 256, 256);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/users/1/thumb/8sVwnV3aAEtQUUxmQYFmojMs.jpg\$128.jpg", 128, 128);
        $this->mkdir("{$data_path}img/users/3");
        $this->mkdir("{$data_path}img/users/3/img");
        $this->mkdir("{$data_path}img/users/3/thumb");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/users/3/img/oyLeyPTaCfmadcm5ShEJ236e.jpg", 150, 150);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "img/users/3/thumb/oyLeyPTaCfmadcm5ShEJ236e.jpg\$128.jpg", 128, 128);

        // Build movies/
        $this->mkdir("{$data_path}movies");

        // Build olz_mitglieder/
        $this->mkdir("{$data_path}olz_mitglieder");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "olz_mitglieder/max_muster.jpg", 84, 120);

        // Build OLZimmerbergAblage/
        $this->mkdir("{$data_path}OLZimmerbergAblage");
        $dokumente_path = "{$data_path}OLZimmerbergAblage/OLZ Dokumente";
        $this->mkdir("{$dokumente_path}");
        $this->mkdir("{$dokumente_path}/vorstand");
        $this->copy("{$sample_path}sample-document.pdf", "{$dokumente_path}/vorstand/mitgliederliste.pdf");
        $this->mkdir("{$dokumente_path}/vorstand/protokolle");
        $this->copy("{$sample_path}sample-document.pdf", "{$dokumente_path}/vorstand/protokolle/protokoll.pdf");
        $this->mkdir("{$dokumente_path}/karten");
        $this->copy("{$sample_path}sample-document.pdf", "{$dokumente_path}/karten/uebersicht.pdf");
        $this->mkdir("{$dokumente_path}/karten/wald");
        $this->copy("{$sample_path}sample-document.pdf", "{$dokumente_path}/karten/wald/buchstabenwald.pdf");

        // Build panini_data/
        $this->mkdir("{$data_path}panini_data");
        $this->mkdir("{$data_path}panini_data/cache");
        $this->mkdir("{$data_path}panini_data/fonts");
        $this->mkdir("{$data_path}panini_data/fonts/OpenSans");
        $this->copy("{$sample_path}sample-font.ttf", "{$data_path}panini_data/fonts/OpenSans/OpenSans-SemiBold.ttf");
        $this->copy("{$sample_path}sample-font.php", "{$data_path}panini_data/fonts/OpenSans/OpenSans-SemiBold.php");
        $this->copy("{$sample_path}sample-font.z", "{$data_path}panini_data/fonts/OpenSans/OpenSans-SemiBold.z");
        $this->mkdir("{$data_path}panini_data/masks");
        $this->mkimg("{$sample_path}sample-mask.png", $data_path, "panini_data/masks/topP_1517x2091.png", 1517, 2091);
        $this->mkimg("{$sample_path}sample-mask.png", $data_path, "panini_data/masks/bottomP_1517x2091.png", 1517, 2091);
        $this->mkimg("{$sample_path}sample-mask.png", $data_path, "panini_data/masks/associationP_1517x2091.png", 1517, 2091);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "panini_data/masks/associationStencilP_1517x2091.png", 1517, 2091);
        $this->mkimg("{$sample_path}sample-mask.png", $data_path, "panini_data/masks/topP_1594x2303.png", 1594, 2303);
        $this->mkimg("{$sample_path}sample-mask.png", $data_path, "panini_data/masks/topL_2303x1594.png", 2303, 1594);
        $this->mkimg("{$sample_path}sample-mask.png", $data_path, "panini_data/masks/bottomP_1594x2303.png", 1594, 2303);
        $this->mkimg("{$sample_path}sample-mask.png", $data_path, "panini_data/masks/bottomL_2303x1594.png", 2303, 1594);
        $this->mkimg("{$sample_path}sample-mask.png", $data_path, "panini_data/masks/associationP_1594x2303.png", 1594, 2303);
        $this->mkimg("{$sample_path}sample-mask.png", $data_path, "panini_data/masks/associationL_2303x1594.png", 2303, 1594);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "panini_data/masks/associationStencilP_1594x2303.png", 1594, 2303);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "panini_data/masks/associationStencilL_2303x1594.png", 2303, 1594);
        $this->mkdir("{$data_path}panini_data/wappen");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "panini_data/wappen/thalwil.jpg", 100, 100);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "panini_data/wappen/other.jpg", 100, 100);
        $this->mkdir("{$data_path}panini_data/portraits");
        $this->mkdir("{$data_path}panini_data/portraits/1001");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "panini_data/portraits/1001/vptD8fzvXIhv_6X32Zkw2s5s.jpg", 800, 600);
        $this->mkdir("{$data_path}panini_data/portraits/1002");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "panini_data/portraits/1002/LkGdXukqgYEdnWpuFHfrJkr7.jpg", 800, 600);
        $this->mkdir("{$data_path}panini_data/other");
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "panini_data/other/portrait.jpg", 600, 800);
        $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "panini_data/other/landscape.jpg", 800, 600);
        for ($i = 1003; $i <= 1012; $i++) {
            $this->mkdir("{$data_path}panini_data/portraits/{$i}");
            $this->mkimg("{$sample_path}sample-picture.jpg", $data_path, "panini_data/portraits/{$i}/LkGdXukqgYEdnWpuFHfrJkr7.jpg", 800, 600);
        }

        // Build pdf/
        $this->mkdir("{$data_path}pdf");
        $this->copy("{$sample_path}sample-document.pdf", "{$data_path}pdf/trainingsprogramm.pdf");

        // Build results/
        $this->mkdir("{$data_path}results");
        $this->copy("{$sample_path}sample-results.xml", "{$data_path}results/results.xml");
        $this->copy("{$sample_path}sample-results.xml", "{$data_path}results/2020-termine-7.xml");

        // Build temp/
        $this->mkdir("{$data_path}temp");

        // Build logs/
        $this->mkdir("{$private_path}logs");
        $this->mklog("{$private_path}logs/merged-2020-08-13.log", "2020-08-13");
        $this->mklog("{$private_path}logs/merged-2020-08-14.log", "2020-08-14");
        $this->mklog("{$private_path}logs/merged-2020-08-15.log", "2020-08-15");
        $this->mkdir("{$private_path}logs/server");
        $this->mklog("{$private_path}logs/server/access_ssl_log", "2020-08-15");
        $this->mklog("{$private_path}logs/server/access_ssl_log.processed", "2020-08-14");
        $this->mklog("{$private_path}logs/server/access_ssl_log.processed.1", "2020-08-13");
        $this->mklog("{$private_path}logs/server/access_ssl_log.processed.2", "2020-08-12");

        // Build sessions
        $this->mkdir("{$private_path}sessions");

        $this->touchEnqueued(1584118800);
    }

    protected function tmpdir(): string {
        $tmp_dir = self::TMP_DIR;
        if (!is_dir($tmp_dir)) {
            mkdir($tmp_dir, 0o777, true);
        }
        return $tmp_dir;
    }

    protected function mkdir(string $path, int $mode = 0o777, bool $recursive = false): void {
        if (!is_dir($path)) {
            mkdir($path, $mode, $recursive);
        }
        $this->enqueueForTouch($path);
    }

    protected function copy(string $source, string $dest): void {
        if (!is_file($dest)) {
            copy($source, $dest);
        }
        $this->enqueueForTouch($dest);
    }

    /**
     * @param int<1, max> $width
     * @param int<1, max> $height
     */
    protected function mkimg(
        string $source_path,
        string $data_path,
        string $destination_relative_path,
        int $width,
        int $height,
    ): void {
        $destination_path = "{$data_path}{$destination_relative_path}";
        if (is_file($destination_path)) {
            return;
        }
        $tmp_dir = $this->tmpdir();
        $flat_destination_relative_path = str_replace('/', '___', $destination_relative_path);
        $extension_pos = strrpos($flat_destination_relative_path, '.') ?: 0;
        $ident = substr($flat_destination_relative_path, 0, $extension_pos);
        $extension = substr($flat_destination_relative_path, $extension_pos);
        $tmp_basename = "{$ident}___{$width}x{$height}{$extension}";
        $tmp_path = "{$tmp_dir}{$tmp_basename}";
        if (!is_file($tmp_path)) {
            $info = getimagesize($source_path);
            $source_width = $info[0] ?? 0;
            $source_height = $info[1] ?? 0;
            $image_type = $info[2] ?? 0;
            $source = null;
            if ($image_type === 2) {
                $source = imagecreatefromjpeg($source_path);
            } elseif ($image_type === 3) {
                $source = imagecreatefrompng($source_path);
            }
            if (!$source) {
                throw new \Exception("mkimg: Image must be JPEG or PNG, was: {$image_type}");
            }
            $destination = imagecreatetruecolor($width, $height);
            imagealphablending($destination, false);
            imagesavealpha($destination, true);
            imagecopyresampled(
                $destination,
                $source,
                0,
                0,
                0,
                0,
                $width,
                $height,
                $source_width,
                $source_height,
            );
            $red = imagecolorallocate($destination, 255, 0, 0);
            assert($red !== false);
            $hash = intval(substr(md5($destination_relative_path), 0, 1), 16);
            $x = floor($hash / 4) * $width / 4;
            $y = floor($hash % 4) * $height / 4;
            imagefilledrectangle(
                $destination,
                intval(round($x)),
                intval(round($y)),
                intval(round($x + $width / 4)),
                intval(round($y + $height / 4)),
                $red
            );
            if (preg_match('/\.jpg$/', $destination_relative_path)) {
                imagejpeg($destination, $tmp_path, 90);
            } else {
                imagepng($destination, $tmp_path);
            }
        }
        $this->copy($tmp_path, $destination_path);
    }

    protected function mklog(string $file_path, string $iso_date): void {
        $log_levels = [
            'DEBUG',
            'INFO',
            'NOTICE',
            'WARNING',
            'ERROR',
            'CRITICAL',
            'ALERT',
            'EMERGENCY',
        ];
        $num_log_levels = count($log_levels);
        $fp = fopen($file_path, 'w+');
        assert($fp !== false);
        $long_line = 'Wow,';
        for ($i = 0; $i < 1000; $i++) {
            $long_line .= ' so much content';
        }
        for ($i = 0; $i < 1440; $i++) {
            $time = str_pad(strval(floor($i / 60)), 2, '0', STR_PAD_LEFT).':'.
                str_pad(strval(floor($i % 60)), 2, '0', STR_PAD_LEFT).':'.
                str_pad(strval(random_int(0, 59)), 2, '0', STR_PAD_LEFT).'.'.
                str_pad(strval(random_int(0, 999999)), 6, '0', STR_PAD_LEFT);
            $level = $log_levels[$i % $num_log_levels];
            $fill_up = ($i % ($num_log_levels + 1)) === 0 ? $long_line : '';
            $line = "[{$iso_date}T{$time}+01:00] Command:ProcessEmail.{$level}: Something happened... {$fill_up} [] []\n";
            fwrite($fp, $line);
        }
        fclose($fp);
    }

    protected function enqueueForTouch(string $path): void {
        $this->enqueuedForTouch[] = $path;
    }

    protected function touchEnqueued(?int $timestamp): void {
        foreach ($this->enqueuedForTouch as $path) {
            touch($path, $timestamp, $timestamp);
        }
    }
}
