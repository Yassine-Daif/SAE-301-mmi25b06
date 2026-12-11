<?php

namespace App\Controller\Admin;

use App\Entity\Badge;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Badge> */
class BadgeCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Badge::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Badge')->setEntityLabelInPlural('Badges')->setDefaultSort(['ordre' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('icone', 'Icône')->setHelp('Un emoji, ex. 🍪');
        yield TextField::new('nom');
        yield TextField::new('description')->hideOnIndex();
        yield TextField::new('indice')->setHelp('Montré à l\'enfant tant qu\'il n\'a pas le badge.')->hideOnIndex();
        yield ChoiceField::new('type')->setChoices(Badge::TYPES);
        yield IntegerField::new('seuilRecettes', 'Recettes à terminer')->setRequired(false)
            ->setHelp('Seulement pour le type « Nombre de recettes ».');
        yield IntegerField::new('ordre')->hideOnIndex();
    }
}
