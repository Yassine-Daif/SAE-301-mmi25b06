<?php

namespace App\Controller\Admin;

use App\Entity\Produit;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\NumericFilter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Produits et stocks de la boutique. @extends AbstractCrudController<Produit> */
class ProduitCrudController extends AbstractCrudController
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/assets/images/produits')]
        private readonly string $dossierMockups,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Produit::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Produit')
            ->setEntityLabelInPlural('Produits et stocks')
            ->setDefaultSort(['stock' => 'ASC'])
            ->setSearchFields(['nom', 'description']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('categorie')->add(NumericFilter::new('stock'))->add('actif');
    }

    public function configureFields(string $pageName): iterable
    {
        yield ImageField::new('image')
            ->setBasePath('uploads/produits')
            ->setUploadDir('public/uploads/produits')
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')
            ->setRequired(false)
            ->setHelp('Facultatif : cette image passe avant les vues du mockup.')
            ->hideOnIndex();
        $vues = array_map('basename', glob($this->dossierMockups.'/*.jpg') ?: []);
        yield ChoiceField::new('galerie', 'Vues du mockup')
            ->setChoices(array_combine($vues, $vues))
            ->allowMultipleChoices()
            ->setHelp('Images de assets/images/produits/, dans l\'ordre où elles sont choisies. La première sert de vignette.')
            ->hideOnIndex();
        yield TextField::new('nom');
        yield SlugField::new('slug')->setTargetFieldName('nom')->hideOnIndex();
        yield AssociationField::new('categorie', 'Rayon');
        yield TextareaField::new('description')->hideOnIndex();
        yield MoneyField::new('prix')->setCurrency('EUR')->setStoredAsCents();
        yield IntegerField::new('stock')->setHelp('Stock bas à partir de '.Produit::SEUIL_STOCK_BAS.' : signalé sur le tableau de bord.');
        yield BooleanField::new('enAvant', 'Mis en avant');
        yield BooleanField::new('actif', 'En vente');
    }
}
