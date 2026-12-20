<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\MemoryComment;
use App\Entity\MemoryMedia;
use App\Entity\MemoryPost;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class MemoryCommentRepository extends AbstractRepository
{
    protected string $entityClass = MemoryComment::class;

    public function findForPosts(array $postIds): array
    {
        if ($postIds === []) {
            return [];
        }

        return $this->createQueryBuilder('c')
            ->leftJoin('c.author', 'a')
            ->addSelect('a')
            ->where('c.post IN (:posts)')
            ->andWhere('c.media IS NULL')
            ->setParameter('posts', $postIds)
            ->orderBy('c.id', 'ASC')
            ->getResult();
    }

    public function findAllForPosts(array $postIds): array
    {
        if ($postIds === []) {
            return [];
        }

        return $this->createQueryBuilder('c')
            ->leftJoin('c.author', 'a')
            ->addSelect('a')
            ->leftJoin('c.media', 'm')
            ->addSelect('m')
            ->where('c.post IN (:posts)')
            ->setParameter('posts', $postIds)
            ->orderBy('c.id', 'ASC')
            ->getResult();
    }

    public function findForThread(MemoryPost $post, ?MemoryMedia $media): array
    {
        $query = $this->createQueryBuilder('c')
            ->leftJoin('c.author', 'a')
            ->addSelect('a')
            ->where('c.post = :post')
            ->setParameter('post', $post)
            ->orderBy('c.id', 'ASC');

        if ($media === null) {
            $query->andWhere('c.media IS NULL');
        } else {
            $query->andWhere('c.media = :media')->setParameter('media', $media);
        }

        return $query->getResult();
    }

    public function countThread(MemoryPost $post, ?MemoryMedia $media): int
    {
        return (int) $this->getOrm()->getConnection()->fetchOne(
            'SELECT COUNT(id) FROM memory_comment WHERE post_id = ? AND ' . ($media === null ? 'media_id IS NULL' : 'media_id = ' . (int) $media->getId()),
            [$post->getId()],
        );
    }

    public function findOneForEvent(int $id, Event $event): ?MemoryComment
    {
        return $this->createQueryBuilder('c')
            ->join('c.post', 'p')
            ->addSelect('p')
            ->where('c.id = :id')
            ->andWhere('p.event = :event')
            ->setParameter('id', $id)
            ->setParameter('event', $event)
            ->getOneOrNullResult();
    }

    public function countByMedia(array $mediaIds): array
    {
        if ($mediaIds === []) {
            return [];
        }

        $counts = [];

        foreach ($this->getOrm()->getConnection()->fetchAllAssociative(
            'SELECT media_id AS media, COUNT(id) AS total FROM memory_comment WHERE media_id IN (' . implode(',', array_fill(0, count($mediaIds), '?')) . ') GROUP BY media_id',
            array_values($mediaIds),
        ) as $row) {
            $counts[(int) $row['media']] = (int) $row['total'];
        }

        return $counts;
    }
}
