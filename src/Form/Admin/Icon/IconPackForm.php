<?php

declare(strict_types=1);

namespace App\Form\Admin\Icon;

use App\Form\Admin\AbstractAdminForm;
use App\Icon\Pack\IconPackDownloader;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Validator\Constraint\Regex;

class IconPackForm extends AbstractAdminForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'url', 255, options: [
            'label' => 'icon_pack.form.url',
            'help' => 'icon_pack.form.url_help',
            'attr' => ['inputmode' => 'url', 'autocomplete' => 'off', 'spellcheck' => 'false', 'placeholder' => 'https://cdn.jsdelivr.net/npm/@iconify-json/tabler/icons.json'],
            'constraints' => [new Regex(IconPackDownloader::URL_PATTERN, message: 'admin.icon_pack_url')],
        ]);
    }
}
