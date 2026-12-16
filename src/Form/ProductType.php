<?php

namespace App\Form;

use App\Entity\Product;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom')
            ->add('description')
            ->add('prix')
            ->add('categorie')
            ->add('cible')
            ->add('stock')
            ->add('image', null, ['required'=>false, 'label'=>'Chemin de l’image existante'])
            ->add('imageFile', \Symfony\Component\Form\Extension\Core\Type\FileType::class, [
                'mapped'=>false, 'required'=>false, 'label'=>'Nouvelle image',
                'constraints'=>[new \Symfony\Component\Validator\Constraints\Image(maxSize:'5M', mimeTypes:['image/jpeg','image/png','image/webp'])],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
        ]);
    }
}
