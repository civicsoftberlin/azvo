<?php

namespace App\Controller;

use App\Controller\Admin\DashboardController;
use App\Controller\Admin\OvertimeEntryCrudController;
use App\Controller\Admin\TeacherCrudController;
use App\Repository\DailyReportRepository;
use App\Repository\OvertimeEntryRepository;
use App\Service\DirectoryService;
use App\Service\ReportStatisticsService;
use App\Type\ReportTemplateUploadType;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Exception;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\GreaterThan;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\Regex;

#[Route('/admin/report', name: 'admin_report_')]
#[IsGranted('ROLE_ADMIN')]
class ReportController extends AbstractController
{
    private string $reportDirPath;
    private string $template;

    public function __construct(
        #[Autowire('%kernel.project_dir%')] string                         $projectDir,
        #[Autowire(env: 'DAILY_REPORT_DIR_NAME')] string                   $dailyReportDir,
        #[Autowire(env: 'DAILY_REPORT_FILE_NAME')] private readonly string $fileName,
        #[Autowire(env: 'DAILY_REPORT_FILE_EXT')] private readonly string  $fileExtension,
    )
    {
        $this->reportDirPath = rtrim($projectDir, '/') . '/' . ltrim($dailyReportDir, '/');
        $this->template = ltrim($this->fileName, "files/") . trim($this->fileExtension);
    }

    #[Route('/', name: 'index')]
    public function index(
        DirectoryService $directoryService,
        DailyReportRepository $reportRepository,
        AdminUrlGeneratorInterface $urlGenerator,
        ReportStatisticsService $reportStatisticsService,
    ): Response
    {
        $fileList = $directoryService->readDirectoryContents($this->reportDirPath);
        $reportList = $reportRepository->findAllGroupedByDate();

        $templateFile = [];
        // Vorlage entfernen
        if (array_key_exists($this->template, $fileList)) {
            $templateFile = $fileList[$this->template];
            unset($fileList[$this->template]);
        }

        $configFile = $this->getParameter('kernel.project_dir') . '/config/report.json';
        $config = file_exists($configFile)
            ? json_decode(file_get_contents($configFile), true)
            : [
                'substituted' => 'A',
                'merged' => 'C',
                'cancelled' => 'E',
                'total' => 'G',
                'row_offset' => 2,
            ];

        $configForm = $this->createFormBuilder($config)
            ->add('cancelled', TextType::class, [
                'label' => 'Absenzen',
                'constraints' => [new Regex('/^[A-Z]+$/')],
                'help' => 'Spalte, in der Ausfälle eingetragen werden sollen.',
                'attr' => [
                    'class' => 'form-control-sm rounded-5 '
                ],
            ])
            ->add('substituted', TextType::class, [
                'label' => 'Vertretungen',
                'constraints' => [new Regex('/^[A-Z]+$/')],
                'help' => 'Spalte, in der Vertretungen eingetragen werden sollen.',
                'attr' => [
                    'class' => 'form-control-sm rounded-5 '
                ],
            ])
            ->add('merged', TextType::class, [
                'label' => 'Zusammenlegungen',
                'constraints' => [new Regex('/^[A-Z]+$/')],
                'help' => 'Spalte, in der Zusammenlegungen eingetragen werden sollen.',
                'attr' => [
                    'class' => 'form-control-sm rounded-5 '
                ],
            ])
            ->add('page_index', IntegerType::class, [
                'label' => 'Blatt-Index',
                'help' => 'Das erste Excel-Blatt hat den Index 1.',
                'constraints' => new GreaterThan(0),
                'attr' => [
                    'class' => 'form-control-sm rounded-5 '
                ],
            ])
            ->add('row_offset', IntegerType::class, [
                'label' => 'Zeilen-Offset',
                'constraints' => new GreaterThanOrEqual(0),
                'help' => 'Nach wie viel Zeilen nach dem Datum folgen die Eingaben?',
                'attr' => [
                    'class' => 'form-control-sm rounded-5 '
                ],
            ])
            ->getForm();

        $form = $this->createForm(ReportTemplateUploadType::class);

        $reportList = array_map(function ($row) {
            if (isset($row['DATE']) && $row['DATE'] instanceof \DateTimeInterface) {
                $row['DAY'] = $row['DATE']->format('j');
                $row['MONTH'] = $row['DATE']->format('n');
                $row['YEAR'] = $row['DATE']->format('Y');
                // Wandelt das Objekt direkt in ISO-8601 um (z. B. "2026-11-27T00:00:00+00:00")
                $row['DATE'] = $row['DATE']->format(\DateTimeInterface::ATOM);
            }
            return $row;
        }, $reportList);

        foreach ($reportList as $key => $report) {
            $reportList[$key]['URL'] = $urlGenerator
                ->setDashboard(DashboardController::class)
                ->setController(OvertimeEntryCrudController::class)
                ->setAction('index')
                ->set('filters', [
                    'incidentDateDay'   => $report['DAY'],
                    'incidentDateMonth' => $report['MONTH'],
                    'incidentDateYear'  => $report['YEAR'],
                ])
                ->generateUrl();
        }
        $statistics = $reportStatisticsService->getSchoolYearStatistics($reportList);

        return $this->render('report/index.html.twig', [
            'icon' => "chart-bar",
            'files' => $fileList,
            'template_file' => $templateFile,
            'reports' => $reportList,
            'report_json' => json_encode($reportList),
            'form' => $form->createView(),
            'stat_ticks' => $statistics['ticks'],
            'stat_week_ranges' => $statistics['weekRanges'],
            'stat_data' => $statistics['data'],
            'stat_max_value' => $statistics['maxValue'],
        ]);
    }

    #[Route('/upload', name: 'upload', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function uploadTemplate(Request $request, AdminUrlGeneratorInterface $adminUrlGenerator): Response
    {
        $form = $this->createForm(ReportTemplateUploadType::class);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $file */
            $file = $form->get('templateFile')->getData();

            /** @var \DateTime $lastDate */
            $lastDate = $form->get('until')->getData();

            // Report-Config
            $projectDir = $this->getParameter('kernel.project_dir');
            $filePath = $projectDir . '/config/report.json';

            $defaultData = [];
            if (file_exists($filePath)) {
                $this->addFlash('success', 'Die Report-Konfiguration existiert.');
                $existingData = json_decode(file_get_contents($filePath), true);
                if (is_array($existingData)) {
                    $defaultData = array_merge($existingData, ['UNTIL' => $lastDate->format('Y-m-d')]);
                }
            }

            $jsonContent = json_encode($defaultData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

            if (file_put_contents($filePath, $jsonContent) !== false) {
                $this->addFlash('success', 'Die Report-Konfiguration wurde erfolgreich gespeichert.');
            } else {
                $this->addFlash('danger', 'Fehler beim Speichern: Keine Schreibrechte für /config/report.json');
            }

            // Namen aus der .env holen DAILY_REPORT_DIR_NAME
            $fileName = $this->getParameter('app.daily_report_file_name') . $this->getParameter('app.daily_report_file_ext');
            $targetDir = $this->getParameter('kernel.project_dir') . "/" . trim($this->getParameter('app.daily_report_dir_name'), '/') . "/";

            // Datei speichern (überschreibt automatisch die alte)
            $file->move($targetDir, $fileName);
            $this->addFlash('success', 'Die Vorlage wurde erfolgreich aktualisiert.');
        } else {
            $this->addFlash('danger', 'Der Upload ist fehlgeschlagen. Bitte prüfen Sie die Datei.');
        }

        $url = $adminUrlGenerator
            ->setDashboard(DashboardController::class)
            ->setRoute('admin_report_index')
            ->generateUrl();

        return $this->redirect($url);
    }

    #[Route('/update', name: 'settings_update', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function updateSettings(Request $request, AdminUrlGeneratorInterface $adminUrlGenerator): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $filePath = $projectDir . '/config/report.json';

        // 1. Bestehende Daten als Fallback laden
        $defaultData = [
            'substituted' => 'A',
            'merged'      => 'C',
            'cancelled'   => 'E',
            'total'       => 'G',
            'row_offset'  => 2,
        ];

        if (file_exists($filePath)) {
            $existingData = json_decode(file_get_contents($filePath), true);
            if (is_array($existingData)) {
                $defaultData = array_merge($defaultData, $existingData);
            }
        }

        foreach (['substituted', 'merged', 'cancelled', 'total'] as $key) {
            if (isset($defaultData[$key])) {
                $defaultData[$key] = strtoupper($defaultData[$key]);
            }
        }

        // 2. Formular zur sicheren Validierung erstellen
        $form = $this->createFormBuilder($defaultData)
            ->add('substituted', TextType::class, [
                'label' => 'Spalte Vertretung',
                'constraints' => [new Regex('/^[a-z]+$/i')]
            ])
            ->add('merged', TextType::class, [
                'label' => 'Spalte Zusammenlegung',
                'constraints' => [new Regex('/^[a-z]+$/i')]
            ])
            ->add('cancelled', TextType::class, [
                'label' => 'Spalte Ausfall',
                'constraints' => [new Regex('/^[a-z]+$/i')]
            ])
            ->add('page_index', IntegerType::class, [
                'label' => 'Blatt-Index',
                'constraints' => new GreaterThan(0),
                'attr' => [
                    'class' => 'form-control-sm rounded-5 '
                ],
            ])
            ->add('row_offset', IntegerType::class, [
                'label' => 'Zeilen-Offset',
                'constraints' => new GreaterThanOrEqual(0)
            ])
            ->getForm();

        $form->handleRequest($request);

        // 3. Validieren und Speichern
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            // ✅ HIER: Die Nutzereingabe jetzt endgültig in Großbuchstaben umwandeln
            foreach (['substituted', 'merged', 'cancelled'] as $key) {
                $data[$key] = strtoupper($data[$key]);
            }

            // JSON schreiben (PRETTY_PRINT macht es für manuelle Checks lesbar)
            $jsonContent = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

            if (file_put_contents($filePath, $jsonContent) !== false) {
                $this->addFlash('success', 'Die Report-Konfiguration wurde erfolgreich gespeichert.');
            } else {
                $this->addFlash('danger', 'Fehler beim Speichern: Keine Schreibrechte für /config/report.json');
            }
        } else {
            // Falls Validierung fehlschlägt (z.B. "123" statt "A" eingegeben)
            $this->addFlash('danger', 'Ungültige Eingaben. Bitte prüfe die Spaltenbuchstaben (nur A-Z) und den Offset sowie Spalten-Index (größer/gleich 0).');
        }

        $url = $adminUrlGenerator
            ->setDashboard(DashboardController::class)
            ->setRoute('admin_report_index')
            ->generateUrl();

        return $this->redirect($url);
    }

    /**
     * @throws Exception
     */
    #[Route('/{file}/export', name: 'export', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function exportReport(string $file): BinaryFileResponse
    {
        $safeFilename = basename($file);
        $filePath = $this->reportDirPath . '/' . $safeFilename;
        $realReportDir = realpath($this->reportDirPath);
        $realFilePath = realpath($filePath);

        if ($realFilePath === false || !str_starts_with($realFilePath, $realReportDir)) {
            throw new \RuntimeException(sprintf('Datei nicht gefunden oder Zugriff verweigert: %s', $safeFilename));
        }

        return $this->file($filePath, $safeFilename);
    }

    #[Route('/fetch/overtime-entries', name: 'fetch_overtime', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function fetchJson(OvertimeEntryRepository $repository, AdminUrlGeneratorInterface $urlGenerator, Request $request): JsonResponse
    {

        $data = [];
        $currentFilters = $request->query->all('filters');
        $entries = $repository->findByCustomFilters($currentFilters);

        $filters = [
            'teacher' => [
                'comparison' => '=',
                'value' => ''
            ],
        ];

        $filters = array_merge($filters, $currentFilters);
        $updatedFilters = array_merge($filters, $currentFilters);

        foreach ($entries as $entry) {
            $dateUrlFilters = [
                'incidentDateDay' => $entry->getIncidentDate()->format('j'),
                'incidentDateMonth' => $entry->getIncidentDate()->format('n'),
                'incidentDateYear' => $entry->getIncidentDate()->format('Y'),
            ];

            $filters['teacher']['value'] = $entry->getTeacher()->getId();
            $teacherUrl = $urlGenerator->setDashboard(DashboardController::class)
                ->setController(OvertimeEntryCrudController::class)
                ->setAction('index')
                ->set('filters', $filters)
                ->generateUrl();

            $detailUrl = $urlGenerator->setDashboard(DashboardController::class)
                ->setController(TeacherCrudController::class)
                ->setAction('detail')
                ->setEntityId($entry->getTeacher()->getId())->generateUrl();

            $updatedFilters['teacher']['value'] = $entry->getUpdatedTeacherId();
            $updatedTeacherUrl = $urlGenerator->setDashboard(DashboardController::class)
                ->setController(OvertimeEntryCrudController::class)
                ->setAction('index')
                ->set('filters', array_merge($dateUrlFilters, $updatedFilters))
                ->generateUrl();


            $dateUrlFilters = array_merge($dateUrlFilters, $currentFilters);
            $dateUrl = $urlGenerator->setDashboard(DashboardController::class)
                ->setController(OvertimeEntryCrudController::class)
                ->setAction('index')
                ->set('filters', $dateUrlFilters)
                ->generateUrl();

            $data[] = [
                'id'   => $entry->getId(),
                'teacher' => [
                    'id'   => $entry->getTeacher()->getId(),
                    'name' => $entry->getTeacher()->getShortName(),
                ],
                'teacherUrl' => $teacherUrl,
                'detail_url' => $detailUrl,
                'incidentDate' => $entry->getIncidentDate()->format('c'),
                'untisType' => $entry->getUntisType(),
                'courseHour' => $entry->getCourseHour(),
                'class' => $entry->getClass(),
                'reason' => $entry->getReason(),
                'updatedTeacher' => $entry->getUpdatedTeacher() ?? '',
                'updatedTeacherUrl' => $updatedTeacherUrl,
                'untisComment' => $entry->getUntisComment() ?? '',
                'amount' => $entry->getAmount(),
                'expiresAt' => $entry->getExpiresAt()?->format('c'),
                'invalidatedAt' => $entry->getInvalidatedAt()?->format('c'),
                'url' => $dateUrl
            ];
        }

        return $this->json($data);
    }

    #[Route('/{file}/export/sen', name: 'export_sen', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function exportBerlinStatistics(string $file, #[Autowire('%kernel.project_dir%')] string $projectDir): StreamedResponse
    {
        $safeFilename = basename($file);
        $filePath = $this->reportDirPath . '/' . $safeFilename;
        $realReportDir = realpath($this->reportDirPath);
        $realFilePath = realpath($filePath);

        $configFile = $projectDir. '/config/report.json';
        $config = file_exists($configFile)
            ? json_decode(file_get_contents($configFile), true)
            : [
                'substituted' => 'O',
                'special' => 'L',
                'merged' => 'K',
                'cancelled' => 'E',
                'not_ill' => 'I',
                'total' => 'G',
                'row_offset' => 0,
                'page_index' => 3,
            ];

        $pageIndex = $config['page_index'];

        if ($realFilePath === false || !str_starts_with($realFilePath, $realReportDir)) {
            throw new \RuntimeException(sprintf('Datei nicht gefunden oder Zugriff verweigert: %s', $safeFilename));
        }
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getSheet($pageIndex - 1);
        $fp = fopen('Ausfallstatistik.csv', 'w');

        $csvData = [
            ['Feld', 'Wert'],
            ['F100', $sheet->getCell('D26')->getCalculatedValue() ?? 0],
            ['F101', $sheet->getCell('E26')->getCalculatedValue() ?? 0],
            ['F102', $sheet->getCell('F26')->getCalculatedValue() ?? 0],
            ['F103', $sheet->getCell('G26')->getCalculatedValue() ?? 0],
            ['F104', $sheet->getCell('H26')->getCalculatedValue() ?? 0],
            ['F105', $sheet->getCell('I26')->getCalculatedValue() ?? 0],
            ['F106', $sheet->getCell('J26')->getCalculatedValue() ?? 0],
            ['F201', $sheet->getCell('K26')->getCalculatedValue() ?? 0],
            ['F202', $sheet->getCell('L26')->getCalculatedValue() ?? 0],
            ['F203', $sheet->getCell('M26')->getCalculatedValue() ?? 0],
            ['F204', $sheet->getCell('N26')->getCalculatedValue() ?? 0],
            ['F205', $sheet->getCell('O26')->getCalculatedValue() ?? 0],
            ['F206', $sheet->getCell('P26')->getCalculatedValue() ?? 0],
        ];

        // StreamedResponse statt BinaryFileResponse
        $response = new StreamedResponse(function () use ($csvData) {
            $fp = fopen('php://output', 'w');

            // Detail-Tipp: UTF-8 BOM schreiben, damit der deutsche Excel-Import
            // Umlaute (ä, ö, ü) korrekt erkennt, falls die Daten welche enthalten.
            fwrite($fp, "\xEF\xBB\xBF");

            foreach ($csvData as $fields) {
                // implode ist der einzig sichere Weg für "kein Enclosure"
                fwrite($fp, implode(';', $fields) . PHP_EOL);
            }

            fclose($fp);
        });

        // Header für den Download setzen
        $downloadName = 'statistik.csv';
        $disposition = $response->headers->makeDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            $downloadName
        );

        $response->headers->set('Content-Disposition', $disposition);
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');

        return $response;
    }
}
