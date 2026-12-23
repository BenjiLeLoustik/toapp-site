<?php

declare(strict_types=1);

namespace App\Wallet\Purchase;

use App\Entity\TikoPurchase;
use App\Export\PdfExporter;
use App\Shared\Exception\NotFoundException;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class TikoReceipt
{
    private const TEMPLATE = 'shared/documents/tiko_receipt.html.twig';

    public function __construct(
        private PdfExporter $exporter,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function response(TikoPurchase $purchase): Response
    {
        if (!$purchase->isPaid()) {
            throw new NotFoundException('shop.receipt_unavailable');
        }

        return $this->exporter->response(
            $this->translator->translate('wallet.receipt.file', ['reference' => $purchase->getReference()]),
            self::TEMPLATE,
            ['purchase' => $purchase],
        );
    }
}
