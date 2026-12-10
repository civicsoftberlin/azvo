<?php

namespace App\Command;

use App\Entity\OvertimeEntry;
use App\Repository\OvertimeEntryRepository;
use App\Repository\TeacherRepository;
use App\Service\DateTimeService;
use DateInterval;
use DateMalformedPeriodStringException;
use DateMalformedStringException;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:deputat:reduce',
    description: 'Erstellt wöchentliche Ermäßigungen.',
)]
class WeeklyDeputatReductionCommand extends Command
{

    public function __construct(
        private readonly TeacherRepository $teacherRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly OvertimeEntryRepository $overtimeEntryRepository,
    )
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument(
                'period',
                InputArgument::OPTIONAL,
                'Zeitraum im Format JJJJ-MM-TT (z.B. 2026-09-30). Standard ist der aktuelle Tag'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        try {
            $periodInput = $input->getArgument('period');
            if ($periodInput === null) {
                $date = new DateTimeImmutable("now")->setTime(0, 0);
            } else {
                $date = DateTimeImmutable::createFromFormat("Y-m-d", $periodInput);
                if ($date === false) {
                    $io->error(sprintf(
                        'Ungültiges Format "%s". Erwartet wird JJJJ-MM-TT (z.B. 2026-09-30).',
                        $periodInput
                    ));
                    return Command::FAILURE;
                }
            }
            $now = new DateTimeImmutable("now")->setTime(0, 0);
            $currentDate = null;

            do {
                if ($currentDate === null) {
                    $currentDate = $date;
                }
                if ($this->overtimeEntryRepository->findOneBy([
                    'comment' => 'REDUCTION',
                    'incidentDate' => $currentDate->format('Y-m-d'),
                ])) {
                    $currentDate = clone $currentDate->modify('+1 day');
                    continue;
                }
                $this->doEach($currentDate);
                $currentDate = clone $currentDate->modify('+1 day');
            } while ($currentDate <= $now);


            $io->success("Anrechnungen erfolgreich gebucht.");
        } catch (\Exception $e) {
            $io->warning($e->getMessage());
        }
        return Command::SUCCESS;
    }

    /**
     * @throws DateMalformedStringException
     * @throws DateMalformedPeriodStringException
     */
    private function doEach(\DateTimeImmutable $date): void
    {
        if(!DateTimeService::isSchoolday($date)) {
            return;
        }
        $teachers = $this->teacherRepository->findAll();

        foreach ($teachers as $teacher) {
            $deputat = $teacher?->getLastDeputat();
            $discount = -$deputat?->getDiscount() ?: 0;

            if ($discount == 0) {
                continue;
            }

            $overtimeEntry = new OvertimeEntry();
            $overtimeEntry->setTeacher($teacher);
            $overtimeEntry->setTeacherShortname($teacher->getShortName());
            $overtimeEntry->setIncidentDate($date);
            $overtimeEntry->setCourseHour(0);
            $overtimeEntry->setAmount($discount);
            $overtimeEntry->setReason("Anrechnung von Wochenstunden");
            $overtimeEntry->setComment("REDUCTION");
            $this->entityManager->persist($overtimeEntry);
        }
        $this->entityManager->flush();
    }

}
