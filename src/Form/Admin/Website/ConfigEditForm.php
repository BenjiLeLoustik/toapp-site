<?php

declare(strict_types=1);

namespace App\Form\Admin\Website;

use App\Entity\Establishment;
use App\Form\Admin\AbstractAdminForm;
use App\Helper\MoneyHelper;
use App\Shared\Enum\DistanceUnit;
use App\Website\Currencies;
use App\Website\WebsiteContext;
use DateTimeZone;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\IntegerType;
use NeoPHP\Component\Form\Type\TimeType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class ConfigEditForm extends AbstractAdminForm
{
    private const RADIUS_MAX = 500;

    private const CAPITAL_EXAMPLE = 1000;

    public function __construct(
        private WebsiteContext $website,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $timezones = DateTimeZone::listIdentifiers();
        $locales = [];
        $currencies = [];
        $units = [];

        foreach ($this->website->locales() as $locale) {
            $locales[$locale->getNativeName()] = $locale->getCode();
        }

        foreach (DistanceUnit::cases() as $unit) {
            $units['config.units.' . $unit->value] = $unit->value;
        }

        foreach ($this->website->currencies() as $currency) {
            $currencies[sprintf('%s (%s)', Currencies::name($currency->getCode(), $this->website->locale()?->getCode()), $currency->getCode())] = $currency->getCode();
        }

        $this->text($builder, 'name', 100);

        foreach (['logo', 'favicon'] as $image) {
            $this->image($builder, $image);
            $this->checkbox($builder, 'remove' . ucfirst($image));
        }

        $this->choice($builder, 'defaultLocale', $locales);
        $this->choice($builder, 'defaultCurrency', $currencies);
        $this->choice($builder, 'timezone', array_combine($timezones, $timezones));
        $this->choice($builder, 'distanceUnit', $units);
        $builder->add('searchRadius', IntegerType::class, [
            'label' => 'fields.searchRadius',
            'help' => 'fields.searchRadius_help',
            'constraints' => [
                new NotBlank('admin.blank'),
                new Range(min: 1, max: self::RADIUS_MAX, notInRangeMessage: 'admin.radius'),
            ],
        ]);

        foreach (['dayStart', 'nightStart'] as $field) {
            $builder->add($field, TimeType::class, [
                'label' => 'fields.' . $field,
                'constraints' => [
                    new NotBlank('admin.blank'),
                ],
            ]);
        }

        $this->addCompanyFields($builder);
    }

    private function addCompanyFields(FormBuilder $builder): void
    {
        $currency = $this->website->currency();
        $capital = MoneyHelper::format(self::CAPITAL_EXAMPLE, $currency?->getCode() ?? Establishment::DEFAULT_CURRENCY, 0, $this->translator->getLocale(), $currency?->getSymbol());

        $this->text($builder, 'companyName', 150, false);
        $this->text($builder, 'companyLegalForm', 100, false, ['help' => 'fields.companyLegalForm_help']);
        $this->text($builder, 'companyCapital', 50, false, ['help' => $this->translator->translate('fields.companyCapital_help', ['amount' => $capital], 'admin_messages')]);
        $this->text($builder, 'companySiret', 20, false);
        $this->text($builder, 'companyRegister', 100, false, ['help' => 'fields.companyRegister_help']);
        $this->text($builder, 'companyVat', 20, false);
        $this->textarea($builder, 'companyAddress', 300, 3, false);
        $this->text($builder, 'companyPhone', 30, false);
        $this->text($builder, 'publicationDirector', 150, false, ['help' => 'fields.publicationDirector_help']);
        $this->text($builder, 'hostName', 150, false, ['help' => 'fields.hostName_help']);
        $this->textarea($builder, 'hostAddress', 300, 3, false);
        $this->text($builder, 'hostPhone', 30, false);
    }
}
