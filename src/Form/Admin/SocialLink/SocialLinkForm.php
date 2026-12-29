<?php

declare(strict_types=1);

namespace App\Form\Admin\SocialLink;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\UrlType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Regex;
use NeoPHP\Component\Validator\Constraint\Url;

class SocialLinkForm extends AbstractAdminForm
{
    private const ICON_PATTERN = '/^\s*(?:(?:[a-z0-9]+(?:-[a-z0-9]+)*:)?[a-z0-9]+(?:-[a-z0-9]+)*|<(?:\?xml|!DOCTYPE|svg)\b.*<\/svg>)\s*$/is';

    private const URL_MAX_LENGTH = 500;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'name', 50, options: ['label' => 'fields.network']);
        $builder->add('url', UrlType::class, [
            'label' => 'fields.url',
            'attr' => [
                'maxlength' => self::URL_MAX_LENGTH,
            ],
            'constraints' => [
                new NotBlank('admin.blank'),
                new Url(message: 'admin.url'),
                new Length(max: self::URL_MAX_LENGTH, maxMessage: 'admin.too_long'),
            ],
        ]);
        $this->textarea($builder, 'icon', 20000, 2, options: [
            'constraints' => [new Regex(self::ICON_PATTERN, message: 'admin.social_icon')],
        ]);
        $this->checkbox($builder, 'enabled', 'fields.social_enabled_help');
    }
}
