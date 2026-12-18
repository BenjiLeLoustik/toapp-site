<?php

declare(strict_types=1);

namespace App\Newsletter;

use App\Entity\Newsletter;
use App\Entity\NewsletterSubscriber;
use App\Entity\NewsletterTranslation;
use App\Mailer\AppMailer;
use App\Shared\Translation\ContentLocales;
use App\Website\WebsiteContext;
use Closure;
use NeoPHP\Component\Mailer\Exception\MailerException;
use NeoPHP\Component\Mailer\Mime\Email;
use NeoPHP\Component\Routing\RoutingManagerInterface;
use NeoPHP\Component\View\ViewManagerInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class NewsletterMailer
{
    private array $contents = [];

    public function __construct(
        private AppMailer $mailer,
        private ViewManagerInterface $view,
        private TranslationManagerInterface $translator,
        private RoutingManagerInterface $routing,
        private WebsiteContext $website,
        private ContentLocales $locales,
        private EmailMarkdown $markdown,
    ) {
    }

    public function welcome(NewsletterSubscriber $subscriber): bool
    {
        return $this->inLocale($subscriber->getLocale(), function () use ($subscriber): bool {
            $values = ['site' => $this->website->name()];
            $subject = $this->translator->translate('email.newsletter.welcome.subject', $values);
            $content = $this->translator->translate('email.newsletter.welcome.content', $values);
            $home = $this->routing->generate('home_index', [], true);

            return $this->deliver($this->personalize(
                (new Email())
                    ->subject($subject)
                    ->html($this->view->render('emails/newsletter/welcome.html.twig', [
                        'title' => $subject,
                        'message' => $content,
                        'actionUrl' => $home,
                        'unsubscribeUrl' => $this->unsubscribeUrl($subscriber),
                    ])),
                $subscriber,
                $content . "\n\n" . $home,
            ));
        });
    }

    public function digest(NewsletterSubscriber $subscriber, array $selection): bool
    {
        $locale = $this->website->findLocale($subscriber->getLocale()) !== null ? $subscriber->getLocale() : $this->locales->source();

        return $this->inLocale($locale, function () use ($subscriber, $selection): bool {
            $city = $selection['near'] ? $selection['locality']->getName() : null;
            $values = ['site' => $this->website->name(), 'city' => (string) $city, 'count' => count($selection['events'])];
            $subject = $this->translator->translate($city === null ? 'email.newsletter.digest.subject' : 'email.newsletter.digest.subject_city', $values);
            $intro = $this->translator->translate(match (true) {
                $city !== null => 'email.newsletter.digest.intro_city',
                $selection['locality'] !== null => 'email.newsletter.digest.intro_none_nearby',
                default => 'email.newsletter.digest.intro',
            }, [...$values, 'nearby' => (string) $selection['locality']?->getName()]);
            $url = $this->routing->generate('event_index', $selection['query'], true);
            $manageUrl = $this->routing->generate('newsletter_show', ['token' => $subscriber->getToken()], true);
            $lines = array_map(
                fn (array $item): string => '- ' . $item['event']->getTitle() . ' : ' . $this->routing->generate('event_show', ['slug' => $item['event']->getSlug()], true),
                $selection['events'],
            );

            return $this->deliver($this->personalize(
                (new Email())
                    ->subject($subject)
                    ->html($this->view->render('emails/newsletter/digest.html.twig', [
                        'title' => $subject,
                        'intro' => $intro,
                        'events' => $selection['events'],
                        'actionUrl' => $url,
                        'manageUrl' => $manageUrl,
                        'hasCity' => $selection['locality'] !== null,
                        'unsubscribeUrl' => $this->unsubscribeUrl($subscriber),
                    ])),
                $subscriber,
                $intro . "\n\n" . implode("\n", $lines) . "\n\n" . $url,
            ));
        });
    }

    public function send(Newsletter $newsletter, NewsletterSubscriber $subscriber): bool
    {
        $locale = $this->localeFor($newsletter, $subscriber->getLocale());
        $translation = $this->translation($newsletter, $locale);

        return $this->inLocale($locale, fn (): bool => $this->deliver($this->personalize(
            (new Email())
                ->subject($translation->getSubject())
                ->html($this->html($translation, $this->unsubscribeUrl($subscriber))),
            $subscriber,
            $translation->getContent(),
        )));
    }

    public function test(Newsletter $newsletter, string $locale, string $email): bool
    {
        $locale = $this->localeFor($newsletter, $locale);
        $translation = $this->translation($newsletter, $locale);

        return $this->inLocale($locale, fn (): bool => $this->deliver(
            (new Email())
                ->to($email)
                ->subject($this->translator->translate('email.newsletter.test', ['subject' => $translation->getSubject()]))
                ->html($this->html($translation))
                ->text($translation->getContent()),
        ));
    }

    public function preview(Newsletter $newsletter, string $locale): string
    {
        $locale = $this->localeFor($newsletter, $locale);

        return $this->inLocale($locale, fn (): string => $this->html($this->translation($newsletter, $locale)));
    }

    public function localeFor(Newsletter $newsletter, string $locale): string
    {
        return $newsletter->getTranslation($locale) !== null && $this->website->findLocale($locale) !== null
            ? $locale
            : $this->locales->source();
    }

    private function translation(Newsletter $newsletter, string $locale): NewsletterTranslation
    {
        return $newsletter->translate($locale);
    }

    private function html(NewsletterTranslation $translation, ?string $unsubscribeUrl = null): string
    {
        $key = spl_object_id($translation);

        return $this->view->render('emails/newsletter/message.html.twig', [
            'title' => $translation->getSubject(),
            'preheader' => $translation->getPreheader(),
            'content' => $this->contents[$key] ??= $this->markdown->render($translation->getContent()),
            'unsubscribeUrl' => $unsubscribeUrl,
        ]);
    }

    private function personalize(Email $email, NewsletterSubscriber $subscriber, string $text): Email
    {
        $url = $this->unsubscribeUrl($subscriber);

        return $email
            ->to($subscriber->getEmail())
            ->text($text . "\n\n" . $this->translator->translate('email.newsletter.unsubscribe') . ' : ' . $url)
            ->addHeader('List-Unsubscribe', '<' . $url . '>')
            ->addHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
    }

    private function unsubscribeUrl(NewsletterSubscriber $subscriber): string
    {
        return $this->routing->generate('newsletter_show', ['token' => $subscriber->getToken()], true);
    }

    private function deliver(Email $email): bool
    {
        $contact = (string) $this->website->replyEmail();

        if ($contact !== '') {
            $email->replyTo($contact);
        }

        try {
            $this->mailer->send($email);
        } catch (MailerException) {
            return false;
        }

        return true;
    }

    private function inLocale(string $locale, Closure $callback): mixed
    {
        $previous = $this->translator->getLocale();
        $this->translator->setLocale($locale);

        try {
            return $callback();
        } finally {
            $this->translator->setLocale($previous);
        }
    }
}
