<?php

declare(strict_types=1);

namespace App\Profile;

use App\Entity\User;
use App\Entity\UserVote;
use App\Profile\Enum\UserVoteType;
use App\Repository\EstablishmentRepository;
use App\Repository\EventRepository;
use App\Repository\UserRepository;
use App\Repository\UserVoteRepository;
use App\Review\ReviewManager;
use App\Service\ImageStorage;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\User\UserLocation;
use NeoPHP\Component\Http\Request\UploadedFile;

class ProfileManager
{
    private const EVENT_LIMIT = 4;

    private const REVIEW_LIMIT = 10;

    private const AVATAR_DIRECTORY = 'uploads/avatars';

    private const AVATAR_SIZE = 400;

    private const BANNER_DIRECTORY = 'uploads/banners';

    private const BANNER_WIDTH = 1600;

    private const BANNER_HEIGHT = 500;

    public function __construct(
        private UserRepository $users,
        private UserVoteRepository $votes,
        private EventRepository $events,
        private ImageStorage $images,
        private ReviewManager $reviews,
        private UserLocation $location,
        private EstablishmentRepository $establishments,
    ) {
    }

    public function find(string $publicId): User
    {
        return $this->users->findOneBy(['publicId' => $publicId, 'deletedAt' => null])
            ?? throw new NotFoundException('profile.not_found');
    }

    public function overview(User $user, ?User $viewer): array
    {
        $own = $viewer !== null && $viewer->getId() === $user->getId();
        $attendance = $user->isAttendanceVisible();

        return [
            'user' => $user,
            'own' => $own,
            'popularity' => $this->votes->countLikes($user),
            'organizedCount' => $this->events->countHeldByOrganizer($user),
            'attendedCount' => $attendance ? $this->events->countAttendedBy($user) : null,
            'upcoming' => $this->events->findUpcomingByOrganizer($user, self::EVENT_LIMIT),
            'organized' => $this->events->findHeldByOrganizer($user, self::EVENT_LIMIT),
            'attended' => $attendance ? $this->events->findAttendedBy($user, self::EVENT_LIMIT) : [],
            'reviews' => $this->votes->findReviews($user, self::REVIEW_LIMIT),
            'establishments' => $this->establishments->findApprovedForOwner($user),
            'liked' => $viewer !== null && !$own && $this->votes->findVote($viewer, $user, UserVoteType::Popularity) !== null,
            'commonEvent' => $this->reviews->commonEvent($viewer, $user),
        ];
    }

    public function toggleLike(User $author, User $target): bool
    {
        if ($author->getId() === $target->getId()) {
            throw new BadRequestException('profile.own_vote');
        }

        $likes = $this->votes->findBy(['author' => $author, 'target' => $target, 'type' => UserVoteType::Popularity]);

        if ($likes !== []) {
            foreach ($likes as $like) {
                $this->votes->delete($like);
            }

            $this->votes->getOrm()->flush();

            return false;
        }

        $this->votes->save(
            (new UserVote())->setAuthor($author)->setTarget($target)->setType(UserVoteType::Popularity),
            true,
        );

        return true;
    }

    public function settings(User $user): array
    {
        return [
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            ...$this->location->data($user),
            'bio' => $user->getBio(),
            'attendanceVisible' => $user->isAttendanceVisible(),
        ];
    }

    public function update(User $user, array $data, ?UploadedFile $avatar, ?UploadedFile $banner): void
    {
        $replaced = [];

        $user
            ->setFirstName(trim($data['firstName']))
            ->setLastName(trim($data['lastName']))
            ->setBio($data['bio'] ?? null)
            ->setAttendanceVisible((bool) ($data['attendanceVisible'] ?? false));
        $this->location->apply($user, $data);

        if ($avatar !== null || ($data['removeAvatar'] ?? false)) {
            $replaced[self::AVATAR_DIRECTORY] = $user->getAvatarPath();
            $user->setAvatarPath($avatar === null ? null : $this->images->storeCropped($avatar, self::AVATAR_DIRECTORY, self::AVATAR_SIZE, self::AVATAR_SIZE));
        }

        if ($banner !== null || ($data['removeBanner'] ?? false)) {
            $replaced[self::BANNER_DIRECTORY] = $user->getBannerPath();
            $user->setBannerPath($banner === null ? null : $this->images->storeCropped($banner, self::BANNER_DIRECTORY, self::BANNER_WIDTH, self::BANNER_HEIGHT));
        }

        $this->users->save($user, true);

        foreach ($replaced as $directory => $path) {
            $this->images->remove($path, $directory);
        }
    }
}
