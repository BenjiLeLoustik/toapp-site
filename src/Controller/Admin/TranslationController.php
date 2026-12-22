<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Activity\ActivityChanges;
use App\Activity\ActivityTracker;
use App\Controller\AdminBaseController;
use App\Form\Admin\Translation\TranslationCreateForm;
use App\Form\Admin\Translation\TranslationMessagesForm;
use App\Repository\WebsiteLocaleRepository;
use App\Shared\Enum\TextDirection;
use App\Shared\Pagination\Page;
use App\Shared\Translation\TranslationProgress;
use App\Shared\Translation\TranslationStorage;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/translations', name: 'translation_')]
#[IsGranted(AdminPermission::Translations->value)]
class TranslationController extends AdminBaseController
{
    private const PER_PAGE = 40;

    private const FILTER_MISSING = 'missing';

    private const DOMAIN_PATTERN = '[A-Za-z0-9_-]+';

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $languages = $this->get(TranslationProgress::class)->languages();
        $current = $request->query->getString('locale');

        if (!isset($languages[$current])) {
            $incomplete = array_filter($languages, static fn (array $language): bool => $language['enabled'] && $language['percent'] < 100);
            $current = (string) (array_key_first($incomplete) ?? $this->storage()->sourceLocale());
        }

        return $this->renderPage('translation/index.html.twig', [
            'rows' => $languages[$current]['domains'],
            'languages' => $languages,
            'current' => $current,
        ]);
    }

    #[Route('/undefined', name: 'undefined', methods: ['GET'])]
    public function undefined(): Response
    {
        return $this->renderPage('translation/undefined.html.twig', [
            'rows' => $this->storage()->undefined(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(TranslationCreateForm::class, [
            'domain' => $request->query->getString('domain'),
            'key' => $request->query->getString('key'),
        ]);

        if ($this->submit($form, $request, function (array $data): array {
            $error = $this->storage()->add((string) $data['domain'], trim((string) $data['key']), (string) $data['message']);

            if ($error === null) {
                $this->track((string) $data['domain'], $this->storage()->sourceLocale(), [], [trim((string) $data['key']) => (string) $data['message']]);
            }

            return $error === null ? [] : ['message' => $error];
        })) {
            $this->addFlash('success', 'translation.created');

            return $this->redirectToRoute('admin_translation_index');
        }

        return $this->renderPage('translation/create.html.twig', [
            'form' => $form,
            'locale' => $this->storage()->sourceLocale(),
        ]);
    }

    #[Route('/{locale}/{domain}', name: 'edit', methods: ['GET', 'POST'], requirements: ['locale' => self::LOCALE_PATTERN, 'domain' => self::DOMAIN_PATTERN])]
    public function edit(Request $request, string $locale, string $domain): Response
    {
        $query = trim($request->query->getString('q'));
        $filter = $request->query->getString('filter') === self::FILTER_MISSING ? self::FILTER_MISSING : '';
        $all = $this->storage()->messages($locale, $domain);
        $visible = $this->filter($filter === '' ? $all : $this->storage()->missing($locale, $domain), $query);
        $pages = max(1, (int) ceil(count($visible) / self::PER_PAGE));
        $page = min($this->pageNumber($request), $pages);
        $messages = $request->isMethod('POST')
            ? $this->submitted($request, $all)
            : array_slice($visible, ($page - 1) * self::PER_PAGE, self::PER_PAGE, true);
        $fields = [];

        foreach ($messages as $key => $message) {
            $fields[TranslationMessagesForm::field((string) $key)] = (string) $key;
        }

        $form = $this->createForm(
            TranslationMessagesForm::class,
            array_map(static fn (string $key): string => $messages[$key]['message'], $fields),
            ['messages' => $messages],
        );

        if ($this->submit($form, $request, function (array $data) use ($locale, $domain, $fields, $all): array {
            $changes = [];

            foreach ($fields as $field => $key) {
                $changes[$key] = (string) ($data[$field] ?? '');
            }

            $errors = [];

            foreach ($this->storage()->save($locale, $domain, $changes) as $key => $error) {
                $errors[TranslationMessagesForm::field((string) $key)] = $error;
            }

            if ($errors === []) {
                $this->track($domain, $locale, array_map(static fn (array $message): string => (string) $message['message'], $all), $changes);
            }

            return $errors;
        })) {
            $this->addFlash('success', 'translation.saved');

            return $this->redirectToRoute('admin_translation_edit', array_filter([
                'locale' => $locale,
                'domain' => $domain,
                'q' => $query,
                'filter' => $filter,
                'page' => $filter === '' && $page > 1 ? $page : null,
            ]));
        }

        return $this->renderPage('translation/edit.html.twig', [
            'form' => $form,
            'fields' => $fields,
            'messages' => $messages,
            'originals' => $this->storage()->original($this->storage()->sourceLocale(), $domain),
            'code' => $locale,
            'direction' => ($this->get(WebsiteLocaleRepository::class)->findOneByCode($locale)?->getDirection() ?? TextDirection::fromLocale($locale))->value,
            'codes' => $this->storage()->locales(),
            'disabled' => $this->storage()->disabledLocales(),
            'source' => $this->storage()->sourceLocale(),
            'domain' => $domain,
            'query' => $query,
            'filter' => $filter,
            'page' => new Page([], $page, $pages, count($visible), self::PER_PAGE),
        ]);
    }

    private function track(string $domain, string $locale, array $old, array $new): void
    {
        $changes = $this->get(ActivityChanges::class)->fromTexts($old, $new);

        if ($changes !== []) {
            $this->get(ActivityTracker::class)->note($domain, $locale, $changes);
        }
    }

    private function filter(array $messages, string $query): array
    {
        if ($query === '') {
            return $messages;
        }

        return array_filter(
            $messages,
            static fn (array $message, string|int $key): bool => mb_stripos($key . ' ' . $message['source'] . ' ' . $message['message'], $query) !== false,
            ARRAY_FILTER_USE_BOTH,
        );
    }

    private function submitted(Request $request, array $messages): array
    {
        $names = [];

        foreach ($request->request->all() as $values) {
            if (is_array($values)) {
                $names += $values;
            }
        }

        return array_filter(
            $messages,
            static fn (string|int $key): bool => array_key_exists(TranslationMessagesForm::field((string) $key), $names),
            ARRAY_FILTER_USE_KEY,
        );
    }

    private function storage(): TranslationStorage
    {
        return $this->get(TranslationStorage::class);
    }
}
