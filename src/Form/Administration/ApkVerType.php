<?php

namespace App\Form\Administration;

use App\Entity\Administration\ApkVer;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class ApkVerType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            /*->add('version', TextType::class, [
                'label'=>'Version',
                'label_attr'=>[
                    'class'=>'font-weight-bold text-dark fs-2'
                ],
                'attr'=>[
                    'class'=>'form-control alert-light text-dark fs-2 text-center text-danger'
                ],

                'constraints' => [
                    new NotBlank(
                        message: 'Merci d\'indiquer la version de l\'APK',
                    )
                ]
            ])*/
            ->add('date_deploiement', DateType::class, [
                'label'=>'Date de déploiement',
                'widget'=>'single_text',
                'html5'=>true,
                'label_attr'=>[
                    'class'=>'font-weight-bold text-dark fs-2',
                    'style'=>'font-size:20px;'
                ],
                'attr'=>[
                    'class'=>'form-control alert-light text-dark fs-2',
                    'style'=>'font-size:20px;border-bottom:2px solid darkgreen;'
                ],
                'constraints' => [
                    new NotBlank(
                        message: 'Date de déploiement ou de création de l\APK obligatoire',
                    )
                ]
            ])
            ->add('observations', TextareaType::class, [
                'label'=>'Avez-vous des observations ?',
                'label_attr'=>[
                    'class'=>'font-weight-bold text-dark fs-2',
                    'style'=>'font-size:20px;'
                ],
                'attr'=>[
                    'class'=>'form-control alert-light text-dark fs-2',
                    'style'=>'font-size:20px;height:250px;border-bottom:2px solid darkgreen;'
                ]
            ])
            ->add('fichier', FileType::class, [
                'label' =>'Charger l\'APK',
                'label_attr'=>[
                    'class'=>'font-weight-bold text-dark fs-2',
                    'style'=>'font-size:20px;'
                ],
                'mapped' => false,
                'attr'=>[
                    'class'=>'form-control alert-light text-dark fs-2',
                    'style'=>'font-size:20px;border-bottom:2px solid darkgreen;'
                ],
//                'attr'=>[
//                    'class'=>'monfichier',
//                    'style'=>'
//                                width: 350px;
//                                max-width: 100%;
//                                color: #444;
//                                padding: 5px;
//                                background: #fff;
//                                border-radius: 10px;
//                                border: 1px solid #555;'
//                ],
                'required' => false,

                // unmapped fields can't define their validation using annotations
                // in the associated entity, so you can use the PHP constraint classes
//                'constraints' => [
//                    new NotBlank ([
//                        'message' => 'Merci de sélectionnez un fichier'
//                    ])
//                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ApkVer::class,
        ]);
    }
}
