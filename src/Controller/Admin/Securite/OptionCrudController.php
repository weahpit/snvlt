<?php

namespace App\Controller\Admin\Securite;

use App\Entity\Admin\Option;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Collection\EntityCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\HiddenField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Response;

class OptionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Option::class;
    }

    /**
     * Affichage de la liste des options.
     */
    public function index(AdminContext $context): KeyValueStore|Response
    {
        $response = parent::index($context);

        if ($response instanceof Response) {
            return $response;
        }

        /** @var EntityCollection|null $entities */
        $entities = $response->get('entities');

        if ($entities instanceof EntityCollection) {
            foreach ($entities as $entity) {
                $fields = $entity->getFields();

                $typeField = $fields->getByProperty('type');

                if ($typeField !== null) {
                    $fields->unset($typeField);
                }
            }
        }

        return $response;
    }

    /**
     * Personnalisation du formulaire d'édition.
     */
    public function createEditForm(
        EntityDto $entityDto,
        KeyValueStore $formOptions,
        AdminContext $context
    ): FormInterface {
        $form = parent::createEditForm(
            $entityDto,
            $formOptions,
            $context
        );

        /** @var Option $option */
        $option = $form->getViewData();

        if (!$option instanceof Option) {
            return $form;
        }

        $value = $option->getValue();
        $type = $option->getType();

        // Conversion de la valeur pour les cases à cocher.
        if ($type === CheckboxType::class) {
            $value = filter_var(
                $value,
                FILTER_VALIDATE_BOOLEAN
            );
        }

        $form->add('value', $type, [
            'data' => $value,
            'label' => 'Valeur',
            'required' => false,
        ]);

        return $form;
    }

    /**
     * Mise à jour des options.
     */
    public function updateEntity(
        EntityManagerInterface $entityManager,
                               $entityInstance
    ): void {
        if (!$entityInstance instanceof Option) {
            parent::updateEntity($entityManager, $entityInstance);
            return;
        }

        if ($entityInstance->getType() === CheckboxType::class) {
            $value = $entityInstance->getValue() ? '1' : '0';

            $entityInstance->setValue($value);
        }

        parent::updateEntity($entityManager, $entityInstance);
    }

    /**
     * Configuration des actions.
     */
    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->remove(Crud::PAGE_INDEX, Action::BATCH_DELETE)
            ->remove(Crud::PAGE_INDEX, Action::DELETE)
            ->remove(Crud::PAGE_INDEX, Action::NEW);
    }

    /**
     * Configuration générale du CRUD.
     */
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInPlural('Options SNVLT')
            ->showEntityActionsInlined();
    }

    /**
     * Configuration des champs.
     */
    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('label', 'Option')
            ->setFormTypeOption('attr', [
                'readonly' => true,
            ])
            ->setMaxLength(100)
            ->setCssClass('h6 m-2');

        yield TextField::new('categorie', 'Catégorie');

        yield TextField::new('value', 'Valeur');

        yield HiddenField::new('type');
    }
}
