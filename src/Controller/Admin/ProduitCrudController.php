<?php

namespace App\Controller\Admin;

use App\Entity\Produit;
use App\Repository\ProduitRepository;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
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
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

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

    public function configureActions(Actions $actions): Actions
    {
        return $actions->add(Crud::PAGE_INDEX, Action::new('stocks', 'Vue en cartes', 'fa fa-grip')->linkToCrudAction('stocks')->createAsGlobalAction());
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

    /** Les produits en cartes, rangés par rayon, avec le stock modifiable d'un clic. */
    #[AdminRoute('/stocks', name: 'stocks', options: ['methods' => ['GET']])]
    public function stocks(ProduitRepository $repository): Response
    {
        $rayons = [];
        foreach ($repository->findBy([], ['nom' => 'ASC']) as $produit) {
            $rayons[(string) $produit->getCategorie()][] = $produit;
        }
        ksort($rayons);

        return $this->render('admin/produits.html.twig', ['rayons' => $rayons]);
    }

    /** Ajoute ou retire du stock (champ « ajout », négatif pour retirer), ou met le produit en vente ou hors vente. */
    #[AdminRoute('/{id}/stock', name: 'stock', options: ['methods' => ['POST']])]
    public function stock(Produit $produit, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('stock', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        if ($request->getPayload()->has('actif')) {
            $produit->setActif(!$produit->isActif());
        } else {
            $produit->setStock(max(0, $produit->getStock() + $request->getPayload()->getInt('ajout')));
        }
        $em->flush();

        return $this->redirectToRoute('admin_produit_stocks', ['_fragment' => 'produit-'.$produit->getId()]);
    }
}
