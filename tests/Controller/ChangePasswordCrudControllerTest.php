<?php

namespace App\Tests\Controller;

use App\Controller\Admin\ChangePasswordCrudController;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class ChangePasswordCrudControllerTest extends KernelTestCase
{
    #[Test]
    public function passwordMustMatchAndContainAtLeastTwelveCharacters(): void
    {
        self::bootKernel();
        $controller = ChangePasswordCrudControllerTest::getContainer()->get(ChangePasswordCrudController::class);
        $field = iterator_to_array($controller->configureFields(Crud::PAGE_EDIT))[0]->getAsDto();
        $formFactory = ChangePasswordCrudControllerTest::getContainer()->get(FormFactoryInterface::class);

        $createForm = static function (array $password) use ($field, $formFactory): \Symfony\Component\Form\FormInterface {
            $form = $formFactory->createBuilder(FormType::class, new User(), ['csrf_protection' => false])
                ->add($field->getProperty(), $field->getFormType(), $field->getFormTypeOptions())
                ->getForm();
            $form->submit(['password' => $password]);

            return $form;
        };

        self::assertFalse($createForm(['first' => 'too-short', 'second' => 'too-short'])->isValid());
        self::assertFalse($createForm(['first' => 'Passwort1234', 'second' => 'Passwort12345'])->isValid());

        $validForm = $createForm(['first' => 'Passwort1234', 'second' => 'Passwort1234']);
        self::assertTrue($validForm->isValid());
        self::assertSame('Passwort1234', $validForm->getData()->getPassword());
    }

    #[Test]
    public function passwordIsHashedBeforeItIsPersisted(): void
    {
        $user = new User();
        $user->setPassword('Passwort1234');

        $passwordHasher = $this->createMock(UserPasswordHasherInterface::class);
        $passwordHasher->expects(self::once())
            ->method('hashPassword')
            ->with($user, 'Passwort1234')
            ->willReturn('hashed-password');

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with($user);
        $entityManager->expects(self::once())->method('flush');

        $controller = new ChangePasswordCrudController($passwordHasher);
        $controller->updateEntity($entityManager, $user);

        self::assertSame('hashed-password', $user->getPassword());
    }
}
