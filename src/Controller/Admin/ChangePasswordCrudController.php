<?php

namespace App\Controller\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class ChangePasswordCrudController extends AbstractCrudController
{
    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW, Action::DELETE, Action::DETAIL, Action::SAVE_AND_ADD_ANOTHER);
    }

    public function configureFields(string $pageName): iterable
    {
        if (Crud::PAGE_INDEX === $pageName) {
            yield TextField::new('username', 'Benutzer');

            return;
        }

        if (Crud::PAGE_EDIT !== $pageName) {
            return;
        }

        yield FormField::addFieldset("Sicherheit", "ti ti-settings");
        yield TextField::new('password', 'Neues Passwort')
            ->setHelp("Mindestens 12 Zeichen")
            ->setFormType(RepeatedType::class)
            ->setFormTypeOptions([
                'type' => PasswordType::class,
                'first_options' => ['label' => 'Neues Passwort'],
                'second_options' => ['label' => 'Passwort wiederholen'],
                'options' => ['attr' => ['autocomplete' => 'new-password']],
                'invalid_message' => 'Die eingegebenen Passwörter stimmen nicht überein.',
                'constraints' => [
                    new NotBlank(message: 'Bitte ein neues Passwort eingeben.'),
                    new Length(min: 12, minMessage: 'Das Passwort muss mindestens {{ limit }} Zeichen enthalten.'),
                ],
                'required' => true,
            ]);
    }

    public function configureResponseParameters(KeyValueStore $responseParameters): KeyValueStore
    {
        $responseParameters->set('icon', 'ti ti-lock');
        $responseParameters->set('page_title', 'Passwort aktualisieren');
        return $responseParameters;
    }

    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        $queryBuilder = parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters);
        $user = $this->getUser();

        if (!$user instanceof User || null === $user->getId()) {
            return $queryBuilder->andWhere('1 = 0');
        }

        return $queryBuilder
            ->andWhere('entity.id = :currentUserId')
            ->setParameter('currentUserId', $user->getId());
    }

    public function edit(AdminContext $context): KeyValueStore|Response
    {
        $user = $this->getUser();
        $entity = $context->getEntity()->getInstance();

        if (!$user instanceof User || !$entity instanceof User || null === $user->getId() || $user->getId() !== $entity->getId()) {
            throw $this->createNotFoundException();
        }

        return parent::edit($context);
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if (!$entityInstance instanceof User || null === $entityInstance->getPassword()) {
            throw new \LogicException('A valid user password is required.');
        }

        $entityInstance->setPassword($this->passwordHasher->hashPassword($entityInstance, $entityInstance->getPassword()));
        $this->addFlash("success", "Passwort wurde erfolgreich aktualisiert.");

        parent::updateEntity($entityManager, $entityInstance);
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getRedirectResponseAfterSave(AdminContext $context, string $action): RedirectResponse
    {
        $adminUrlGenerator = $this->container->get(AdminUrlGenerator::class);


        $url = $adminUrlGenerator
            ->setController(ChangePasswordCrudController::class)
            ->setAction(Action::EDIT)
            ->setId($context->getEntity()->getInstance()->getId())
            ->generateUrl()
        ;

        return $this->redirect($url);
    }
}
