<?php

declare(strict_types=1);

namespace App\Form\Establishment;

use App\Establishment\EstablishmentManager;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\FileType;
use NeoPHP\Component\Validator\Constraint\All;
use NeoPHP\Component\Validator\Constraint\Count;
use NeoPHP\Component\Validator\Constraint\Image;

class EstablishmentPhotosForm extends AbstractForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder->add('photos', FileType::class, [
            'label' => 'establishment.fields.photos',
            'multiple' => true,
            'attr' => [
                'accept' => implode(',', EstablishmentPresentationForm::IMAGE_MIME_TYPES),
            ],
            'constraints' => [
                new Count(min: 1, max: EstablishmentManager::MAX_PHOTOS, minMessage: 'establishment.photos.blank', maxMessage: 'establishment.photos.too_many'),
                new All([
                    new Image(
                        maxSize: EstablishmentPresentationForm::IMAGE_MAX_SIZE,
                        mimeTypes: EstablishmentPresentationForm::IMAGE_MIME_TYPES,
                        maxSizeMessage: 'establishment.image.too_large',
                        mimeTypesMessage: 'establishment.image.invalid',
                    ),
                ]),
            ],
        ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'establishment_photos',
        ];
    }
}
