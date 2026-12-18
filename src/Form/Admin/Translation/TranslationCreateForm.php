<?php

declare(strict_types=1);

namespace App\Form\Admin\Translation;

use App\Form\Admin\AbstractAdminForm;
use App\Shared\Translation\TranslationStorage;
use NeoPHP\Component\Form\Model\FormBuilder;

class TranslationCreateForm extends AbstractAdminForm
{
    public function __construct(
        private TranslationStorage $storage,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $domains = [];

        foreach ($this->storage->domains() as $domain) {
            $domains['translation.domains.' . $domain] = $domain;
        }

        $this->choice($builder, 'domain', $domains);
        $this->text($builder, 'key', 190, options: ['help' => 'fields.key_help']);
        $this->textarea($builder, 'message', 5000, 3);
    }
}
