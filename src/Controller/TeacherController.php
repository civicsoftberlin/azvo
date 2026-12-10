<?php

namespace App\Controller;

use App\Controller\Admin\DashboardController;
use App\Controller\Admin\OvertimeEntryCrudController;
use App\Controller\Admin\TeacherCrudController;
use App\Entity\Teacher;
use App\Repository\OvertimeEntryRepository;
use App\Repository\TeacherRepository;
use DateInterval;
use DateMalformedStringException;
use DateTime;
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
    #[Route('/{id}/details', name: 'details')]
    public function teacherDetails(Teacher $teacher, AdminUrlGeneratorInterface $urlGenerator, OvertimeEntryRepository $repository): JsonResponse
    {
        $teacherData = [];
        $deputat = $teacher->getLastDeputat() ?: null;

        if (!$deputat) {
            return new JsonResponse([]);
        }
        $startDate = DateTime::createFromImmutable($deputat->getValidFrom())->setTime(0, 0);
        $endDate = $deputat->getInvalidFrom();

        $threshold = $deputat->getThreshold();

        while ($startDate < $endDate) {
            $brutto = $teacher->countCurrentMonthOvertimeEntries($startDate, 'DECAY');

            if ($brutto - $threshold > 0) {
                $netto = $brutto - $threshold;
            } else {
                $netto = 0;
            }

            $count = $repository->countEntriesWithinMonth($startDate, $teacher);


            $filter = [
                'incidentDateMonth' => $startDate->format('n'),
                'incidentDateYear' => $startDate->format('Y'),
                'teacher' => [
                    'comparison' => '=',
                    'value' => $teacher->getId()
                ],
            ];
            $url = $urlGenerator->setDashboard(DashboardController::class)
                ->setController(OvertimeEntryCrudController::class)
                ->setAction('index')
                ->set('filters', $filter)->generateUrl();

            $exportUrl = $urlGenerator->setDashboard(DashboardController::class)
                ->setController(OvertimeEntryCrudController::class)
                ->setAction('exportExcel')
                ->set('filters', $filter)
                ->setEntityId($teacher->getId())->generateUrl();



            $teacherData[] = [
                'incidentDate' => $startDate->format('c'),
                'count' => $count,
                'brutto' => $brutto,
                'netto' => $netto,
                'action' => '',
                'url' => $url,
                'export_url' => $exportUrl
            ];

            $startDate->modify("+1 month");
        }

        return new JsonResponse($teacherData);
    }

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

            if ($teacher->getLastDeputat()) {
                $hasDeputat = true;
            } else {
                $hasDeputat = false;
            }

            if ($overtimeHours >= $threshold) {
                $netto = $overtimeHours - $threshold;
            }

            $filter['teacher']['value'] = $teacher->getId();
            $url = $urlGenerator->setDashboard(DashboardController::class)
                ->setController(OvertimeEntryCrudController::class)
                ->setAction('index')
                ->set('filters', $filter)->generateUrl();

            $detailUrl = $urlGenerator->setDashboard(DashboardController::class)
                ->setController(TeacherCrudController::class)
                ->setAction('detail')
                ->setEntityId($teacher->getId())->generateUrl();

            $teacherData[] = [
                'name'   => $teacher->getShortName(),
                'brutto' => $overtimeHours,
                'netto'  => $netto,
                'decay'  => $teacher->countCurrentExpiringEntries(),
                'url'    => $url,
                'has_deputat'    => $hasDeputat,
                'detail_url'    => $detailUrl,
                'action' => ''
            ];
        }

        return new JsonResponse($teacherData);
    }

}
