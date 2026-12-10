<?php

namespace App\Controller;

use App\Controller\Admin\DashboardController;
use App\Controller\Admin\OvertimeEntryCrudController;
use App\Repository\TeacherRepository;
use DateMalformedStringException;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/api/teacher', name: 'admin_teacher_')]
#[IsGranted('ROLE_ADMIN')]
class TeacherController extends AbstractController
{

    /**
     * @throws DateMalformedStringException
     */
    #[Route('/overtime', name: 'overtime')]
    public function overtime(TeacherRepository $repository, AdminUrlGeneratorInterface $urlGenerator): JsonResponse
    {
        $teacherData = [];
        $now = new \DateTimeImmutable();
        $filter = [
            'incidentDateMonth' => $now->format('n'),
            'incidentDateYear' => $now->format('Y'),
            'teacher' => [
                'comparison' => '=',
                'value' => ''
            ],
        ];
        $teachers = $repository->findAll();

        foreach ($teachers as $teacher) {
            $threshold = $teacher->getLastDeputat()?->getThreshold() ?: 0;
            $overtimeHours = $teacher->countCurrentMonthOvertimeEntries();
            $netto = 0;

            if ($overtimeHours >= $threshold) {
                $netto = $overtimeHours - $threshold;
            }

            $filter['teacher']['value'] = $teacher->getId();
            $url = $urlGenerator->setDashboard(DashboardController::class)
                ->setController(OvertimeEntryCrudController::class)
                ->setAction('index')
                ->set('filters', $filter);

            $teacherData[] = [
                'name'   => $teacher->getShortName(),
                'brutto' => $overtimeHours,
                'netto'  => $netto,
                'decay'  => $teacher->countCurrentExpiringEntries(),
                'url'    => $url->generateUrl(),
                'action' => ''
            ];
        }

        return new JsonResponse($teacherData);
    }

}
