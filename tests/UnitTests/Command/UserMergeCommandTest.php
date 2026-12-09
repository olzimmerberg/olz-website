<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Command;

use Olz\Command\UserMergeCommand;
use Olz\Common\Utils\WithUtilsCache;
use Olz\Entity\AccessToken;
use Olz\Entity\Anmelden\Booking;
use Olz\Entity\Anniversary\RunRecord;
use Olz\Entity\Common\OlzEntity;
use Olz\Entity\ForwardedEmail;
use Olz\Entity\Members\Member;
use Olz\Entity\News\NewsEntry;
use Olz\Entity\News\NewsReaction;
use Olz\Entity\NotificationSubscription;
use Olz\Entity\Quiz\SkillLevel;
use Olz\Entity\StravaLink;
use Olz\Entity\TelegramLink;
use Olz\Entity\Termine\Termin;
use Olz\Entity\Termine\TerminNotification;
use Olz\Entity\Termine\TerminNotificationTemplate;
use Olz\Entity\Termine\TerminReaction;
use Olz\Entity\Termine\TerminTemplate;
use Olz\Entity\Users\User;
use Olz\Tests\Fake\Entity\Common\FakeOlzRepository;
use Olz\Tests\Fake\Entity\FakeTelegramLink;
use Olz\Tests\Fake\Entity\Users\FakeUser;
use Olz\Tests\Fake\FakeEntityManager;
use Olz\Tests\Fake\FakeEntityUtils;
use Olz\Tests\UnitTests\Common\UnitTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * The generic `OlzEntity` loop of the merge command would touch every entity
 * class, including some whose repositories are not fully mocked. Restricting
 * the list keeps this test focused on a representative class (`Member`).
 */
class TestOnlyUserMergeCommandEntityUtils extends FakeEntityUtils {
    /** @return array<class-string<OlzEntity>> */
    public function olzEntityClasses(): array {
        return [Member::class];
    }
}

/**
 * `FakeTelegramLinkRepository::findBy` throws for unmocked user IDs, so the
 * merge test uses an empty repository instead.
 *
 * @extends FakeOlzRepository<TelegramLink>
 */
class TestOnlyUserMergeCommandEmptyTelegramLinkRepository extends FakeOlzRepository {
    public string $olzEntityClass = TelegramLink::class;
    public string $fakeOlzEntityClass = FakeTelegramLink::class;

    /** @return array<TelegramLink> */
    public function findBy(array $criteria, ?array $orderBy = null, $limit = null, $offset = null): array {
        return [];
    }
}

/**
 * @internal
 *
 * @covers \Olz\Command\UserMergeCommand
 */
final class UserMergeCommandTest extends UnitTestCase {
    public function testUserMergeCommand(): void {
        $entity_manager = WithUtilsCache::get('entityManager');
        assert($entity_manager instanceof FakeEntityManager);
        WithUtilsCache::set('entityUtils', new TestOnlyUserMergeCommandEntityUtils());
        $entity_manager->repositories[TelegramLink::class] = new TestOnlyUserMergeCommandEmptyTelegramLinkRepository($entity_manager);

        $target_user = FakeUser::minimal(); // id 12
        $source_user = FakeUser::empty(); // id 123

        // Repositories that are queried but must not report any match.
        $no_match_classes = [
            NewsEntry::class,
            NotificationSubscription::class,
            StravaLink::class,
            AccessToken::class,
            TerminNotification::class,
            TerminNotificationTemplate::class,
            Booking::class,
            SkillLevel::class,
        ];
        foreach ($no_match_classes as $class) {
            $repo = $entity_manager->repositories[$class];
            assert($repo instanceof FakeOlzRepository);
            $repo->entitiesToBeFoundForQuery = fn (array $criteria): array => [];
        }

        // Records that must be re-pointed from the source to the target user.
        $member = new Member();
        $member->setId(501);
        $member->setIdent('10000501');
        $member->setData('{}');
        $member->setUpdates(null);
        $member->setCreatedAt(new \DateTime('2006-01-13 18:43:36'));
        $member->setDeletedAt(new \DateTime('2020-03-13 18:43:36'));
        $member->setDeletedByUser($source_user);
        $member->setUser($source_user);

        $forwarded_email = new ForwardedEmail();
        $forwarded_email->setId(601);
        $forwarded_email->setRecipientUser($source_user);

        $run_record = new RunRecord();
        $run_record->setId(701);
        $run_record->setUser($source_user);

        $news_reaction = new NewsReaction();
        $news_reaction->setId(801);
        $news_reaction->setUser($source_user);

        $termin_reaction = new TerminReaction();
        $termin_reaction->setId(901);
        $termin_reaction->setUser($source_user);

        $termin = new Termin();
        $termin->setId(1001);
        $termin->setOrganizerUser($source_user);

        $termin_template = new TerminTemplate();
        $termin_template->setId(1101);
        $termin_template->setOrganizerUser($source_user);

        $this->mockUserRelation($entity_manager, Member::class, ['user', 'deleted_by_user'], [$member], $source_user);
        $this->mockUserRelation($entity_manager, ForwardedEmail::class, ['recipient_user'], [$forwarded_email], $source_user);
        $this->mockUserRelation($entity_manager, RunRecord::class, ['user'], [$run_record], $source_user);
        $this->mockUserRelation($entity_manager, NewsReaction::class, ['user'], [$news_reaction], $source_user);
        $this->mockUserRelation($entity_manager, TerminReaction::class, ['user'], [$termin_reaction], $source_user);
        $this->mockUserRelation($entity_manager, Termin::class, ['organizer_user'], [$termin], $source_user);
        $this->mockUserRelation($entity_manager, TerminTemplate::class, ['organizer_user'], [$termin_template], $source_user);

        $command = new UserMergeCommand();
        $input = new ArrayInput(['target' => $target_user->getId(), 'source' => $source_user->getId()]);
        $output = new BufferedOutput();

        $result = $command->run($input, $output);

        $this->assertSame(Command::SUCCESS, $result);
        $this->assertTrue($entity_manager->flushed);

        $this->assertSame($target_user->getId(), $member->getUser()?->getId());
        $this->assertSame($target_user->getId(), $member->getDeletedByUser()?->getId());
        $this->assertSame($target_user->getId(), $forwarded_email->getRecipientUser()?->getId());
        $this->assertSame($target_user->getId(), $run_record->getUser()?->getId());
        $this->assertSame($target_user->getId(), $news_reaction->getUser()->getId());
        $this->assertSame($target_user->getId(), $termin_reaction->getUser()->getId());
        $this->assertSame($target_user->getId(), $termin->getOrganizerUser()?->getId());
        $this->assertSame($target_user->getId(), $termin_template->getOrganizerUser()?->getId());
    }

    /**
     * @param class-string  $entity_class
     * @param array<string> $fields
     * @param array<object> $entities
     */
    private function mockUserRelation(
        FakeEntityManager $entity_manager,
        string $entity_class,
        array $fields,
        array $entities,
        User $source_user,
    ): void {
        $repo = $entity_manager->repositories[$entity_class];
        assert($repo instanceof FakeOlzRepository);
        $repo->entitiesToBeFoundForQuery = function (array $criteria) use ($fields, $entities, $source_user): array {
            foreach ($fields as $field) {
                $value = $criteria[$field] ?? null;
                if ($value instanceof User && $value->getId() === $source_user->getId()) {
                    return $entities;
                }
            }
            return [];
        };
    }
}
