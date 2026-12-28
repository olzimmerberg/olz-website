<?php

namespace Olz\Entity\Termine;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\Criteria;
use Doctrine\Common\Collections\Expr\Expression;
use Doctrine\ORM\Mapping as ORM;
use Olz\Common\Utils\DateUtils;
use Olz\Common\Utils\WithUtilsCache;
use Olz\Entity\Anmelden\Registration;
use Olz\Entity\Common\DataStorageInterface;
use Olz\Entity\Common\DataStorageTrait;
use Olz\Entity\Common\OlzEntity;
use Olz\Entity\Common\SearchableInterface;
use Olz\Entity\Common\TestableInterface;
use Olz\Entity\SolvEvent;
use Olz\Entity\Users\User;
use Olz\Repository\Termine\TerminRepository;

#[ORM\Table(name: 'termine')]
#[ORM\Index(name: 'start_date_index', columns: ['start_date'])]
#[ORM\Entity(repositoryClass: TerminRepository::class)]
class Termin extends OlzEntity implements DataStorageInterface, SearchableInterface, TestableInterface {
    use DataStorageTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'integer', nullable: false)]
    #[ORM\GeneratedValue]
    private int $id;

    #[ORM\ManyToOne(targetEntity: TerminTemplate::class)]
    #[ORM\JoinColumn(name: 'from_template_id', referencedColumnName: 'id')]
    private ?TerminTemplate $from_template;

    #[ORM\Column(type: 'date', nullable: false)]
    private \DateTime $start_date;

    #[ORM\Column(type: 'time', nullable: true)]
    private ?\DateTime $start_time;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTime $end_date;

    #[ORM\Column(type: 'time', nullable: true)]
    private ?\DateTime $end_time;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $deadline;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => 0])]
    private bool $should_promote;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'organizer_user_id', referencedColumnName: 'id', nullable: true)]
    protected ?User $organizer_user;

    #[ORM\ManyToOne(targetEntity: Registration::class)]
    #[ORM\JoinColumn(name: 'participants_registration_id', referencedColumnName: 'id')]
    private ?Registration $participants_registration;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $num_participants;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $min_participants;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $max_participants;

    #[ORM\ManyToOne(targetEntity: Registration::class)]
    #[ORM\JoinColumn(name: 'volunteers_registration_id', referencedColumnName: 'id')]
    private ?Registration $volunteers_registration;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $num_volunteers;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $min_volunteers;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $max_volunteers;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => 0])]
    private bool $newsletter;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $title;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $text;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $documentation;

    /** @var Collection<int|string, TerminLabel>&iterable<TerminLabel> */
    #[ORM\JoinTable(name: 'termin_label_map')]
    #[ORM\JoinColumn(name: 'termin_id', referencedColumnName: 'id')]
    #[ORM\InverseJoinColumn(name: 'label_id', referencedColumnName: 'id')]
    #[ORM\ManyToMany(targetEntity: TerminLabel::class, inversedBy: 'termine')]
    private Collection $labels;

    #[ORM\ManyToOne(targetEntity: TerminLocation::class)]
    #[ORM\JoinColumn(name: 'location_id', referencedColumnName: 'id', nullable: true)]
    private ?TerminLocation $location;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $latitude;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $longitude;

    #[ORM\ManyToOne(targetEntity: Termin::class)]
    #[ORM\JoinColumn(name: 'parent_termin_id', referencedColumnName: 'id', nullable: true)]
    private ?Termin $parent_termin;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $solv_uid;

    #[ORM\ManyToOne(targetEntity: SolvEvent::class)]
    #[ORM\JoinColumn(name: 'solv_event_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?SolvEvent $solv_event;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $image_ids;

    // PRIMARY KEY (`id`),
    // KEY `datum` (`datum`),
    // KEY `on_off` (`on_off`),
    // KEY `datum_end` (`datum_end`),
    // KEY `datum_off` (`datum_off`)

    public static function id(int $id): self {
        $entity = new self();
        $entity->setId($id);
        return $entity;
    }

    public function __construct() {
        $this->labels = new ArrayCollection();
    }

    public function getId(): ?int {
        return $this->id ?? null;
    }

    public function setId(int $new_value): void {
        $this->id = $new_value;
    }

    public function getFromTemplate(): ?TerminTemplate {
        return $this->from_template;
    }

    public function setFromTemplate(?TerminTemplate $new_value): void {
        $this->from_template = $new_value;
    }

    public function getStartDate(): \DateTime {
        return $this->start_date;
    }

    public function setStartDate(\DateTime $new_value): void {
        $this->start_date = $new_value;
    }

    public function getStartTime(): ?\DateTime {
        return $this->start_time;
    }

    public function setStartTime(?\DateTime $new_value): void {
        $this->start_time = $new_value;
    }

    public function getEndDate(): ?\DateTime {
        return $this->end_date;
    }

    public function setEndDate(?\DateTime $new_value): void {
        $this->end_date = $new_value;
    }

    public function getEndTime(): ?\DateTime {
        return $this->end_time;
    }

    public function setEndTime(?\DateTime $new_value): void {
        $this->end_time = $new_value;
    }

    public function getDeadline(): ?\DateTime {
        return $this->deadline;
    }

    public function setDeadline(?\DateTime $new_value): void {
        $this->deadline = $new_value;
    }

    public function getShouldPromote(): bool {
        return $this->should_promote;
    }

    public function setShouldPromote(bool $new_value): void {
        $this->should_promote = $new_value;
    }

    public function getTitle(): ?string {
        return $this->title;
    }

    public function setTitle(?string $new_value): void {
        $this->title = $new_value;
    }

    public function getText(): ?string {
        return $this->text;
    }

    public function setText(?string $new_value): void {
        $this->text = $new_value;
    }

    public function getDocumentation(): ?string {
        return $this->documentation;
    }

    public function setDocumentation(?string $new_value): void {
        $this->documentation = $new_value;
    }

    /** @return Collection<int|string, TerminLabel>&iterable<TerminLabel> */
    public function getLabels(): Collection {
        return $this->labels;
    }

    public function addLabel(TerminLabel $label): void {
        $this->labels->add($label);
    }

    public function removeLabel(TerminLabel $label): void {
        $this->labels->removeElement($label);
    }

    public function clearLabels(): void {
        $this->labels->clear();
    }

    public function getSolvId(): ?int {
        return $this->solv_uid;
    }

    public function setSolvId(?int $new_value): void {
        $this->solv_uid = $new_value;
    }

    public function getSolvEvent(): ?SolvEvent {
        return $this->solv_event ?? null;
    }

    public function setSolvEvent(?SolvEvent $new_value): void {
        $this->solv_event = $new_value;
    }

    public function getLatitude(): ?float {
        return $this->latitude;
    }

    public function setLatitude(?float $new_value): void {
        $this->latitude = $new_value;
    }

    public function getLongitude(): ?float {
        return $this->longitude;
    }

    public function setLongitude(?float $new_value): void {
        $this->longitude = $new_value;
    }

    public function getLocation(): ?TerminLocation {
        return $this->location;
    }

    public function setLocation(?TerminLocation $new_value): void {
        $this->location = $new_value;
    }

    public function getNewsletter(): bool {
        return $this->newsletter;
    }

    public function setNewsletter(bool $new_value): void {
        $this->newsletter = $new_value;
    }

    public function getParentTermin(): ?Termin {
        return $this->parent_termin;
    }

    public function setParentTermin(?Termin $new_value): void {
        $this->parent_termin = $new_value;
    }

    /** @return array<string> */
    public function getImageIds(): array {
        if ($this->image_ids == null) {
            return [];
        }
        $array = json_decode($this->image_ids, true);
        return is_array($array) ? $array : [];
    }

    /** @param array<string> $new_value */
    public function setImageIds(array $new_value): void {
        $enc_value = json_encode($new_value);
        if (!$enc_value) {
            return;
        }
        $this->image_ids = $enc_value;
    }

    public function getOrganizerUser(): ?User {
        return $this->organizer_user;
    }

    public function setOrganizerUser(?User $new_value): void {
        $this->organizer_user = $new_value;
    }

    public function getParticipantsRegistration(): ?Registration {
        return $this->participants_registration;
    }

    public function setParticipantsRegistration(?Registration $new_value): void {
        $this->participants_registration = $new_value;
    }

    public function getNumParticipants(): ?int {
        return $this->num_participants;
    }

    public function setNumParticipants(?int $new_value): void {
        $this->num_participants = $new_value;
    }

    public function getMinParticipants(): ?int {
        return $this->min_participants;
    }

    public function setMinParticipants(?int $new_value): void {
        $this->min_participants = $new_value;
    }

    public function getMaxParticipants(): ?int {
        return $this->max_participants;
    }

    public function setMaxParticipants(?int $new_value): void {
        $this->max_participants = $new_value;
    }

    public function getVolunteersRegistration(): ?Registration {
        return $this->volunteers_registration;
    }

    public function setVolunteersRegistration(?Registration $new_value): void {
        $this->volunteers_registration = $new_value;
    }

    public function getNumVolunteers(): ?int {
        return $this->num_volunteers;
    }

    public function setNumVolunteers(?int $new_value): void {
        $this->num_volunteers = $new_value;
    }

    public function getMinVolunteers(): ?int {
        return $this->min_volunteers;
    }

    public function setMinVolunteers(?int $new_value): void {
        $this->min_volunteers = $new_value;
    }

    public function getMaxVolunteers(): ?int {
        return $this->max_volunteers;
    }

    public function setMaxVolunteers(?int $new_value): void {
        $this->max_volunteers = $new_value;
    }

    // ---

    public function testOnlyGetField(string $field_name): mixed {
        return $this->{$field_name};
    }

    public static function getIdFieldNameForSearch(): string {
        return 'id';
    }

    public function getIdForSearch(): int {
        return $this->getId() ?? 0;
    }

    public function getTitleForSearch(): string {
        $pretty_date = $this->getStartDate()->format('Y-m-d');
        return "{$pretty_date}: {$this->getTitle()}";
    }

    public static function getCriteriaForFilter(string $key, string $value): Expression {
        throw new \Exception("No such Termin filter: {$key}");
    }

    public static function getCriteriaForQuery(string $query): Expression {
        $range = self::parseSearchDateRange($query);
        if (!$range) {
            return Criteria::expr()->contains('title', $query);
        }
        return Criteria::expr()->orX(
            Criteria::expr()->andX(
                Criteria::expr()->gte('start_date', $range['start']),
                Criteria::expr()->lt('start_date', $range['end']),
            ),
            Criteria::expr()->contains('title', $query),
        );
    }

    /**
     * Entities are not services, so `DateUtils` can never be injected into
     * `Termin`. It is therefore read from the global `WithUtilsCache`, and
     * this fails loudly if no service has warmed that cache yet.
     *
     * @return ?array{start:\DateTime, end:\DateTime}
     */
    private static function parseSearchDateRange(string $query): ?array {
        $date_utils = WithUtilsCache::get('dateUtils');
        if (!$date_utils instanceof DateUtils) {
            throw new \RuntimeException('Termin::getCriteriaForQuery() requires a warmed WithUtilsCache.');
        }
        return $date_utils->parseDateTimeRange($query);
    }

    public static function getEntityNameForStorage(): string {
        return 'termine';
    }

    public function getEntityIdForStorage(): string {
        return "{$this->getId()}";
    }
}
