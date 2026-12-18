<?php

declare(strict_types=1);

namespace App\Form\Admin\Contact;

use App\Contact\Enum\ContactEntryType;
use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class ContactReplyForm extends AbstractAdminForm
{
    public const CONTENT_MAX_LENGTH = 5000;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $types = [];

        foreach (ContactEntryType::WRITABLE as $type) {
            $types['contact.types.' . $type->value] = $type->value;
        }

        $builder->add('type', ChoiceType::class, [
            'label' => 'contact.reply.type',
            'choices' => $types,
            'expanded' => true,
            'constraints' => [
                new NotBlank('admin.contact.type'),
            ],
        ]);
        $this->textarea($builder, 'content', self::CONTENT_MAX_LENGTH, 8, true, ['label' => 'contact.reply.content', 'help' => 'contact.reply.content_help']);

        if ($options['closable']) {
            $builder->add('close', CheckboxType::class, [
                'label' => 'contact.reply.close',
                'help' => 'contact.reply.close_help',
                'required' => false,
            ]);
        }
    }

    public function configureOptions(): array
    {
        return [...parent::configureOptions(), 'closable' => true];
    }
}
