<?php

namespace App\Form;

use App\Entity\Diffusion;
use App\Entity\References\TypeDiffusion;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;

class DiffusionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label'=>'Titre',
                'required'=>true,
                'label_attr'=>[
                    'class'=>'font-weight-bold',
                    'style'=>'color:black;'
                ],

                'attr'=>[
                    'class'=>'form-control alert-secondary font-weight-bold text-dark',
                    'style'=>'font-size:18px; border: 2px solid black; padding:0;'
                ],

                'constraints' => [
                    new NotBlank(
                        message: 'Le type de diffusion est obligatoire',
                    )
                ],

            ])

            ->add('codeTypeDiffusion', EntityType::class, [
                'class' => TypeDiffusion::class,
                'choice_label' => 'libelle',
                'label' => 'Type Diffusion',
                'label_attr'=>[
                    'class'=>'font-weight-bold',
                    'style'=>'color:black;'
                ],
                'attr'=>[
                    'class'=>'form-control alert-secondary font-weight-bold text-dark',
                    'style'=>'font-size:18px; border: 2px solid black; padding:0;'
                ],
            ])

            ->add('duree', IntegerType::class, [
                'label'=>'Durée',
                'required'=>true,
                'label_attr'=>[
                    'class'=>'font-weight-bold',
                    'style'=>'color:black;'
                ],

                'attr'=>[
                    'class'=>'form-control alert-secondary font-weight-bold text-dark',
                    'style'=>'font-size:18px; border: 2px solid black; padding:0;'
                ],

                'constraints' => [
                    new NotBlank(
                        message: 'Le type de diffusion est obligatoire',
                    )
                ],

            ])

            ->add('contenu', TextareaType::class, [
                'label'=>'Description',
                'label_attr'=>[
                    'class'=>'font-weight-bold',
                    'style'=>'color:black;'
                ],
                'attr'=>[
                    'class'=>'form-control text-dark description',
                    'style'=>'font-size:18px; border: 2px solid black; padding:0;min-height:300px;background:white;'
                ],
            ])

            ->add('fichier', FileType::class, [
                'label' => "Charger un fichier",

                'label_attr'=>[
                    'class'=>'font-weight-bold',
                    'style'=>'color:black;'
                ],
                'mapped' => false,
                'attr'=>[
                    'class'=>'form-control',
                    'style'=>'font-size:18px; border: 2px solid black; padding:0;background:white;'
                ],

                'required' => false,


                'constraints' => [
                    new File(
                        maxSize: '3072k',
                        maxSizeMessage: "Merci de charger un fichier de taille inférieure ou égal à 3Mb"
                    )
                ],
            ])

        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Diffusion::class,
        ]);
    }
}
