<?php

declare(strict_types=1);

namespace App\Form\Admin\Contact;

use App\Contact\Enum\AutoReplyMode;
use App\Contact\OpeningHours;
use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\EmailType;
use NeoPHP\Component\Form\Type\TimeType;
use NeoPHP\Component\Validator\Constraint\Email;
use NeoPHP\Component\Validator\Constraint\Length;

class ContactSettingsForm extends AbstractAdminForm
{
    private const EMAIL_MAX = 180;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $modes = [];

        foreach (AutoReplyMode::cases() as $mode) {
            $modes['inbox.auto_reply.' . $mode->value] = $mode->value;
        }

        $builder->add('email', EmailType::class, [
            'label' => 'fields.contactEmail',
            'help' => 'fields.contactEmail_help',
            'required' => false,
            'attr' => ['maxlength' => self::EMAIL_MAX],
            'constraints' => [
                new Email('register.email.invalid'),
                new Length(max: self::EMAIL_MAX, maxMessage: 'admin.too_long'),
            ],
        ]);
        $this->checkbox($builder, 'emailVisible', 'fields.emailVisible_help');
        $this->checkbox($builder, 'repliesAllowed', 'fields.repliesAllowed_help');
        $this->checkbox($builder, 'emailAsSender', 'fields.emailAsSender_help');
        $this->checkbox($builder, 'hoursVisible', 'fields.hoursVisible_help');
        $this->choice($builder, 'autoReply', $modes);

        foreach (OpeningHours::DAYS as $day) {
            $this->checkbox($builder, 'open' . $day);

            foreach (['start', 'end'] as $bound) {
                foreach ([0, 1] as $index) {
                    $builder->add($bound . $day . $index, TimeType::class, ['label' => false, 'required' => false]);
                }
            }
        }
    }
}
