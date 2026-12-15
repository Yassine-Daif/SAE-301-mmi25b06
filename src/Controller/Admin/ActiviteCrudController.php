<?php

namespace App\Controller\Admin;

use App\Entity\Activite;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Activite> */
class ActiviteCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Activite::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Atelier')
            ->setEntityLabelInPlural('Ateliers')
            ->setDefaultSort(['titre' => 'ASC'])
            ->setSearchFields(['titre', 'accroche', 'animateur']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('public')->add('niveau')->add('actif');
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addTab('Présentation');
        yield TextField::new('titre');
        yield SlugField::new('slug')->setTargetFieldName('titre')->hideOnIndex();
        yield TextField::new('accroche')->hideOnIndex();
        yield TextareaField::new('description')->hideOnIndex();
        yield ImageField::new('image')
            ->setBasePath('uploads/activites')
            ->setUploadDir('public/uploads/activites')
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')
            ->setRequired(false)
            ->hideOnIndex();
        yield ChoiceField::new('public')->setChoices(Activite::PUBLICS)->renderAsBadges([
            Activite::PUBLIC_DUO => 'danger',
            Activite::PUBLIC_ENFANT => 'warning',
            Activite::PUBLIC_FAMILLE => 'warning',
            Activite::PUBLIC_ADULTE => 'secondary',
            Activite::PUBLIC_CONFORT => 'info',
        ]);
        yield ChoiceField::new('niveau')->setChoices(Activite::NIVEAUX)->hideOnIndex();
        yield IntegerField::new('dureeMinutes', 'Durée (minutes)');
        yield BooleanField::new('actif', 'Visible sur le site');

        yield FormField::addTab('Tarifs et conditions');
        yield AssociationField::new('tarifs', 'Formules proposées')
            ->setFormTypeOption('by_reference', false)
            ->setHelp('Le client choisit parmi ces formules. Gérez les prix dans « Tarifs ».');
        yield IntegerField::new('ageMin', 'Âge minimum')->setRequired(false)->hideOnIndex();
        yield IntegerField::new('ageMax', 'Âge maximum')->setRequired(false)->hideOnIndex();
        yield BooleanField::new('accompagnementObligatoire', 'Adulte obligatoire')->hideOnIndex()
            ->setHelp('Valeur par défaut, modifiable créneau par créneau.');
        yield TextareaField::new('infoParents', 'Infos pour les parents')->hideOnIndex();

        yield FormField::addTab('Détails');
        yield TextareaField::new('deroule', 'Déroulé')->hideOnIndex();
        yield TextField::new('allergenes', 'Allergènes')->hideOnIndex();
        yield TextField::new('animateur')->hideOnIndex();
        yield TextField::new('aEmporter', 'À emporter')->hideOnIndex();
        yield IntegerField::new('sucreEnMoins', 'Sucre en moins (%)')->hideOnIndex();
        yield BooleanField::new('bio')->hideOnIndex();
        yield AssociationField::new('recette')->hideOnIndex();
        yield AssociationField::new('partenaire')->hideOnIndex();
        yield AssociationField::new('creneaux', 'Créneaux')->onlyOnIndex();
    }
}
