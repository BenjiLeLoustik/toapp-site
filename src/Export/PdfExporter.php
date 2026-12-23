<?php

declare(strict_types=1);

namespace App\Export;

use Dompdf\Dompdf;
use Dompdf\Options;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\View\ViewManagerInterface;

class PdfExporter
{
    private const PAPER = 'A4';

    private const FONT = 'DejaVu Sans';

    public function __construct(
        private ViewManagerInterface $view,
        private string $cachePath,
    ) {
    }

    public function response(string $name, string $template, array $parameters): Response
    {
        return new Response($this->content($template, $parameters), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s.pdf"', $name),
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function content(string $template, array $parameters): string
    {
        if (!is_dir($this->cachePath)) {
            @mkdir($this->cachePath, 0775, true);
        }

        $options = new Options();
        $options->setDefaultFont(self::FONT);
        $options->setFontCache($this->cachePath);
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setAllowedProtocols(['data://']);

        $pdf = new Dompdf($options);
        $pdf->setPaper(self::PAPER);
        $pdf->loadHtml($this->view->render($template, $parameters), 'UTF-8');
        $pdf->render();

        return (string) $pdf->output();
    }
}
