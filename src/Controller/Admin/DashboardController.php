<?php

namespace App\Controller\Admin;

use App\Entity\EntryType;
use App\Entity\UntisImport;
use App\Entity\User;
use App\Repository\DailyReportRepository;
use App\Repository\DailyReportTypeRepository;
use App\Repository\OvertimeEntryRepository;
use App\Repository\SettingRepository;
use App\Repository\TeacherRepository;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\Font;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\FontFeature;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\GrayScale;
use EasyCorp\Bundle\EasyAdminBundle\Config\Theme;
use EasyCorp\Bundle\EasyAdminBundle\Config\UserMenu;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use PSpell\Config;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserInterface;

#[AdminDashboard(routePath: '/admin', routeName: 'admin_dashboard')]
class DashboardController extends AbstractDashboardController
{
    private TeacherRepository $teacherRepository;
    private SettingRepository $settingRepository;
    private OvertimeEntryRepository $overtimeEntryRepository;

    public function __construct(TeacherRepository $repository, SettingRepository $settingRepository, OvertimeEntryRepository $overtimeEntryRepository)
    {
        $this->teacherRepository = $repository;
        $this->settingRepository = $settingRepository;
        $this->overtimeEntryRepository = $overtimeEntryRepository;
    }

    /**
     */
    public function index(): Response
    {
        $teachers = $this->teacherRepository->findAll();

        return $this->render('admin/dashboard.html.twig',[
            'icon' => "clock",
            'teachers' => $teachers,
        ]);
    }

    public function configureUserMenu(UserInterface $user): UserMenu
    {
        $userMenu = parent::configureUserMenu($user)->setGravatarEmail($user->getUserIdentifier());

        $changePassword = MenuItem::linkTo(ChangePasswordCrudController::class, "Passwort ändern", "ti ti-lock")
        ->setAction('edit')->setEntityId($user->getId());
        $changePasskeys = MenuItem::linkToRoute("Passkeys", "ti ti-key", "admin_dashboard_passkeys");

        if (in_array('ROLE_ADMIN', $user->getRoles())) {
            $subMenu = MenuItem::section('Benutzerimitation');
            $users = [];


            foreach ($users as $targetUser) {
                if ($targetUser->getUserIdentifier() !== $user->getUserIdentifier() and count($targetUser->getRoles()) > 1 and !in_array('ROLE_ADMIN', $targetUser->getRoles())) {
                    $userMenu->addMenuItems([
                        MenuItem::linkToUrl(
                            $targetUser->getFullname(),
                            'fa fa-exchange',
                            '/admin?_switch_user=' . $targetUser->getUserIdentifier()
                        )
                    ]);
                }
            }
            //$userMenu->addMenuItems([$subMenu]);
        }
        $userMenu->addMenuItems([$changePassword, $changePasskeys]);

        return $userMenu;
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('<div class="d-flex align-items-center gap-2"><svg class="text-primary" height="18" width="18">
  <use xlink:href="#app-icon"></use>
</svg><span class="fw-bold tk-text-primary">LZM</span></div><div class="small text-muted">LehrZeitManagement</div>')
            ->setFaviconPath('logo.svg')
            ->setTheme(Theme::new()
                ->primaryColor('#2171b5')
                ->grays(GrayScale::SLATE, dark: GrayScale::NEUTRAL)
                ->radius('lg')
                ->spacing('sm')
                ->font(base: Font::Inter, baseWeight: 400, features: [FontFeature::TabularNumbers])
            )
            ->renderContentMaximized()
            ->renderSidebarMinimized()
            ;
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Dashboard', 'ti ti-dashboard tk-text-primary');
        yield MenuItem::linkToRoute('Hilfe-Center', 'ti ti-help', 'admin_help');

        yield MenuItem::section('Import');
        yield MenuItem::linkTo(UntisImportCrudController::class, 'UntisImport', 'ti ti-file-type-csv')
            ->setAction('new');

        $setting = $this->settingRepository->findOneBy([]);
        if ($setting) {
            yield MenuItem::linkTo(SettingCrudController::class, 'Auto Import', 'ti ti-table-import')
                ->setAction('edit')->setEntityId($setting->getId());
        } else {
            yield MenuItem::linkTo(SettingCrudController::class, 'Auto Import', 'ti ti-table-import')
                ->setAction('new');
        }


        //yield MenuItem::linkTo(BackupBagCrudController::class, 'Backups', 'ti ti-restore');
        //yield MenuItem::linkTo(BackupItemCrudController::class, 'BackupItems <span class="ms-1 badge badge-danger text-uppercase">in Planung</span>', 'ti ti-database-export');

        yield MenuItem::section('Accounts');
        yield MenuItem::linkTo(OvertimeEntryCrudController::class, 'OvertimeEntry', 'ti ti-clock tk-text-primary')
            ->setBadge($this->overtimeEntryRepository->countCancellationForToday()['COUNT']);
        yield MenuItem::linkTo(TeacherDebutatCrudController::class, 'Debutat', 'ti ti-calendar');
        yield MenuItem::linkTo(TeacherCrudController::class, 'Teachers', 'ti ti-school');

        yield MenuItem::section('Statistik');
        yield MenuItem::linkToRoute('Daily Report', 'ti ti-chart-bar tk-text-primary', 'admin_report_index');
        yield MenuItem::linkTo(DailyReportTypeCrudController::class, 'Report Type', 'ti ti-list');
        //yield MenuItem::section('Settings', 'ti ti-settings');

        //yield MenuItem::linkTo(EntryTypeCrudController::class, 'Entry Types', 'ti ti-tag');
        //yield MenuItem::linkTo(UserCrudController::class, 'Users', 'ti ti-user');
        //yield MenuItem::linkTo(AzVoCrudController::class, 'AzVo', 'ti ti-section-sign');

        yield MenuItem::section('Funktionen');
        yield MenuItem::linkToRoute('Cron Jobs', 'ti ti-math-function tk-text-primary', 'admin_cron_index');

        yield MenuItem::section('Security');
        $currentUser = $this->getUser();
        if ($currentUser instanceof User && null !== $currentUser->getId()) {
            yield MenuItem::linkTo(ChangePasswordCrudController::class, 'Passwort ändern', 'ti ti-lock')
                ->setAction(Crud::PAGE_EDIT)
                ->setEntityId($currentUser->getId());
        }
        yield MenuItem::linkToRoute('Meine Passkeys', 'ti ti-key', 'admin_dashboard_passkeys');

    }

    public function configureAssets(): Assets
    {
        return Assets::new()
            ->addAssetMapperEntry('admin')
            ;
    }
}
