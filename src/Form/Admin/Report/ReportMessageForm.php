<?php

declare(strict_types=1);

namespace App\Form\Admin\Report;

use App\Event\Report\Enum\ReportParty;
use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class ReportMessageForm extends AbstractAdminForm
{
    public const CONTENT_MAX_LENGTH = 3000;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $parties = [];

        foreach (ReportParty::cases() as $party) {
            if ($party !== ReportParty::Organizer || $options['organizer']) {
                $parties['report.party.' . $party->value] = $party->value;
            }
        }

        $builder->add('recipient', ChoiceType::class, [
            'label' => 'report.message.recipient',
            'choices' => $parties,
            'expanded' => true,
            'constraints' => [
                new NotBlank('admin.report.recipient'),
            ],
        ]);
        $this->textarea($builder, 'content', self::CONTENT_MAX_LENGTH, 5, true, ['label' => 'report.message.content']);
    }

    public function configureOptions(): array
    {
        return [...parent::configureOptions(), 'organizer' => true];
    }
}
