<?php

declare(strict_types=1);

namespace Olz\Tests\Fake\Entity;

use Olz\Entity\SolvResult;
use Olz\Tests\Fake\Entity\Common\FakeOlzRepository;

/**
 * @extends FakeOlzRepository<SolvResult>
 */
class FakeSolvResultRepository extends FakeOlzRepository {
    public string $olzEntityClass = SolvResult::class;
    public string $fakeOlzEntityClass = FakeSolvResult::class;

    /** @var array<int> */
    public array $deletedUnassignedResultsForEventUids = [];

    /** @return array<SolvResult> */
    public function findAll(): array {
        return [FakeSolvResult::defaultSolvResult()];
    }

    public function deleteUnassignedResultsForEvent(int $event_uid): void {
        $this->deletedUnassignedResultsForEventUids[] = $event_uid;
    }
}
