<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<string>
 */
class MarkdownEditorType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'attr' => [
                'rows' => 10,
            ],
            'label' => 'Markdown Content',
            'label_attr' => ['class' => 'form-label'],
        ]);
    }

    public function getParent()
    {
        return TextareaType::class;
    }
}
