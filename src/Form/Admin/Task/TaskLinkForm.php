<?php

declare(strict_types=1);

namespace App\Form\Admin\Task;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\UrlType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Url;

class TaskLinkForm extends AbstractAdminForm
{
    public const URL_MAX_LENGTH = 500;

    public const LABEL_MAX_LENGTH = 80;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder->add('url', UrlType::class, [
            'label' => 'fields.url',
            'required' => true,
            'attr' => ['maxlength' => self::URL_MAX_LENGTH],
            'constraints' => [
                new NotBlank('admin.blank'),
                new Length(max: self::URL_MAX_LENGTH, maxMessage: 'admin.too_long'),
                new Url(message: 'admin.url'),
            ],
        ]);
        $this->text($builder, 'label', self::LABEL_MAX_LENGTH, false);
    }
}
