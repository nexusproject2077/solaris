<?php

namespace App\Form;

use App\Entity\Attraction;
use App\Entity\Zone;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class AttractionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', null, ['label' => 'Nom de l’attraction', 'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 150)]])
            ->add('descriptionEnfant', TextareaType::class, ['label' => 'Présentation enfant', 'help' => 'Phrases courtes et imagées, sans tutoiement.', 'attr' => ['rows' => 4], 'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 5000)]])
            ->add('descriptionAdulte', TextareaType::class, ['label' => 'Présentation adulte', 'help' => 'Ce texte apparaît sur le catalogue et les fiches publiques associées.', 'attr' => ['rows' => 5], 'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 5000)]])
            ->add('tailleMin', IntegerType::class, ['label' => 'Taille minimale (cm)', 'help' => '0 = seuil non renseigné ; les trois expériences disposent d’une valeur indicative de secours.', 'attr' => ['min' => 0, 'max' => 220], 'constraints' => [new Assert\NotNull(), new Assert\Range(min: 0, max: 220)]])
            ->add('niveauSensations', ChoiceType::class, [
                'label' => 'Type d’attraction',
                'choices' => ['Familial'=>'Familial','Découverte'=>'Découverte','Modéré'=>'Modéré','Sensations fortes'=>'Sensations fortes','Aquatique'=>'Aquatique','Spectacle'=>'Spectacle'],
            ])
            ->add('tempsAttente', IntegerType::class, ['label' => 'Attente indicative (min)', 'required' => false, 'attr' => ['min' => 0, 'max' => 240], 'constraints' => [new Assert\Range(min: 0, max: 240)]])
            // MoneyType affiche les euros, le modèle conserve les centimes entiers.
            ->add('supplementCents', MoneyType::class, [
                'label' => 'Supplément indicatif par personne', 'currency' => 'EUR', 'divisor' => 100,
                'scale' => 2, 'help' => '0 € = inclus dans le billet. Information simulée, aucune facturation dans le panier.',
                'constraints' => [new Assert\NotNull(), new Assert\Range(min: 0, max: 99900)],
            ])
            ->add('image', null, ['required' => false, 'label' => 'Chemin de l’image existante'])
            ->add('imageFile', FileType::class, [
                'mapped' => false, 'required' => false, 'label' => 'Nouvelle image',
                'constraints' => [new Assert\Image(maxSize: '5M', mimeTypes: ['image/jpeg', 'image/png', 'image/webp'])],
            ])
            ->add('zone', EntityType::class, [
                'class' => Zone::class, 'choice_label' => 'nom', 'label' => 'Royaume',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Attraction::class]);
    }
}
