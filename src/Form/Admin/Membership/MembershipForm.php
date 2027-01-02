<?php

declare(strict_types=1);

namespace App\Form\Admin\Membership;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class MembershipForm extends AbstractAdminForm
{
    public const UNLIMITED = 0;

    private const MONTHS = [1, 3, 6, 12, self::UNLIMITED];

    public function configureOptions(): array
    {
        return ['plans' => []] + parent::configureOptions();
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $durations = [];

        foreach (self::MONTHS as $months) {
            $durations['membership.durations.' . $months] = (string) $months;
        }

        $this->choice($builder, 'plan', $options['plans']);
        $this->choice($builder, 'months', $durations);
    }
}
