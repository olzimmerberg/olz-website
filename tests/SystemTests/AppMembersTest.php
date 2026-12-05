<?php

declare(strict_types=1);

namespace Olz\Tests\SystemTests;

use Olz\Tests\SystemTests\Common\OnlyInModes;
use Olz\Tests\SystemTests\Common\SystemTestCase;

/**
 * @internal
 *
 * @coversNothing
 */
final class AppMembersTest extends SystemTestCase {
    #[OnlyInModes(['dev_rw', 'staging_rw'])]
    public function testMembersImportExport(): void {
        $this->login('admin', 'adm1n');
        $this->loadUrl($this->getUrl());

        $document_path = realpath(__DIR__.'/../../fixtures/sample-data/sample-member-import.csv');
        assert($document_path);
        $this->sendKeys('.olz-members #import-upload input[type=file]', $document_path);
        $this->waitFor('#member-table');
        $this->waitFor('#member-table #row-12 .username');
        $crawler = $this->getCrawler();
        $this->screenshot('app_members_imported');

        $this->assertSame('admin', $crawler->filter('#member-table #row-0 .username')->text(''));
        $this->assertSame('vorstand', $crawler->filter('#member-table #row-1 .username')->text(''));
        $this->assertSame('kartenverkauf', $crawler->filter('#member-table #row-2 .username')->text(''));
        $this->assertSame('ohne.konto', $crawler->filter('#member-table #row-3 .username')->text(''));
        $this->assertSame('parent', $crawler->filter('#member-table #row-4 .username')->text(''));
        $this->assertSame('one.child', $crawler->filter('#member-table #row-5 .username')->text(''));
        $this->assertSame('another.child', $crawler->filter('#member-table #row-6 .username')->text(''));
        $this->assertSame('elitelaeufer', $crawler->filter('#member-table #row-7 .username')->text(''));
        $this->assertSame('hackerman', $crawler->filter('#member-table #row-8 .username')->text(''));
        $this->assertSame('⚠️ Nur Firma 1', $crawler->filter('#member-table #row-9 .username')->text(''));
        $this->assertSame('⚠️ Nur Firma 2', $crawler->filter('#member-table #row-10 .username')->text(''));
        $this->assertSame('⚠️ Ident: 2000013', $crawler->filter('#member-table #row-11 .username')->text(''));
        $this->assertSame('⚠️ Ident: 2000005', $crawler->filter('#member-table #row-12 .username')->text(''));

        $this->assertSame('Armin 😂 Admin 🤣', $this->filter('#member-table #row-0 .user-info')->getText());
        $this->assertSame('Volker Vorstand', $this->filter('#member-table #row-1 .user-info')->getText());
        $this->assertSame('Karen Karten', $this->filter('#member-table #row-2 .user-info')->getText());
        $this->assertSame('-', $this->filter('#member-table #row-3 .user-info')->getText());
        $this->assertSame('Eltern Teil', $this->filter('#member-table #row-4 .user-info')->getText());
        $this->assertSame('➡️  ?', $this->filter('#member-table #row-5 .user-info')->getText());
        $this->assertSame('➡️  ?', $this->filter('#member-table #row-6 .user-info')->getText());
        $this->assertSame('-', $this->filter('#member-table #row-7 .user-info')->getText());
        $this->assertSame('Hacker Man', $this->filter('#member-table #row-8 .user-info')->getText());
        $this->assertSame('-', $this->filter('#member-table #row-9 .user-info')->getText());
        $this->assertSame('-', $this->filter('#member-table #row-10 .user-info')->getText());
        $this->assertSame('-', $this->filter('#member-table #row-11 .user-info')->getText());
        $this->assertSame('Be Nutzer', $this->filter('#member-table #row-12 .user-info')->getText());

        $this->assertSame('♻️ Aktualisiert', $crawler->filter('#member-table #row-0 .status')->text(''));
        $this->assertSame('🟰 Unverändert', $crawler->filter('#member-table #row-1 .status')->text(''));
        $this->assertSame('🟰 Unverändert', $crawler->filter('#member-table #row-2 .status')->text(''));
        $this->assertSame('🟰 Unverändert', $crawler->filter('#member-table #row-3 .status')->text(''));
        $this->assertSame('🟰 Unverändert', $crawler->filter('#member-table #row-4 .status')->text(''));
        $this->assertSame('♻️ Aktualisiert', $crawler->filter('#member-table #row-5 .status')->text(''));
        $this->assertSame('✨ Eintritt', $crawler->filter('#member-table #row-6 .status')->text(''));
        $this->assertSame('♻️ Aktualisiert', $crawler->filter('#member-table #row-7 .status')->text(''));
        $this->assertSame('✨ Eintritt', $crawler->filter('#member-table #row-8 .status')->text(''));
        $this->assertSame('✨ Eintritt', $crawler->filter('#member-table #row-9 .status')->text(''));
        $this->assertSame('✨ Eintritt', $crawler->filter('#member-table #row-10 .status')->text(''));
        $this->assertSame('✨ Eintritt', $crawler->filter('#member-table #row-11 .status')->text(''));
        $this->assertSame('🚫 Austritt', $crawler->filter('#member-table #row-12 .status')->text(''));

        $this->assertSame(<<<'ZZZZZZZZZZ'
            Nachname: "Admin" ➡️ "Admin 🤣"
            Vorname: "Armin" ➡️ "Armin 😂"
            Adresse: "" ➡️ "Administratorweg 1234"
            PLZ: "" ➡️ "8134"
            Ort: "" ➡️ "Admiswil"
            Geburtsdatum: "" ➡️ "01.01.1970"
            Geburtsjahr: "" ➡️ "1970"
            SOLV NR: "" ➡️ "AD1ADA"
            Badge Nummer: "" ➡️ "1234567"
            Bemerkungen: "" ➡️ "[2020-08-15 16:51] Nachname: "Admin" -> "Admin 🤣" [2020-08-15 16:51] Vorname: "Armin" -> "Armin 😂" [2020-08-15 16:51] Adresse: "" -> "Administratorweg 1234" [2020-08-15 16:51] PLZ: "" -> "8134" [2020-08-15 16:51] Ort: "" -> "Admiswil" [2020-08-15 16:51] Geburtsdatum: "" -> "01.01.1970" [2020-08-15 16:51] Geburtsjahr: "" -> "1970" [2020-08-15 16:51] SOLV NR: "" -> "AD1ADA" [2020-08-15 16:51] Badge Nummer: "" -> "1234567""
            ZZZZZZZZZZ, $this->filter('#member-table #row-0 .updates')->getText());
        $this->assertSame(<<<'ZZZZZZZZZZ'
            Adresse: "" ➡️ "Vorstandgasse 9"
            PLZ: "" ➡️ "5200"
            Ort: "" ➡️ "Vorstadt"
            Geschlecht: "" ➡️ "männlich"
            Geburtsdatum: "" ➡️ "13.01.2006"
            Geburtsjahr: "" ➡️ "2006"
            SOLV NR: "" ➡️ "VO0VOV"
            Badge Nummer: "" ➡️ "7270270"
            E-Mail: "" ➡️ "vorstand@staging.olzimmerberg.ch"
            Bemerkungen: "" ➡️ "[2020-08-15 16:51] Adresse: "" -> "Vorstandgasse 9" [2020-08-15 16:51] PLZ: "" -> "5200" [2020-08-15 16:51] Ort: "" -> "Vorstadt" [2020-08-15 16:51] Geschlecht: "" -> "männlich" [2020-08-15 16:51] Geburtsdatum: "" -> "13.01.2006" [2020-08-15 16:51] Geburtsjahr: "" -> "2006" [2020-08-15 16:51] SOLV NR: "" -> "VO0VOV" [2020-08-15 16:51] Badge Nummer: "" -> "7270270" [2020-08-15 16:51] E-Mail: "" -> "vorstand@staging.olzimmerberg.ch""
            ZZZZZZZZZZ, $this->filter('#member-table #row-1 .updates')->getText());
        $this->assertSame(<<<'ZZZZZZZZZZ'
            Benutzer-Id: "kartenverkauf" ➡️ "karten"
            Bemerkungen: "" ➡️ "[2020-08-15 16:51] Benutzer-Id: "kartenverkauf" -> "karten""
            ZZZZZZZZZZ, $this->filter('#member-table #row-2 .updates')->getText());
        $this->assertSame('', $crawler->filter('#member-table #row-3 .updates')->text(''));
        $this->assertSame('', $crawler->filter('#member-table #row-4 .updates')->text(''));
        $this->assertSame('', $crawler->filter('#member-table #row-5 .updates')->text(''));
        $this->assertSame('', $crawler->filter('#member-table #row-6 .updates')->text(''));
        $this->assertSame('', $crawler->filter('#member-table #row-7 .updates')->text(''));
        $this->assertSame(<<<'ZZZZZZZZZZ'
            E-Mail: "nutzer@staging.olzimmerberg.ch" ➡️ "hackerman@staging.olzimmerberg.ch"
            Bemerkungen: "" ➡️ "[2020-08-15 16:51] E-Mail: "nutzer@staging.olzimmerberg.ch" -> "hackerman@staging.olzimmerberg.ch""
            ZZZZZZZZZZ, $crawler->filter('#member-table #row-8 .updates')->getText());
        $this->assertSame('', $crawler->filter('#member-table #row-9 .updates')->text(''));
        $this->assertSame('', $crawler->filter('#member-table #row-10 .updates')->text(''));
        $this->assertSame('', $crawler->filter('#member-table #row-11 .updates')->text(''));
        $this->assertSame('', $crawler->filter('#member-table #row-12 .updates')->text(''));

        $this->click('#export-button');
        $this->getClient()->waitFor('#csv-download');
        $csv_export_url = $this->filter('#csv-download')->getAttribute('href');
        $csv_export_content = file_get_contents("{$this->getTargetUrl()}{$csv_export_url}");
        assert(is_string($csv_export_content));
        $export_rows = $this->parseExportCsv($csv_export_content);
        $this->assertNotEmpty($export_rows);
        $header = $export_rows[0];
        $col = array_flip($header);
        $this->assertSame('Nachname', $header[0] ?? null);
        $data_rows = array_slice($export_rows, 1);
        $this->assertCount(4, $data_rows);
        $admin_row = $this->findCsvRow($data_rows, $col, '2000001');
        $vorstand_row = $this->findCsvRow($data_rows, $col, '2000002');
        $karten_row = $this->findCsvRow($data_rows, $col, '2000003');
        $hackerman_row = $this->findCsvRow($data_rows, $col, '2000010');
        $this->assertCsvRow($admin_row, $col, [
            'Nachname' => 'Admin 🤣',
            'Vorname' => 'Armin 😂',
            'Adresse' => 'Administratorweg 1234',
            'PLZ' => '8134',
            'Ort' => 'Admiswil',
            'Benutzer-Id' => 'admin',
            'Geschlecht' => '',
            'Geburtsdatum' => '01.01.1970',
            'Geburtsjahr' => '1970',
            'SOLV NR' => 'AD1ADA',
            'Badge Nummer' => '1234567',
            'E-Mail' => 'admin@staging.olzimmerberg.ch',
            'Bemerkungen' => implode("\n", [
                '[2020-08-15 16:51] Nachname: "Admin" -> "Admin 🤣"',
                '[2020-08-15 16:51] Vorname: "Armin" -> "Armin 😂"',
                '[2020-08-15 16:51] Adresse: "" -> "Administratorweg 1234"',
                '[2020-08-15 16:51] PLZ: "" -> "8134"',
                '[2020-08-15 16:51] Ort: "" -> "Admiswil"',
                '[2020-08-15 16:51] Geburtsdatum: "" -> "01.01.1970"',
                '[2020-08-15 16:51] Geburtsjahr: "" -> "1970"',
                '[2020-08-15 16:51] SOLV NR: "" -> "AD1ADA"',
                '[2020-08-15 16:51] Badge Nummer: "" -> "1234567"',
            ]),
        ]);
        $this->assertCsvRow($vorstand_row, $col, [
            'Nachname' => 'Vorstand',
            'Vorname' => 'Volker',
            'Adresse' => 'Vorstandgasse 9',
            'PLZ' => '5200',
            'Ort' => 'Vorstadt',
            'Benutzer-Id' => 'vorstand',
            'Geschlecht' => 'männlich',
            'Geburtsdatum' => '13.01.2006',
            'Geburtsjahr' => '2006',
            'SOLV NR' => 'VO0VOV',
            'Badge Nummer' => '7270270',
            'E-Mail' => 'vorstand@staging.olzimmerberg.ch',
            'Bemerkungen' => implode("\n", [
                '[2020-08-15 16:51] Adresse: "" -> "Vorstandgasse 9"',
                '[2020-08-15 16:51] PLZ: "" -> "5200"',
                '[2020-08-15 16:51] Ort: "" -> "Vorstadt"',
                '[2020-08-15 16:51] Geschlecht: "" -> "männlich"',
                '[2020-08-15 16:51] Geburtsdatum: "" -> "13.01.2006"',
                '[2020-08-15 16:51] Geburtsjahr: "" -> "2006"',
                '[2020-08-15 16:51] SOLV NR: "" -> "VO0VOV"',
                '[2020-08-15 16:51] Badge Nummer: "" -> "7270270"',
                '[2020-08-15 16:51] E-Mail: "" -> "vorstand@staging.olzimmerberg.ch"',
            ]),
        ]);
        $this->assertCsvRow($karten_row, $col, [
            'Nachname' => 'Karten',
            'Vorname' => 'Karen',
            'Adresse' => '',
            'PLZ' => '',
            'Ort' => '',
            'Benutzer-Id' => 'karten',
            'Geschlecht' => '',
            'Geburtsdatum' => '',
            'Geburtsjahr' => '',
            'SOLV NR' => '',
            'Badge Nummer' => '',
            'E-Mail' => 'karen@staging.olzimmerberg.ch',
            'Bemerkungen' => '[2020-08-15 16:51] Benutzer-Id: "kartenverkauf" -> "karten"',
        ]);
        $this->assertCsvRow($hackerman_row, $col, [
            'Nachname' => 'Man',
            'Vorname' => 'Hacker',
            'Adresse' => '',
            'PLZ' => '',
            'Ort' => '',
            'Benutzer-Id' => 'hackerman',
            'Geschlecht' => '',
            'Geburtsdatum' => '',
            'Geburtsjahr' => '',
            'SOLV NR' => '',
            'Badge Nummer' => '',
            'E-Mail' => 'hackerman@staging.olzimmerberg.ch',
            'Bemerkungen' => '[2020-08-15 16:51] E-Mail: "nutzer@staging.olzimmerberg.ch" -> "hackerman@staging.olzimmerberg.ch"',
        ]);

        $this->logout();
    }

    /**
     * @param array<array<string>> $rows
     * @param array<string, int>   $col
     *
     * @return array<string>
     */
    private function findCsvRow(array $rows, array $col, string $ident): array {
        $ident_index = $col['[Id]'] ?? null;
        assert($ident_index !== null);
        foreach ($rows as $row) {
            if (($row[$ident_index] ?? null) === $ident) {
                return $row;
            }
        }
        throw new \RuntimeException("No export CSV row for ident {$ident}");
    }

    /** @return array<array<string>> */
    private function parseExportCsv(string $content): array {
        $handle = fopen('php://temp', 'r+');
        assert(is_resource($handle));
        fwrite($handle, $content);
        rewind($handle);
        $rows = [];
        while (($row = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
            if ($row === [null]) {
                continue;
            }
            $rows[] = array_map(fn (?string $cell): string => $cell ?? '', $row);
        }
        fclose($handle);
        return $rows;
    }

    /**
     * @param array<string>         $row
     * @param array<string, int>    $col
     * @param array<string, string> $expected
     */
    private function assertCsvRow(array $row, array $col, array $expected): void {
        foreach ($expected as $column => $value) {
            $index = $col[$column] ?? null;
            assert($index !== null);
            $this->assertSame($value, $row[$index] ?? null, "Export CSV column {$column}");
        }
    }

    protected function getUrl(): string {
        return "{$this->getTargetUrl()}/apps/mitglieder/";
    }
}
