<?php

declare(strict_types=1);

namespace Olz\Tests\Fake\Entity\Termine;

use Olz\Entity\Termine\Termin;
use Olz\Entity\Termine\TerminLabel;
use Olz\Entity\Termine\TerminLocation;
use Olz\Entity\Termine\TerminTemplate;
use Olz\Tests\Fake\Entity\Common\Date;
use Olz\Tests\Fake\Entity\Common\FakeEntity;
use Olz\Tests\Fake\Entity\Common\FakeOlzEntity;
use Olz\Tests\Fake\Entity\Common\Time;
use Olz\Tests\Fake\Entity\Users\FakeUser;

/**
 * @extends FakeEntity<Termin>
 */
class FakeTermin extends FakeEntity {
    public static function default(bool $fresh = false): Termin {
        return self::getFake(
            $fresh,
            function () {
                $termin_template = new TerminTemplate();
                $termin_template->setId(123451);
                $organizer_user = FakeUser::maximal();
                $termin_label_1 = new TerminLabel();
                $termin_label_1->setId(123453);
                $termin_label_1->setIdent('training');
                $termin_label_2 = new TerminLabel();
                $termin_label_2->setId(123454);
                $termin_label_2->setIdent('weekends');
                $termin_location = new TerminLocation();
                $termin_location->setId(123455);
                $entity = new Termin();
                FakeOlzEntity::maximal($entity);
                $entity->setId(12345);
                $entity->setFromTemplate($termin_template);
                $entity->setStartDate(new Date('2020-03-13'));
                $entity->setStartTime(new Time('19:30:00'));
                $entity->setEndDate(new Date('2020-03-16'));
                $entity->setEndTime(new Time('12:00:00'));
                $entity->setTitle("Fake default title!");
                $entity->setText("Fake default content");
                $entity->setDocumentation("Fake default documentation");
                $entity->setOrganizerUser($organizer_user);
                $entity->clearLabels();
                $entity->addLabel($termin_label_1);
                $entity->addLabel($termin_label_2);
                $entity->setLocation($termin_location);
                $entity->setLatitude(null);
                $entity->setLongitude(null);
                $entity->setDeadline(new \DateTime('2020-03-13 18:00:00'));
                $entity->setShouldPromote(false);
                $entity->setSolvId(null);
                $entity->setSolvEvent(null);
                $entity->setNewsletter(true);
                $entity->setParentTermin(null);
                $entity->setImageIds(['image__________________1.jpg']);
                return $entity;
            }
        );
    }

    public static function minimal(bool $fresh = false): Termin {
        return self::getFake(
            $fresh,
            function () {
                $entity = new Termin();
                FakeOlzEntity::minimal($entity);
                $entity->setId(12);
                $entity->setFromTemplate(null);
                $entity->setStartDate(new Date('2020-03-13'));
                $entity->setStartTime(null);
                $entity->setEndDate(null);
                $entity->setEndTime(null);
                $entity->setTitle("Fake title!");
                $entity->setText("");
                $entity->setDocumentation("");
                $entity->setOrganizerUser(null);
                $entity->setLocation(null);
                $entity->setLatitude(null);
                $entity->setLongitude(null);
                $entity->setDeadline(null);
                $entity->setShouldPromote(false);
                $entity->setSolvId(null);
                $entity->setSolvEvent(null);
                $entity->setNewsletter(false);
                $entity->setParentTermin(null);
                $entity->setImageIds([]);
                return $entity;
            }
        );
    }

    public static function empty(bool $fresh = false): Termin {
        return self::getFake(
            $fresh,
            function () {
                $entity = new Termin();
                FakeOlzEntity::empty($entity);
                $entity->setId(123);
                $entity->setFromTemplate(null);
                $entity->setStartDate(new Date('0000-01-01'));
                $entity->setStartTime(new Time('00:00:00'));
                $entity->setEndDate(new Date('0000-01-01'));
                $entity->setEndTime(new Time('00:00:00'));
                $entity->setTitle("Cannot be empty");
                $entity->setText("");
                $entity->setDocumentation("");
                $entity->setOrganizerUser(null);
                $entity->clearLabels();
                $entity->setLocation(null);
                $entity->setLatitude(0);
                $entity->setLongitude(0);
                $entity->setDeadline(new \DateTime('0000-01-01 00:00:00'));
                $entity->setShouldPromote(false);
                $entity->setSolvId(0);
                $entity->setSolvEvent(null);
                $entity->setNewsletter(false);
                $entity->setParentTermin(null);
                $entity->setImageIds([]);
                return $entity;
            }
        );
    }

    public static function maximal(bool $fresh = false): Termin {
        return self::getFake(
            $fresh,
            function () {
                $termin_template = new TerminTemplate();
                $termin_template->setId(12341);
                $organizer_user = FakeUser::maximal();
                $termin_label_1 = new TerminLabel();
                $termin_label_1->setId(12343);
                $termin_label_1->setIdent('training');
                $termin_label_2 = new TerminLabel();
                $termin_label_2->setId(12344);
                $termin_label_2->setIdent('weekends');
                $termin_location = new TerminLocation();
                $termin_location->setId(12345);
                $termin = new Termin();
                $termin->setId(12346);
                $entity = new Termin();
                FakeOlzEntity::maximal($entity);
                $entity->setId(1234);
                $entity->setFromTemplate($termin_template);
                $entity->setStartDate(new Date('2020-03-13'));
                $entity->setStartTime(new Time('19:30:00'));
                $entity->setEndDate(new Date('2020-03-16'));
                $entity->setEndTime(new Time('12:00:00'));
                $entity->setTitle("Fake title!");
                $entity->setText("Fake content");
                $entity->setDocumentation("Fake documentation");
                $entity->setOrganizerUser($organizer_user);
                $entity->clearLabels();
                $entity->addLabel($termin_label_1);
                $entity->addLabel($termin_label_2);
                $entity->setLocation($termin_location);
                $entity->setLatitude(47.2);
                $entity->setLongitude(8.6);
                $entity->setDeadline(new \DateTime('2020-03-13 18:00:00'));
                $entity->setShouldPromote(true);
                $entity->setSolvId(1234);
                $entity->setSolvEvent(null);
                $entity->setNewsletter(true);
                $entity->setParentTermin($termin);
                $entity->setImageIds(['image__________________1.jpg', 'image__________________2.png']);
                return $entity;
            }
        );
    }
}
