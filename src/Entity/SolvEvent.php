<?php

namespace Olz\Entity;

use Doctrine\Common\Collections\Criteria;
use Doctrine\Common\Collections\Expr\Expression;
use Doctrine\ORM\Mapping as ORM;
use Olz\Common\Utils\DateUtils;
use Olz\Common\Utils\WithUtilsCache;
use Olz\Entity\Common\SearchableInterface;
use Olz\Entity\Common\TestableInterface;
use Olz\Repository\SolvEventRepository;

#[ORM\Table(name: 'solv_events')]
#[ORM\Index(name: 'date_index', columns: ['date'])]
#[ORM\Index(name: 'solv_uid_index', columns: ['solv_uid'])]
#[ORM\UniqueConstraint(name: 'solv_id_index', columns: ['solv_id'])]
#[ORM\Entity(repositoryClass: SolvEventRepository::class)]
class SolvEvent implements SearchableInterface, TestableInterface {
    #[ORM\Id]
    #[ORM\Column(type: 'integer', nullable: false)]
    #[ORM\GeneratedValue]
    private int $id;

    #[ORM\Column(type: 'string', length: 36, nullable: true)]
    private ?string $solv_id;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $solv_uid;

    #[ORM\Column(type: 'date', nullable: false)]
    private \DateTime $date;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTime $end_date;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $duration;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $fixture_type;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $kind;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $distance;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $terrain;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $format;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $day_night;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $national;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $region;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $type;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $championship;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $is_ranking;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $grouped_with;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $name;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $link;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $club;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $sponsors;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $map;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $location;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $coord_x;

    #[ORM\Column(type: 'integer', nullable: false)]
    private int $coord_y;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTime $deadline;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $entryportal;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $start_link;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $start_lists;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $rank_link;

    #[ORM\Column(type: 'text', nullable: false)]
    private string $result_lists;

    #[ORM\Column(type: 'datetime', nullable: false, options: ['default' => 'CURRENT_TIMESTAMP'])]
    private \DateTime $last_modification;

    /** @var array<string, true> */
    private array $valid_field_names = [
        'id' => true,
        'solv_id' => true,
        'solv_uid' => true,
        'date' => true,
        'end_date' => true,
        'duration' => true,
        'fixture_type' => true,
        'kind' => true,
        'distance' => true,
        'terrain' => true,
        'format' => true,
        'day_night' => true,
        'national' => true,
        'region' => true,
        'type' => true,
        'championship' => true,
        'is_ranking' => true,
        'grouped_with' => true,
        'name' => true,
        'link' => true,
        'club' => true,
        'sponsors' => true,
        'map' => true,
        'location' => true,
        'coord_x' => true,
        'coord_y' => true,
        'deadline' => true,
        'entryportal' => true,
        'start_link' => true,
        'start_lists' => true,
        'rank_link' => true,
        'result_lists' => true,
        'last_modification' => true,
    ];

    public function getId(): ?int {
        return $this->id ?? null;
    }

    public function setId(int $new_value): void {
        $this->id = $new_value;
    }

    public function getSolvUid(): int {
        return $this->solv_uid;
    }

    public function setSolvUid(int $new_value): void {
        $this->solv_uid = $new_value;
    }

    public function getDate(): \DateTime {
        return $this->date;
    }

    public function setDate(\DateTime $new_value): void {
        $this->date = $new_value;
    }

    public function getDuration(): int {
        return $this->duration;
    }

    public function setDuration(int $new_value): void {
        $this->duration = $new_value;
    }

    public function getKind(): string {
        return $this->kind;
    }

    public function setKind(string $new_value): void {
        $this->kind = $new_value;
    }

    public function getDayNight(): string {
        return $this->day_night;
    }

    public function setDayNight(string $new_value): void {
        $this->day_night = $new_value;
    }

    public function getNational(): int {
        return $this->national;
    }

    public function setNational(int $new_value): void {
        $this->national = $new_value;
    }

    public function getRegion(): string {
        return $this->region;
    }

    public function setRegion(string $new_value): void {
        $this->region = $new_value;
    }

    public function getType(): string {
        return $this->type;
    }

    public function setType(string $new_value): void {
        $this->type = $new_value;
    }

    public function getName(): string {
        return $this->name;
    }

    public function setName(string $new_value): void {
        $this->name = $new_value;
    }

    public function getLink(): string {
        return $this->link;
    }

    public function setLink(string $new_value): void {
        $this->link = $new_value;
    }

    public function getClub(): string {
        return $this->club;
    }

    public function setClub(string $new_value): void {
        $this->club = $new_value;
    }

    public function getMap(): string {
        return $this->map;
    }

    public function setMap(string $new_value): void {
        $this->map = $new_value;
    }

    public function getLocation(): string {
        return $this->location;
    }

    public function setLocation(string $new_value): void {
        $this->location = $new_value;
    }

    public function getCoordX(): int {
        return $this->coord_x;
    }

    public function setCoordX(int $new_value): void {
        $this->coord_x = $new_value;
    }

    public function getCoordY(): int {
        return $this->coord_y;
    }

    public function setCoordY(int $new_value): void {
        $this->coord_y = $new_value;
    }

    public function getDeadline(): ?\DateTime {
        return $this->deadline;
    }

    public function setDeadline(?\DateTime $new_value): void {
        $this->deadline = $new_value;
    }

    public function getEntryportal(): string {
        return $this->entryportal;
    }

    public function setEntryportal(string $new_value): void {
        $this->entryportal = $new_value;
    }

    public function getStartLink(): ?string {
        return $this->start_link;
    }

    public function setStartLink(?string $new_value): void {
        $this->start_link = $new_value;
    }

    public function getRankLink(): ?string {
        return $this->rank_link;
    }

    public function setRankLink(?string $new_value): void {
        $this->rank_link = $new_value;
    }

    public function getLastModification(): \DateTime {
        return $this->last_modification;
    }

    public function setLastModification(\DateTime $new_value): void {
        $this->last_modification = $new_value;
    }

    public function getSolvId(): ?string {
        return $this->solv_id;
    }

    public function setSolvId(?string $new_value): void {
        $this->solv_id = $new_value;
    }

    public function getFixtureType(): string {
        return $this->fixture_type;
    }

    public function setFixtureType(string $new_value): void {
        $this->fixture_type = $new_value;
    }

    public function getEndDate(): ?\DateTime {
        return $this->end_date;
    }

    public function setEndDate(?\DateTime $new_value): void {
        $this->end_date = $new_value;
    }

    public function getDistance(): string {
        return $this->distance;
    }

    public function setDistance(string $new_value): void {
        $this->distance = $new_value;
    }

    public function getTerrain(): string {
        return $this->terrain;
    }

    public function setTerrain(string $new_value): void {
        $this->terrain = $new_value;
    }

    public function getFormat(): string {
        return $this->format;
    }

    public function setFormat(string $new_value): void {
        $this->format = $new_value;
    }

    public function getChampionship(): string {
        return $this->championship;
    }

    public function setChampionship(string $new_value): void {
        $this->championship = $new_value;
    }

    public function getIsRanking(): int {
        return $this->is_ranking;
    }

    public function setIsRanking(int $new_value): void {
        $this->is_ranking = $new_value;
    }

    public function getGroupedWith(): string {
        return $this->grouped_with;
    }

    public function setGroupedWith(string $new_value): void {
        $this->grouped_with = $new_value;
    }

    public function getSponsors(): string {
        return $this->sponsors;
    }

    public function setSponsors(string $new_value): void {
        $this->sponsors = $new_value;
    }

    public function getResultLists(): string {
        return $this->result_lists;
    }

    public function setResultLists(string $new_value): void {
        $this->result_lists = $new_value;
    }

    public function getStartLists(): string {
        return $this->start_lists;
    }

    public function setStartLists(string $new_value): void {
        $this->start_lists = $new_value;
    }

    public function getFieldValue(string $field_name): mixed {
        if (!isset($this->valid_field_names[$field_name])) {
            throw new \Exception("getFieldValue: Invalid field name: {$field_name}", 1);
        }
        return $this->{$field_name};
    }

    public function setFieldValue(string $field_name, mixed $new_value): void {
        if (!isset($this->valid_field_names[$field_name])) {
            throw new \Exception("setFieldValue: Invalid field name: {$field_name}", 1);
        }
        $this->{$field_name} = $new_value;
    }

    // ---

    public function testOnlyGetField(string $field_name): mixed {
        return $this->{$field_name};
    }

    public static function getIdFieldNameForSearch(): string {
        return 'id';
    }

    public function getIdForSearch(): int {
        return intval($this->getId());
    }

    public function getTitleForSearch(): string {
        $pretty_date = $this->getDate()->format('Y-m-d');
        return "{$pretty_date}: {$this->getName()}";
    }

    public static function getCriteriaForFilter(string $key, string $value): Expression {
        throw new \Exception("No such SolvEvent filter: {$key}");
    }

    public static function getCriteriaForQuery(string $query): Expression {
        $range = self::parseSearchDateRange($query);
        if (!$range) {
            return Criteria::expr()->contains('name', $query);
        }
        return Criteria::expr()->orX(
            Criteria::expr()->andX(
                Criteria::expr()->gte('date', $range['start']),
                Criteria::expr()->lt('date', $range['end']),
            ),
            Criteria::expr()->contains('name', $query),
        );
    }

    /**
     * Entities are not services, so `DateUtils` can never be injected into
     * `SolvEvent`. It is therefore read from the global `WithUtilsCache`, and
     * this fails loudly if no service has warmed that cache yet.
     *
     * @return ?array{start:\DateTime, end:\DateTime}
     */
    private static function parseSearchDateRange(string $query): ?array {
        $date_utils = WithUtilsCache::get('dateUtils');
        if (!$date_utils instanceof DateUtils) {
            throw new \RuntimeException('SolvEvent::getCriteriaForQuery() requires a warmed WithUtilsCache.');
        }
        return $date_utils->parseDateTimeRange($query);
    }
}
