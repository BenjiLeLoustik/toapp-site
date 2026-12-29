<?php

declare(strict_types=1);

namespace App\Form\Admin\Icon;

use App\Form\Admin\AbstractAdminForm;
use App\Icon\IconManager;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\FileType;

class IconForm extends AbstractAdminForm
{
    private const ACCEPT = '.svg,image/svg+xml';

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'name', 50);
        $builder->add('file', FileType::class, [
            'label' => 'website_icon.fields.file',
            'mapped' => false,
            'required' => false,
            'attr' => ['accept' => self::ACCEPT],
        ]);
        $this->textarea($builder, 'svg', IconManager::SVG_MAX_LENGTH, 4, false, [
            'label' => 'website_icon.fields.svg',
            'help' => 'website_icon.fields.svg_help',
        ]);
        $this->checkbox($builder, 'colored', 'fields.colored_help');
        $this->text($builder, 'author', 150, false, ['help' => 'fields.author_help']);
    }
}
