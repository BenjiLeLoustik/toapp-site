<?php

declare(strict_types=1);

namespace App\Form\Admin\Report;

use App\Event\Report\Enum\ReportDecision;
use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class ReportDecisionForm extends AbstractAdminForm
{
    public const MESSAGE_MAX_LENGTH = 2000;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $decisions = [];

        foreach (ReportDecision::cases() as $decision) {
            if ($decision !== ReportDecision::Cancelled || $options['cancellable']) {
                $decisions['report.decisions.' . $decision->value . '.label'] = $decision->value;
            }
        }

        $builder->add('decision', ChoiceType::class, [
            'label' => 'report.decision.choice',
            'choices' => $decisions,
            'expanded' => true,
            'constraints' => [
                new NotBlank('admin.report.decision'),
            ],
        ]);

        if ($options['blockable']) {
            $this->toggle($builder, 'blockOrganizer', 'report.decision.block', 'report.decision.block_help');
        }

        $this->toggle($builder, 'notifyReporter', 'report.decision.notify_reporter');
        $this->textarea($builder, 'reporterMessage', self::MESSAGE_MAX_LENGTH, 3, false, ['label' => 'report.decision.extra']);

        if ($options['organizer']) {
            $this->toggle($builder, 'notifyOrganizer', 'report.decision.notify_organizer');
            $this->textarea($builder, 'organizerMessage', self::MESSAGE_MAX_LENGTH, 3, false, ['label' => 'report.decision.extra']);
        }

        if ($options['others']) {
            $this->toggle($builder, 'applyToAll', 'report.decision.apply_all', 'report.decision.apply_all_help');
        }
    }

    public function configureOptions(): array
    {
        return [
            ...parent::configureOptions(),
            'cancellable' => false,
            'blockable' => false,
            'organizer' => true,
            'others' => false,
        ];
    }

    private function toggle(FormBuilder $builder, string $name, string $label, ?string $help = null): void
    {
        $builder->add($name, CheckboxType::class, [
            'label' => $label,
            'help' => $help,
            'required' => false,
        ]);
    }
}
