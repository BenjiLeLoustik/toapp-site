<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Activity\ActivityTracker;
use App\Controller\AdminBaseController;
use App\Form\Admin\Log\LogExportForm;
use App\Log\Enum\LogLevel;
use App\Log\Enum\LogPeriod;
use App\Log\LogExporter;
use App\Log\LogFilter;
use App\Log\LogReader;
use App\Shared\Exception\AppException;
use NeoPHP\Component\Form\Contract\FormInterface;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\BinaryFileResponse;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/logs', name: 'log_')]
#[IsGranted(AdminPermission::Logs->value)]
class LogController extends AdminBaseController
{
    private const LOG_PATTERN = '[a-f0-9]{32}';

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $channels = $this->logs()->channels();
        $channel = $request->query->getString('channel');
        $filter = new LogFilter(
            trim($request->query->getString('q')),
            LogLevel::tryFrom($request->query->getString('level')),
            in_array($channel, $channels, true) ? $channel : '',
            LogPeriod::tryFrom($request->query->getString('period')),
        );
        $page = $this->logs()->paginate($filter, $this->pageNumber($request), $this->pageSize($request));

        return $this->renderPage('log/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'filter' => $filter,
            'levels' => LogLevel::cases(),
            'channels' => $channels,
            'periods' => LogPeriod::cases(),
            'exportForm' => $channels === [] ? null : $this->exportForm($channels, $filter),
        ]);
    }

    #[Route('/export', name: 'export', methods: ['POST'])]
    public function export(Request $request): Response
    {
        $form = $this->exportForm($this->logs()->channels(), new LogFilter());
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->json(['error' => $this->errorMessage(null)], 422);
        }

        $data = $form->getData();
        $exporter = $this->get(LogExporter::class);

        try {
            $export = $data['scope'] === LogExportForm::SCOPE_ALL
                ? $exporter->all()
                : $exporter->filtered($data['channels'], $data['levels'], $data['from'], $data['to']);
        } catch (AppException $exception) {
            return $this->json(['error' => $this->errorMessage($exception)], $exception->getStatusCode());
        }

        $this->get(ActivityTracker::class)->note($export->getName());

        return (new BinaryFileResponse(
            $export->getPath(),
            200,
            ['Content-Type' => $export->getType(), 'Cache-Control' => 'no-store'],
            BinaryFileResponse::DISPOSITION_ATTACHMENT,
            $export->getName(),
            false,
            false,
        ))->deleteFileAfterSend();
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => self::LOG_PATTERN])]
    public function show(string $id): Response
    {
        return $this->renderPage('log/show.html.twig', [
            'log' => $this->logs()->get($id),
        ]);
    }

    private function exportForm(array $channels, LogFilter $filter): FormInterface
    {
        return $this->createForm(LogExportForm::class, [
            'scope' => $filter->isActive() ? LogExportForm::SCOPE_CUSTOM : LogExportForm::SCOPE_ALL,
            'channels' => $filter->getChannel() === '' ? $channels : [$filter->getChannel()],
            'levels' => $filter->getLevel() === null ? LogLevel::cases() : [$filter->getLevel()],
            'from' => $filter->getPeriod()?->since(),
            'to' => null,
        ], ['channels' => $channels]);
    }

    private function logs(): LogReader
    {
        return $this->get(LogReader::class);
    }
}
