<?php

namespace Olz\Termine\Utils;

use Doctrine\Common\Collections\Criteria;
use Doctrine\Common\Collections\Expr\Comparison;
use Olz\Common\Utils\DateUtils;
use Olz\Common\Utils\WithUtilsTrait;
use Olz\Entity\SolvEvent;
use Olz\Entity\Termine\Termin;
use Olz\Entity\Termine\TerminLabel;
use Olz\Entity\Termine\TerminNotification;
use Olz\Entity\Termine\TerminNotificationTemplate;

/**
 * @phpstan-type Option array{ident: string, name: string, icon?: string}
 * @phpstan-type UiOption array{selected: bool, new_filter: FullFilter, name: string, icon: ?string, ident: string}
 * @phpstan-type FullFilter array{typ: string, datum: string}
 * @phpstan-type PartialFilter array{typ?: string, datum?: string}
 */
class TermineUtils {
    use WithUtilsTrait;

    /** @var array<Option> */
    public array $allTypeOptions = [];

    public string $allDescription = "Orientierungslauf-Wettkämpfe, OL-Wochen, OL-Weekends, Trainings und Vereinsanlässe";

    public function loadTypeOptions(): self {
        $code_href = $this->envUtils()->getCodeHref();
        $termin_label_repo = $this->entityManager()->getRepository(TerminLabel::class);
        $termin_labels = $termin_label_repo->findBy(['deleted_at' => null], ['position' => 'ASC']);
        $this->allTypeOptions = [
            [
                'ident' => 'alle',
                'name' => "Alle Termine",
            ],
            ...array_map(function ($label) use ($code_href) {
                $ident = "{$label->getIdent()}";
                $fallback_href = "{$code_href}assets/icns/termine_type_{$ident}_20.svg";
                return [
                    'ident' => $ident,
                    'name' => "{$label->getName()}",
                    'icon' => $label->getIcon() ? $label->getFileHref($label->getIcon()) : $fallback_href,
                ];
            }, $termin_labels),
            [
                'ident' => 'meldeschluss',
                'name' => "Meldeschlüsse",
                'icon' => "{$code_href}assets/icns/termine_type_meldeschluss_20.svg",
            ],
        ];
        return $this;
    }

    /** @param FullFilter $filter */
    public function serialize(array $filter): string {
        $json = json_encode($filter) ?: '';
        return str_replace(['{"', '":"', '","', '"}'], ['', '-', '---', ''], $json);
    }

    /** @return ?array<string, string> */
    public function deserialize(string $input): ?array {
        $json = '{"'.str_replace(['---', '-'], ['","', '":"'], $input).'"}';
        return json_decode($json, true) ?? json_decode($input, true);
    }

    /** @return FullFilter */
    public function getDefaultFilter(): array {
        return [
            'typ' => 'alle',
            'datum' => 'bevorstehend',
        ];
    }

    /** @param ?array<string, string> $filter */
    public function isValidFilter(?array $filter): bool {
        $has_correct_type = (
            isset($filter['typ'])
            && array_filter(
                $this->allTypeOptions,
                function ($type_option) use ($filter) {
                    return $type_option['ident'] === $filter['typ'];
                }
            )
        );
        $has_correct_date_range = (
            isset($filter['datum'])
            && array_filter(
                $this->getDateRangeOptions(),
                function ($type_option) use ($filter) {
                    return $type_option['ident'] === $filter['datum'];
                }
            )
        );
        $has_no_other_keys = !array_filter(
            array_keys($filter ?? []),
            fn ($key) => $key !== 'typ' && $key !== 'datum',
        );
        return $has_correct_type && $has_correct_date_range && $has_no_other_keys;
    }

    /**
     * @param ?PartialFilter $filter
     *
     * @return FullFilter
     */
    public function getValidFilter(?array $filter): array {
        $default_filter = $this->getDefaultFilter();
        if (!$filter) {
            return $default_filter;
        }
        $merged_filter = [
            'typ' => $filter['typ'] ?? $default_filter['typ'],
            'datum' => $filter['datum'] ?? $default_filter['datum'],
        ];
        return $this->isValidFilter($merged_filter) ? $merged_filter : $default_filter;
    }

    /** @return array<FullFilter> */
    public function getAllValidFiltersForSitemap(): array {
        $all_valid_filters = [];
        foreach ($this->allTypeOptions as $type_option) {
            $date_range_options = $this->getDateRangeOptions();
            foreach ($date_range_options as $date_range_option) {
                $all_valid_filters[] = [
                    'typ' => $type_option['ident'],
                    'datum' => $date_range_option['ident'],
                ];
            }
        }
        return $all_valid_filters;
    }

    /**
     * @param FullFilter $filter
     *
     * @return array<UiOption>
     */
    public function getUiTypeFilterOptions(array $filter): array {
        return array_map(function ($type_option) use ($filter) {
            $new_filter = $filter;
            $new_filter['typ'] = $type_option['ident'];
            return [
                'selected' => $type_option['ident'] === $filter['typ'],
                'new_filter' => $new_filter,
                'name' => $type_option['name'],
                'icon' => $type_option['icon'] ?? null,
                'ident' => $type_option['ident'],
            ];
        }, $this->allTypeOptions);
    }

    /**
     * @param FullFilter $filter
     *
     * @return array<UiOption>
     */
    public function getUiDateRangeFilterOptions(array $filter): array {
        return array_map(function ($date_range_option) use ($filter) {
            $new_filter = $filter;
            $new_filter['datum'] = $date_range_option['ident'];
            return [
                'selected' => $date_range_option['ident'] === $filter['datum'],
                'new_filter' => $new_filter,
                'name' => $date_range_option['name'],
                'icon' => null,
                'ident' => $date_range_option['ident'],
            ];
        }, $this->getDateRangeOptions());
    }

    public function hasArchiveAccess(): bool {
        return $this->authUtils()->hasPermission('verified_email');
    }

    /**
     * @return array<Option>
     */
    public function getDateRangeOptions(): array {
        $include_archive = $this->hasArchiveAccess();
        $current_year = intval($this->dateUtils()->getCurrentDateInFormat('Y'));
        $first_year = $include_archive ? 2006 : $current_year - DateUtils::ARCHIVE_YEARS_THRESHOLD;
        $options = [
            ['ident' => 'bevorstehend', 'name' => "Bevorstehende"],
        ];
        for ($year = $current_year + 1; $year >= $first_year; $year--) {
            $year_ident = strval($year);
            $options[] = ['ident' => $year_ident, 'name' => $year_ident];
        }
        return $options;
    }

    /** @param PartialFilter $filter_arg */
    public function getSqlDateRangeFilter(array $filter_arg, string $tbl = 't'): string {
        if (!$this->isValidFilter($filter_arg)) {
            return "'1'='0'";
        }
        $filter = $this->getValidFilter($filter_arg);
        $today = $this->dateUtils()->getIsoToday();
        if ($filter['datum'] === 'bevorstehend') {
            return "({$tbl}.start_date >= '{$today}') OR ({$tbl}.end_date >= '{$today}')";
        }
        if (intval($filter['datum']) > 2000) {
            $sane_year = strval(intval($filter['datum']));
            return "YEAR({$tbl}.start_date) = '{$sane_year}'";
        }
        // @codeCoverageIgnoreStart
        // Reason: Should not be reached.
        return "'1' = '0'"; // invalid => show nothing
        // @codeCoverageIgnoreEnd
    }

    /** @param PartialFilter $filter_arg */
    public function getSqlTypeFilter(array $filter_arg, string $tbl = 't'): string {
        if (!$this->isValidFilter($filter_arg)) {
            return "'1'='0'";
        }
        $filter = $this->getValidFilter($filter_arg);
        if ($filter['typ'] === 'alle') {
            return "'1' = '1'";
        }
        if ($filter['typ'] === 'meldeschluss') {
            return "{$tbl}.typ LIKE '%meldeschluss%'";
        }
        foreach ($this->allTypeOptions as $type_option) {
            $ident = $type_option['ident'];
            if ($filter['typ'] === $ident && preg_match('/^[a-zA-Z0-9_]+$/', $ident)) {
                return "{$tbl}.typ LIKE '%{$ident}%'";
            }
        }
        // @codeCoverageIgnoreStart
        // Reason: Should not be reached.
        return "'1' = '0'"; // invalid => show nothing
        // @codeCoverageIgnoreEnd
    }

    /** @param FullFilter $filter */
    public function getTitleFromFilter(array $filter): string {
        if (!$this->isValidFilter($filter)) {
            return "Termine";
        }
        $year_suffix = $this->getDateFilterTitleYearSuffix($filter);
        $is_upcoming = $filter['datum'] == 'bevorstehend';
        if ($filter['typ'] === 'alle') {
            if ($is_upcoming) {
                return "Bevorstehende Termine";
            }
            return "Termine{$year_suffix}";
        }
        if ($filter['typ'] === 'meldeschluss') {
            if ($is_upcoming) {
                return "Bevorstehende Meldeschlüsse";
            }
            return "Meldeschlüsse{$year_suffix}";
        }
        foreach ($this->allTypeOptions as $type_option) {
            if ($filter['typ'] === $type_option['ident']) {
                $name = $type_option['name'];
                if ($is_upcoming) {
                    return "{$name} (bevorstehend)";
                }
                return "{$name}{$year_suffix}";
            }
        }
        // @codeCoverageIgnoreStart
        // Reason: Should not be reached.
        return "Termine";
        // @codeCoverageIgnoreEnd
    }

    /** @param FullFilter $filter */
    private function getDateFilterTitleYearSuffix(array $filter): string {
        if ($filter['datum'] == 'bevorstehend') {
            return "";
        }
        if (intval($filter['datum']) < 2000) {
            // @codeCoverageIgnoreStart
            // Reason: Should not be reached.
            // TODO: Logging
            return "";
            // @codeCoverageIgnoreEnd
        }
        $year = $filter['datum'];
        return " {$year}";
    }

    public function getIsNotArchivedCriteria(): Comparison {
        $archive_threshold = $this->dateUtils()->getIsoArchiveThreshold();
        return Criteria::expr()->gte('start_date', new \DateTime($archive_threshold));
    }

    public function getIsNotArchivedSql(?string $tbl = null): string {
        $tbl_sql = $tbl === null ? '' : "{$tbl}.";
        $archive_threshold = $this->dateUtils()->getIsoArchiveThreshold();
        return "{$tbl_sql}start_date >= '{$archive_threshold}'";
    }

    /** @param PartialFilter $filter */
    public function getUrl(array $filter = []): string {
        $code_href = $this->envUtils()->getCodeHref();
        $serialized_filter = $this->serialize($this->getValidFilter($filter));
        return "{$code_href}termine?filter={$serialized_filter}";
    }

    /**
     * @param TerminNotification|TerminNotificationTemplate $notification
     *
     * @return array<string>
     */
    public function formatNotificationRecipients(mixed $notification): array {
        $recipients = [];
        $recipient_user = $notification->getRecipientUser();
        if ($recipient_user !== null) {
            $recipients[] = $recipient_user->getFullName();
        }
        $recipient_role = $notification->getRecipientRole();
        if ($recipient_role !== null) {
            $recipients[] = "Ressort {$recipient_role->getName()}";
        }
        if ($notification->getRecipientTerminOwnerUser()) {
            $recipients[] = "Termin-Verantwortlicher";
        }
        if ($notification->getRecipientTerminOwnerRole()) {
            $recipients[] = "Termin-Ressort";
        }
        if ($notification->getRecipientTerminOrganizer()) {
            $recipients[] = "Termin-Organisator";
        }
        if ($notification->getRecipientTerminVolunteers()) {
            $recipients[] = "Termin-Helfer";
        }
        if ($notification->getRecipientTerminParticipants()) {
            $recipients[] = "Termin-Teilnehmer";
        }
        return $recipients;
    }

    public function updateTerminFromSolvEvent(Termin $termin, ?SolvEvent $solv_event_arg = null): void {
        $solv_id = $termin->getSolvId();
        $solv_event = $solv_event_arg ?? $termin->getSolvEvent();
        if ($solv_event_arg !== null && $solv_id !== $solv_event_arg->getSolvUid()) {
            $this->log()->warning("Update termin {$termin->getId()} from SOLV: SOLV ID mismatch ({$solv_id} vs. {$solv_event_arg->getSolvUid()}).");
            return;
        }
        if ($solv_event === null) {
            if (!$solv_id) {
                $this->log()->warning("Update termin {$termin->getId()} from SOLV: no SOLV ID.");
                return;
            }
            $solv_event_repo = $this->entityManager()->getRepository(SolvEvent::class);
            $solv_event = $solv_event_repo->findOneBy(['solv_uid' => $solv_id]);
        }
        $this->generalUtils()->checkNotNull($solv_event, "No SolvEvent for termin update");

        $duration_days = $solv_event->getDuration() - 1;
        $duration = \DateInterval::createFromDateString("{$duration_days} days");
        $end_date = (clone $solv_event->getDate())->add($duration);
        $deadline = $solv_event->getDeadline()
            ? (clone $solv_event->getDeadline())->setTime(23, 59, 59) : null;
        $link = $solv_event->getLink() ?: '-';
        $club = $solv_event->getClub() ?: '-';
        $map = $solv_event->getMap() ?: '-';
        $location = $solv_event->getLocation() ?: '-';
        $coord_x = $solv_event->getCoordX();
        $coord_y = $solv_event->getCoordY();
        $lat = ($coord_x && $coord_y) ? $this->mapUtils()->CHtoWGSlat($coord_x, $coord_y) : null;
        $lng = ($coord_x && $coord_y) ? $this->mapUtils()->CHtoWGSlng($coord_x, $coord_y) : null;
        $text = <<<ZZZZZZZZZZ
            Link: {$link}

            Organisator: {$club}

            Karte: {$map}

            Ort: {$location}
            ZZZZZZZZZZ;

        $termin->setStartDate($solv_event->getDate());
        $termin->setStartTime(null);
        $termin->setEndDate($end_date);
        $termin->setEndTime(null);
        $termin->setDeadline($deadline);
        $termin->setTitle($solv_event->getName());
        $termin->setText($text);
        $termin->setNewsletter(false); // TODO: Enable Newsletter for SOLV Termine
        $termin->setLocation(null);
        $termin->setLatitude($lat);
        $termin->setLongitude($lng);
        $this->log()->info("Termin {$termin->getId()} updated from SOLV.");
    }
}
