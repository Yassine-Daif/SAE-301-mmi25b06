<?php

namespace App\Controller\Admin;

use App\Entity\Recette;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** Recettes, avec leurs étapes modifiables sur la même page. @extends AbstractCrudController<Recette> */
class RecetteCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Recette::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Recette')->setEntityLabelInPlural('Recettes')->setDefaultSort(['titre' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addTab('Recette');
        yield TextField::new('titre');
        yield SlugField::new('slug')->setTargetFieldName('titre')->hideOnIndex();
        yield TextareaField::new('resume', 'Résumé')->hideOnIndex();
        yield ImageField::new('image')->setBasePath('uploads/recettes')->setUploadDir('public/uploads/recettes')
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')->setRequired(false)->hideOnIndex();
        yield IntegerField::new('dureeMinutes', 'Durée (min)');
        yield IntegerField::new('difficulte', 'Difficulté (1 à 3)')->formatValue(static fn (?int $n): string => str_repeat('★', (int) $n).str_repeat('☆', 3 - (int) $n));
        yield IntegerField::new('portions')->hideOnIndex();
        yield TextareaField::new('ingredients')->setHelp('Un ingrédient par ligne.')->hideOnIndex();
        yield IntegerField::new('sucreEnMoins', 'Sucre en moins (%)')->setRequired(false)->hideOnIndex();
        yield TextareaField::new('secretDuChef', 'Secret du chef')->setRequired(false)->hideOnIndex();
        yield BooleanField::new('visibleEnfants', 'Zone enfants');
        yield BooleanField::new('visibleGrands', 'Site adultes');
        yield AssociationField::new('badge', 'Badge gagné')->setRequired(false)->hideOnIndex();

        yield FormField::addTab('Étapes');
        yield CollectionField::new('etapes', 'Étapes')
            ->useEntryCrudForm(EtapeRecetteCrudController::class)
            ->setFormTypeOption('by_reference', false)
            ->hideOnIndex();
    }
}
