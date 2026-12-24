<?php

namespace App\Form;

use App\Entity\Administration\Gadget;
use App\Entity\Groupe;
use App\Entity\Observateur\Ticket;
use App\Entity\References\TypeOperateur;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class GroupeTestType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom_groupe')
            ->add('groupe_system')
            ->add('parent_groupe')
            ->add('code_type_operateur')
            ->add('code_operateur')
            ->add('craeted_at')
            ->add('created_by')
            ->add('updated_at')
            ->add('updated_by')
            ->add('gadgets', EntityType::class, [
                'class' => Gadget::class,
'choice_label' => 'id',
'multiple' => true,
            ])
            ->add('tickets', EntityType::class, [
                'class' => Ticket::class,
'choice_label' => 'id',
'multiple' => true,
            ])
            ->add('en_relation_avec', EntityType::class, [
                'class' => TypeOperateur::class,
'choice_label' => 'id',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Groupe::class,
        ]);
    }
}
