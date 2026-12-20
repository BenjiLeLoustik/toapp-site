<?php

declare(strict_types=1);

namespace App\Form\Memory;

use App\Memory\MemoryManager;
use App\Memory\MemoryMediaStorage;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\FileType;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Validator\Constraint\All;
use NeoPHP\Component\Validator\Constraint\Count;
use NeoPHP\Component\Validator\Constraint\File;
use NeoPHP\Component\Validator\Constraint\Length;

class MemoryPostForm extends AbstractForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('content', TextareaType::class, [
                'label' => false,
                'required' => false,
                'attr' => [
                    'rows' => 2,
                    'maxlength' => MemoryManager::CONTENT_MAX_LENGTH,
                ],
                'constraints' => [
                    new Length(max: MemoryManager::CONTENT_MAX_LENGTH, maxMessage: 'memory.content.too_long'),
                ],
            ])
            ->add('media', FileType::class, [
                'label' => false,
                'required' => false,
                'multiple' => true,
                'attr' => [
                    'accept' => MemoryMediaStorage::accept(),
                ],
                'constraints' => [
                    new Count(max: MemoryMediaStorage::MAX_FILES, maxMessage: 'memory.media.too_many'),
                    new All([
                        new File(
                            maxSize: MemoryMediaStorage::VIDEO_MAX_SIZE,
                            mimeTypes: [...array_keys(MemoryMediaStorage::IMAGE_TYPES), ...array_keys(MemoryMediaStorage::VIDEO_TYPES)],
                            maxSizeMessage: 'memory.media.too_large',
                            mimeTypesMessage: 'memory.media.invalid',
                        ),
                    ]),
                ],
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'memory_post',
        ];
    }
}
