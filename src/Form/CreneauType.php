<?php

namespace App\Form;

use App\Entity\Creneau;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class CreneauType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', null, ['label' => 'Nom du spectacle ou atelier', 'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 150)]])
            ->add('description', TextareaType::class, ['label' => 'Description publique', 'attr' => ['rows' => 4], 'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 5000)]])
            ->add('dateHeure', DateTimeType::class, [
                'label' => 'Date et heure du créneau', 'widget' => 'single_text', 'input' => 'datetime_immutable',
                'constraints' => [new Assert\NotNull()],
            ])
            ->add('capaciteMax', IntegerType::class, [
                'label' => 'Capacité totale', 'attr' => ['min' => 1, 'max' => 10000],
                'help' => 'Les places restantes sont recalculées en préservant les places déjà occupées.',
                'constraints' => [new Assert\NotNull(), new Assert\Range(min: 1, max: 10000)],
            ])
            // Les disponibilités sont calculées par le serveur ; aucun champ de stock en écriture.
            ->add('maxEnfantsParAdulte', IntegerType::class, [
                'label' => 'Enfants maximum par adulte', 'attr' => ['min' => 0, 'max' => 100],
                'help' => '0 = activité réservée aux adultes.',
                'constraints' => [new Assert\NotNull(), new Assert\Range(min: 0, max: 100)],
            ])
            ->add('prixAdulte', MoneyType::class, [
                'label' => 'Tarif adulte', 'currency' => 'EUR', 'scale' => 2,
                'constraints' => [new Assert\NotNull(), new Assert\Range(min: 0, max: 10000)],
            ])
            ->add('prixEnfant', MoneyType::class, [
                'label' => 'Tarif enfant', 'currency' => 'EUR', 'scale' => 2,
                'constraints' => [new Assert\NotNull(), new Assert\Range(min: 0, max: 10000)],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Creneau::class]);
    }
}
