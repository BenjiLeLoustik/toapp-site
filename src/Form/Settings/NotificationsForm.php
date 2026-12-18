<?php

declare(strict_types=1);

namespace App\Form\Settings;

use App\Notification\Enum\NotificationType;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;

class NotificationsForm extends AbstractForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        foreach (NotificationType::cases() as $type) {
            $builder->add($type->value, CheckboxType::class, [
                'label' => 'settings.notifications.' . $type->value . '.label',
                'required' => false,
            ]);
        }
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'settings_notifications',
        ];
    }
}
