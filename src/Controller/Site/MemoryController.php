<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\AjaxController;
use App\Controller\BaseController;
use App\Entity\Event;
use App\Entity\MemoryMedia;
use App\Entity\MemoryPost;
use App\Form\Memory\MemoryPostForm;
use App\Form\Memory\MemoryReportForm;
use App\Memory\Enum\MemoryTarget;
use App\Memory\MemoryAccess;
use App\Memory\MemoryFeed;
use App\Memory\MemoryManager;
use App\Memory\MemoryMediaStorage;
use App\Profile\Report\Enum\UserReportReason;
use App\Profile\Report\UserReportManager;
use App\Repository\MemoryCommentRepository;
use App\Repository\MemoryMediaRepository;
use App\Repository\MemoryPostRepository;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\ExceptionTranslator;
use Closure;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[IsGranted('IS_AUTHENTICATED')]
class MemoryController extends BaseController
{
    private const RECENT_MEDIA = 9;

    private const ALBUM_SIZE = 24;

    private const VISIBLE_MEMBERS = 5;

    #[Route('/memories', name: 'memory_index', methods: ['GET'])]
    public function index(): Response
    {
        $events = $this->access()->events($this->getUser());

        return $this->renderPage('memory/index.html.twig', [
            'events' => $events,
            'summary' => $this->get(MemoryPostRepository::class)->summarize(array_map(static fn (Event $event): ?int => $event->getId(), $events)),
        ]);
    }

    #[Route('/events/{slug}/memories', name: 'memory_show', methods: ['GET'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function show(Request $request, string $slug): Response
    {
        $event = $this->access()->event($slug, $this->getUser());
        $before = $request->query->getInt('before') ?: null;
        $page = $this->feed()->page($event, $this->getUser(), $before);

        if ($this->isAjax($request)) {
            return $this->json([
                'html' => $this->renderView('site/pages/memory/_items.html.twig', ['event' => $event, 'items' => $page['items']]),
                'next' => $page['next'] === null ? null : $this->generateUrl('memory_show', ['slug' => $slug, 'before' => $page['next']]),
            ]);
        }

        $members = $this->access()->members($event);

        return $this->renderPage('memory/show.html.twig', [
            'event' => $event,
            'items' => $page['items'],
            'next' => $page['next'],
            'before' => $before,
            'members' => $members,
            'visibleMembers' => self::VISIBLE_MEMBERS,
            'recent' => $this->recentMedia($event),
            'mentions' => array_map(static fn ($member): array => [
                'name' => $member->getFullName(),
                'avatar' => $member->getAvatarPath(),
            ], $members),
            'stats' => $this->get(MemoryPostRepository::class)->countMedia($event),
            'postForm' => $this->createForm(MemoryPostForm::class),
            'reportForm' => $this->createForm(MemoryReportForm::class),
            'reasons' => UserReportReason::cases(),
            'maxFiles' => MemoryMediaStorage::MAX_FILES,
            'media' => $request->query->getInt('media') ?: null,
        ]);
    }

    #[Route('/events/{slug}/memories', name: 'memory_create', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function create(Request $request, string $slug): Response
    {
        return $this->respond($request, $slug, function (Event $event) use ($request): array {
            $form = $this->createForm(MemoryPostForm::class);
            $form->handleRequest($request);

            if (!$form->isSubmitted()) {
                throw new BadRequestException('memory.post_empty');
            }

            if (!$form->isValid()) {
                $error = $form->getErrors(true)[0] ?? null;

                return [
                    'error' => $error === null ? $this->get(ExceptionTranslator::class)->translate(null) : $this->translate($error->getMessage(), $error->getParameters(), 'validators'),
                    'status' => 422,
                ];
            }

            $post = $this->manager()->publish($event, $this->getUser(), $form->get('content')->getData(), (array) $form->get('media')->getData());

            return [
                'flash' => 'memory.post.published',
                'anchor' => 'memory-post-' . $post->getId(),
                'html' => fn (): string => $this->renderView('site/pages/memory/_post.html.twig', [
                    'event' => $event,
                    'item' => $this->feed()->item($post, $this->getUser()),
                ]),
            ];
        });
    }

    #[Route('/events/{slug}/memories/album', name: 'memory_album', methods: ['GET'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function album(Request $request, string $slug): Response
    {
        return $this->respond($request, $slug, function (Event $event) use ($request, $slug): array {
            if ($request->query->getBoolean('recent')) {
                return [
                    'html' => fn (): string => $this->renderView('site/pages/memory/_recent.html.twig', ['event' => $event, 'recent' => $this->recentMedia($event)]),
                ];
            }

            $page = max(1, $request->query->getInt('page', 1));
            $media = $this->get(MemoryMediaRepository::class)->findRecent($event, self::ALBUM_SIZE + 1, ($page - 1) * self::ALBUM_SIZE);
            $more = count($media) > self::ALBUM_SIZE;

            return [
                'html' => fn (): string => $this->renderView('site/pages/memory/_album.html.twig', ['event' => $event, 'media' => array_slice($media, 0, self::ALBUM_SIZE)]),
                'next' => $more ? $this->generateUrl('memory_album', ['slug' => $slug, 'page' => $page + 1]) : null,
            ];
        });
    }

    #[Route('/events/{slug}/memories/{id}/thread', name: 'memory_thread', methods: ['GET'], requirements: ['slug' => self::SLUG_PATTERN, 'id' => '\d+'])]
    public function thread(Request $request, string $slug, int $id): Response
    {
        return $this->respond($request, $slug, function (Event $event) use ($request, $id): array {
            $post = $this->manager()->post($event, $id);
            $media = $request->query->getInt('media') ? $this->manager()->media($event, $request->query->getInt('media')) : null;

            return [
                'html' => fn (): string => $this->renderView('site/pages/memory/_thread.html.twig', [
                    'event' => $event,
                    'thread' => $this->feed()->thread($post, $media?->getPost()?->getId() === $post->getId() ? $media : null, $this->getUser()),
                    'full' => $request->query->getBoolean('full'),
                ]),
            ];
        });
    }

    #[Route('/events/{slug}/memories/{id}/comments', name: 'memory_comment', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN, 'id' => '\d+'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function comment(Request $request, string $slug, int $id): Response
    {
        return $this->respond($request, $slug, function (Event $event) use ($request, $id): array {
            $post = $this->manager()->post($event, $id);
            $mediaId = $request->request->getInt('media');
            $media = $mediaId ? $this->manager()->media($event, $mediaId) : null;

            if ($media !== null && $media->getPost()?->getId() !== $post->getId()) {
                $media = null;
            }

            $comment = $this->manager()->addComment($event, $this->getUser(), $post, $media, $request->request->getString('content'));

            return $this->counter($post, $comment->getMedia()) + [
                'anchor' => 'memory-comment-' . $comment->getId(),
                'html' => fn (): string => $this->renderView('site/pages/memory/_comment.html.twig', [
                    'event' => $event,
                    'entry' => $this->feed()->comment($comment, $this->getUser()),
                ]),
            ];
        });
    }

    #[Route('/events/{slug}/memories/react', name: 'memory_react', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function react(Request $request, string $slug): Response
    {
        return $this->respond($request, $slug, function (Event $event) use ($request): array {
            [$target] = $this->manager()->react($event, $this->getUser(), $request->request->getString('target'), $request->request->getString('type'));

            return [
                'target' => $target,
                'html' => fn (): string => $this->renderView('site/pages/memory/_reactions.html.twig', [
                    'event' => $event,
                    'reactions' => $this->feed()->describe($target, $this->getUser()),
                    'compact' => str_starts_with($target, MemoryTarget::Comment->value . ':'),
                ]),
            ];
        });
    }

    #[Route('/events/{slug}/memories/remove', name: 'memory_remove', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function remove(Request $request, string $slug): Response
    {
        return $this->respond($request, $slug, function (Event $event) use ($request): array {
            [$kind, $id] = $this->target($request->request->getString('target'));

            if ($kind === MemoryTarget::Post) {
                $this->manager()->deletePost($event, $this->getUser(), $this->manager()->post($event, $id));

                return ['flash' => 'memory.post.deleted', 'removed' => 'memory-post-' . $id];
            }

            if ($kind !== MemoryTarget::Comment) {
                throw new BadRequestException('memory.target_invalid');
            }

            $comment = $this->manager()->comment($event, $id);
            $post = $comment->getPost();
            $media = $comment->getMedia();
            $this->manager()->deleteComment($event, $this->getUser(), $comment);
            $result = ['flash' => 'memory.comment.deleted', 'removed' => 'memory-comment-' . $id] + $this->counter($post, $media);

            if ($media === null) {
                $entries = $this->feed()->thread($post, null, $this->getUser())['comments'];
                $result['more'] = count($entries) > MemoryFeed::VISIBLE_COMMENTS;
                $result['latest'] = implode('', array_map(fn (array $entry): string => $this->renderView('site/pages/memory/_comment.html.twig', [
                    'event' => $event,
                    'entry' => $entry,
                ]), array_slice($entries, -MemoryFeed::VISIBLE_COMMENTS)));
            }

            return $result;
        });
    }

    #[Route('/events/{slug}/memories/report', name: 'memory_report', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function report(Request $request, string $slug): Response
    {
        return $this->respond($request, $slug, function (Event $event) use ($request): array {
            $form = $this->createForm(MemoryReportForm::class);
            $form->handleRequest($request);

            if (!$form->isSubmitted() || !$form->isValid()) {
                throw new BadRequestException('report.invalid');
            }

            $data = $form->getData();
            [$kind, $id] = $this->target((string) $data['target']);
            $comment = $kind === MemoryTarget::Comment ? $this->manager()->comment($event, $id) : null;
            $post = $comment?->getPost() ?? ($kind === MemoryTarget::Post ? $this->manager()->post($event, $id) : throw new BadRequestException('memory.target_invalid'));
            $anchor = $comment !== null ? 'memory-comment-' . $comment->getId() : 'memory-post-' . $post->getId();

            $this->get(UserReportManager::class)->submitMemory($this->getUser(), $post, $comment, $data, $this->manager()->url($event, $anchor, $post, $comment?->getMedia()));

            return ['flash' => 'memory.report.sent'];
        });
    }

    private function respond(Request $request, string $slug, Closure $action): Response
    {
        $ajax = $this->isAjax($request);

        try {
            $result = $action($this->access()->event($slug, $this->getUser()));
        } catch (AppException $exception) {
            $message = $this->get(ExceptionTranslator::class)->translate($exception);

            if ($ajax) {
                return $this->json(['error' => $message], $exception->getStatusCode());
            }

            $this->addFlash('danger', $message);

            return $this->redirectToRoute('memory_show', ['slug' => $slug]);
        }

        if (isset($result['error'])) {
            if ($ajax) {
                return $this->json(['error' => $result['error']], $result['status'] ?? 400);
            }

            $this->addFlash('danger', $result['error']);

            return $this->redirectToRoute('memory_show', ['slug' => $slug]);
        }

        if ($ajax) {
            $data = array_diff_key($result, ['flash' => true, 'anchor' => true]);

            if (isset($data['html']) && $data['html'] instanceof Closure) {
                $data['html'] = $data['html']();
            }

            return $this->json($data);
        }

        if (isset($result['flash'])) {
            $this->addFlash('success', $result['flash']);
        }

        return $this->redirect($this->generateUrl('memory_show', ['slug' => $slug]) . (isset($result['anchor']) ? '#' . $result['anchor'] : ''));
    }

    private function recentMedia(Event $event): array
    {
        return $this->get(MemoryMediaRepository::class)->findRecent($event, self::RECENT_MEDIA);
    }

    private function target(string $value): array
    {
        [$kind, $id] = array_pad(explode(':', $value, 2), 2, '');

        return [MemoryTarget::tryFrom($kind) ?? throw new BadRequestException('memory.target_invalid'), (int) $id];
    }

    private function counter(MemoryPost $post, ?MemoryMedia $media): array
    {
        $count = $this->get(MemoryCommentRepository::class)->countThread($post, $media);

        return [
            'thread' => MemoryTarget::Post->key((int) $post->getId()) . ($media !== null ? '/' . MemoryTarget::Media->key((int) $media->getId()) : ''),
            'count' => $count,
            'counter' => $this->translate('memory.comments.count', ['count' => $count]),
        ];
    }

    private function isAjax(Request $request): bool
    {
        return $request->headers->get('X-Requested-With') === 'XMLHttpRequest';
    }

    private function access(): MemoryAccess
    {
        return $this->get(MemoryAccess::class);
    }

    private function feed(): MemoryFeed
    {
        return $this->get(MemoryFeed::class);
    }

    private function manager(): MemoryManager
    {
        return $this->get(MemoryManager::class);
    }
}
