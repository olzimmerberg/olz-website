<?php

declare(strict_types=1);

namespace Olz\Tests\Fake\Entity;

use Olz\Entity\SolvEvent;
use Olz\Tests\Fake\Entity\Common\Date;
use Olz\Tests\Fake\Entity\Common\FakeEntity;

/**
 * @extends FakeEntity<SolvEvent>
 */
class FakeSolvEvent extends FakeEntity {
    public static function minimal(bool $fresh = false): SolvEvent {
        return self::getFake(
            $fresh,
            function () {
                $entity = new SolvEvent();
                $entity->setId(12);
                $entity->setSolvUid(12);
                $entity->setSolvId(null);
                $entity->setFixtureType('');
                $entity->setDate(new Date('1970-01-01'));
                $entity->setEndDate(null);
                $entity->setDuration(-1);
                $entity->setKind('');
                $entity->setDayNight('');
                $entity->setNational(-1);
                $entity->setRegion('');
                $entity->setType('');
                $entity->setName("");
                $entity->setLink('');
                $entity->setClub('');
                $entity->setMap('');
                $entity->setLocation('');
                $entity->setCoordX(-1);
                $entity->setCoordY(-1);
                $entity->setDeadline(null);
                $entity->setEntryportal('');
                $entity->setDistance('');
                $entity->setTerrain('');
                $entity->setFormat('');
                $entity->setChampionship('');
                $entity->setIsRanking(-1);
                $entity->setGroupedWith('');
                $entity->setSponsors('');
                $entity->setResultLists('');
                $entity->setStartLists('');
                $entity->setRankLink(null);
                $entity->setLastModification(new \DateTime('2020-01-11 21:43:58'));
                return $entity;
            }
        );
    }

    public static function empty(bool $fresh = false): SolvEvent {
        return self::getFake(
            $fresh,
            function () {
                $entity = new SolvEvent();
                $entity->setId(123);
                $entity->setSolvUid(123);
                $entity->setSolvId(null);
                $entity->setFixtureType('');
                $entity->setDate(new Date('1970-01-01'));
                $entity->setEndDate(null);
                $entity->setDuration(0);
                $entity->setKind('');
                $entity->setDayNight('');
                $entity->setNational(0);
                $entity->setRegion('');
                $entity->setType('');
                $entity->setName("");
                $entity->setLink('');
                $entity->setClub('');
                $entity->setMap('');
                $entity->setLocation('');
                $entity->setCoordX(0);
                $entity->setCoordY(0);
                $entity->setDeadline(new Date('1970-01-01'));
                $entity->setEntryportal('');
                $entity->setDistance('');
                $entity->setTerrain('');
                $entity->setFormat('');
                $entity->setChampionship('');
                $entity->setIsRanking(0);
                $entity->setGroupedWith('');
                $entity->setSponsors('');
                $entity->setResultLists('');
                $entity->setStartLists('');
                $entity->setRankLink(null);
                $entity->setLastModification(new \DateTime('1970-01-01 00:00:00'));
                return $entity;
            }
        );
    }

    public static function maximal(bool $fresh = false): SolvEvent {
        return self::getFake(
            $fresh,
            function () {
                $entity = new SolvEvent();
                $entity->setId(1234);
                $entity->setSolvUid(1234);
                $entity->setSolvId('id-maximal');
                $entity->setFixtureType('race');
                $entity->setDate(new Date('2020-03-13'));
                $entity->setEndDate(new Date('2020-03-15'));
                $entity->setDuration(3);
                $entity->setKind('foot');
                $entity->setDayNight('day');
                $entity->setNational(0);
                $entity->setRegion('zhsh');
                $entity->setType('*1');
                $entity->setName("Fake Event");
                $entity->setLink('https://staging.olzimmerberg.ch/');
                $entity->setClub('OL Zimmerberg');
                $entity->setMap('Landforst');
                $entity->setLocation('Pumpispitz');
                $entity->setCoordX(684376);
                $entity->setCoordY(236945);
                $entity->setDeadline(new Date('2020-03-13'));
                $entity->setEntryportal('pico-events');
                $entity->setDistance('long');
                $entity->setTerrain('forest');
                $entity->setFormat('individual');
                $entity->setChampionship('national_a');
                $entity->setIsRanking(1);
                $entity->setGroupedWith('');
                $entity->setSponsors('OLZ');
                $entity->setResultLists('result-list-1');
                $entity->setStartLists('start-list-1');
                $entity->setRankLink(null);
                $entity->setLastModification(new \DateTime('2020-01-11 21:43:58'));
                return $entity;
            }
        );
    }

    public static function defaultSolvEvent(bool $fresh = false): SolvEvent {
        return self::getFake(
            $fresh,
            function () {
                $entity = new SolvEvent();
                $entity->setId(1);
                $entity->setSolvUid(1);
                $entity->setSolvId('id-default');
                $entity->setFixtureType('race');
                $entity->setDate(new Date('2020-03-13'));
                $entity->setEndDate(new Date('2020-03-13'));
                $entity->setDuration(1);
                $entity->setKind('foot');
                $entity->setDayNight('day');
                $entity->setNational(0);
                $entity->setRegion('zhsh');
                $entity->setType('*1');
                $entity->setName("Fake Event");
                $entity->setLink('https://staging.olzimmerberg.ch/');
                $entity->setClub('OL Zimmerberg');
                $entity->setMap('Landforst');
                $entity->setLocation('Pumpispitz');
                $entity->setCoordX(684376);
                $entity->setCoordY(236945);
                $entity->setDeadline(null);
                $entity->setEntryportal('pico-events');
                $entity->setDistance('');
                $entity->setTerrain('');
                $entity->setFormat('');
                $entity->setChampionship('');
                $entity->setIsRanking(0);
                $entity->setGroupedWith('');
                $entity->setSponsors('');
                $entity->setResultLists('');
                $entity->setStartLists('');
                $entity->setRankLink(null);
                $entity->setLastModification(new \DateTime('2020-01-11 21:43:58'));
                return $entity;
            }
        );
    }

    public static function withResults(bool $fresh = false): SolvEvent {
        return self::getFake(
            $fresh,
            function () {
                $entity = self::defaultSolvEvent(true);
                $entity->setId(20202);
                $entity->setSolvUid(20202);
                $entity->setSolvId('id-mod');
                $entity->setName('Event with results');
                $entity->setRankLink('https://o-l.ch?rang=1235');
                $entity->setLastModification(new \DateTime('2020-01-11 21:48:36'));
                return $entity;
            }
        );
    }

    public static function withoutResults(bool $fresh = false): SolvEvent {
        return self::getFake(
            $fresh,
            function () {
                $entity = self::defaultSolvEvent(true);
                $entity->setId(20201);
                $entity->setSolvUid(20201);
                $entity->setSolvId('id-old');
                $entity->setName('Event without results');
                $entity->setLastModification(new \DateTime('2020-01-11 21:36:48'));
                return $entity;
            }
        );
    }
}
