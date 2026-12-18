<?php

declare(strict_types=1);

namespace App\Form\Admin\Contact;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ContactSettingsTranslationForm extends AbstractAdminForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'hoursNote', 200, false, ['help' => 'fields.hoursNote_help']);
        $this->text($builder, 'replySubject', 150);
        $this->textarea($builder, 'replyMessage', 2000, 8, options: ['help' => 'fields.replyMessage_help']);
    }
}
