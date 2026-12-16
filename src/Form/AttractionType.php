<?php

namespace App\Form;

use App\Entity\Attraction;
use App\Entity\Zone;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AttractionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom')
            ->add('descriptionEnfant')
            ->add('descriptionAdulte')
            ->add('tailleMin', null, ['label' => 'Taille minimale (cm)', 'help' => '0 = seuil non renseigné', 'attr' => ['min' => 0]])
            ->add('niveauSensations', \Symfony\Component\Form\Extension\Core\Type\ChoiceType::class, [
                'choices' => ['Familial'=>'Familial','Découverte'=>'Découverte','Modéré'=>'Modéré','Sensations fortes'=>'Sensations fortes','Aquatique'=>'Aquatique','Spectacle'=>'Spectacle'],
            ])
            ->add('tempsAttente')
            ->add('image')
            ->add('zone', EntityType::class, [
                'class' => Zone::class,
                'choice_label' => 'nom',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Attraction::class,
        ]);
    }
}
