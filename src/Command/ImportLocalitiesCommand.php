<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\WebsiteCountry;
use App\Geo\GeoNamesImporter;
use App\Repository\WebsiteCountryRepository;
use App\Shared\Exception\AppException;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Process\Console\Attribute\AsCommand;
use NeoPHP\Process\Console\Contract\AbstractConsole;
use NeoPHP\Process\Console\Contract\InputInterface;
use NeoPHP\Process\Console\Contract\OutputInterface;
use NeoPHP\Process\Console\IO\InputArgument;

#[AsCommand(name: 'app:localities:import', description: 'Imports the localities of the countries from GeoNames')]
class ImportLocalitiesCommand extends AbstractConsole
{
    public function __construct(
        private GeoNamesImporter $importer,
        private WebsiteCountryRepository $countries,
        private ExceptionTranslator $translator,
    ) {
    }

    protected function configure(InputInterface $input, OutputInterface $output): void
    {
        $input->addArgument('countries', InputArgument::OPTIONAL | InputArgument::IS_ARRAY, 'Country codes (default: the enabled countries)');
        $this->addExample('app:localities:import');
        $this->addExample('app:localities:import FR BE');
    }

    protected function do(InputInterface $input, OutputInterface $output): int
    {
        $codes = (array) $input->getArgument('countries') ?: array_map(
            static fn (WebsiteCountry $country): string => $country->getCode(),
            $this->countries->findEnabled()
        );
        $status = self::SUCCESS;

        foreach ($codes as $code) {
            try {
                $output->success(sprintf('%s : %d', strtoupper($code), $this->importer->import($code)));
            } catch (AppException $exception) {
                $previous = $exception->getPrevious();
                $output->error($this->translator->translate($exception) . ($previous !== null ? ' ' . $previous->getMessage() : ''));
                $status = self::FAILURE;
            }
        }

        return $status;
    }
}