<?php

namespace Olz\Repository;

use Olz\Entity\SolvResult;
use Olz\Repository\Common\OlzRepository;

/**
 * @extends OlzRepository<SolvResult>
 */
class SolvResultRepository extends OlzRepository {
    protected string $entityClass = SolvResult::class;

    /** @return array<SolvResult> */
    public function getUnassignedSolvResults(): array {
        $dql = "SELECT sr FROM {$this->entityClass} sr WHERE sr.person = '0'";
        $query = $this->getEntityManager()->createQuery($dql);
        return $query->getResult();
    }

    /** @return array<array{person: int, name: string, birth_year: string, domicile: string}> */
    public function getAllAssignedSolvResultPersonData(): array {
        $dql = "
            SELECT DISTINCT
                sr.person,
                sr.name,
                sr.birth_year,
                sr.domicile
            FROM {$this->entityClass} sr
            WHERE sr.person != '0'
        ";
        $query = $this->getEntityManager()->createQuery($dql);
        return $query->getResult();
    }

    public function getExactPersonId(SolvResult $solv_result): int {
        $dql = "
            SELECT sr.person
            FROM {$this->entityClass} sr
            WHERE
                sr.name = :name
                AND sr.birth_year = :birth_year
                AND sr.domicile = :domicile
                AND sr.person != '0'
        ";
        $query = $this->getEntityManager()->createQuery($dql);
        $query->setParameters([
            'name' => $solv_result->getName(),
            'birth_year' => $solv_result->getBirthYear(),
            'domicile' => $solv_result->getDomicile(),
        ]);
        $query->setMaxResults(1);
        try {
            $person_id = $query->getSingleScalarResult();
            return intval($person_id);
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function mergePerson(int $old_person_id, int $new_person_id): mixed {
        $sane_old_id = intval($old_person_id);
        $sane_new_id = intval($new_person_id);
        $dql = "
            UPDATE {$this->entityClass} sr
            SET sr.person = '{$sane_new_id}'
            WHERE sr.person = '{$sane_old_id}'
        ";
        $query = $this->getEntityManager()->createQuery($dql);
        return $query->execute();
    }

    public function deleteUnassignedResultsForEvent(int $event_uid): mixed {
        $sane_event_uid = intval($event_uid);
        $dql = "
            DELETE {$this->entityClass} sr
            WHERE sr.event = '{$sane_event_uid}'
            AND sr.person = '0'
        ";
        $query = $this->getEntityManager()->createQuery($dql);
        return $query->execute();
    }

    public function solvPersonHasResults(int $id): bool {
        $sane_id = intval($id);
        $dql = "
            SELECT COUNT(sr.id)
            FROM {$this->entityClass} sr
            WHERE sr.person = '{$sane_id}'";
        $query = $this->getEntityManager()->createQuery($dql);
        try {
            $count = $query->getSingleScalarResult();
            return intval($count) > 0;
        } catch (\Exception $e) {
            return false;
        }
    }
}
