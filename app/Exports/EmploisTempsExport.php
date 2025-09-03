<?php

namespace App\Exports;

use App\Models\EmploiTemps;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;

class EmploisTempsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithTitle, WithEvents
{
    protected $emploisTemps;

    public function __construct($emploisTemps)
    {
        $this->emploisTemps = $emploisTemps;
    }

    public function collection()
    {
        return $this->emploisTemps;
    }

    public function title(): string
    {
        return 'Emplois du Temps';
    }

    public function headings(): array
    {
        return [
            'Date',
            'Heure Début',
            'Heure Fin',
            'Classe',
            'Matière',
            'Enseignant',
            'Salle',
            'Type de Séance',
            'Description',
            'Statut'
        ];
    }

    public function map($emploiTemps): array
    {
        return [
            $emploiTemps->date_seance->format('d/m/Y'),
            $emploiTemps->heure_debut,
            $emploiTemps->heure_fin,
            $emploiTemps->classe->nom,
            $emploiTemps->matiere->nom,
            $emploiTemps->enseignant->user->nom . ' ' . $emploiTemps->enseignant->user->prenom,
            $emploiTemps->salle->nom,
            $this->getTypeSeanceLabel($emploiTemps->type_seance),
            $emploiTemps->description ?? '',
            $emploiTemps->est_valide ? 'Validé' : 'Non validé'
        ];
    }

    protected function getTypeSeanceLabel($type)
    {
        $types = [
            'cours' => 'Cours',
            'td' => 'TD',
            'tp' => 'TP',
            'examen' => 'Examen'
        ];

        return $types[$type] ?? $type;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Style pour l'en-tête
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4F81BD']
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                ],
            ],
            // Style pour les lignes paires
            'A2:J' . ($this->emploisTemps->count() + 1) => [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet;
                
                // Geler la première ligne (en-tête)
                $sheet->freezePane('A2');
                
                // Appliquer un filtre sur la première ligne
                $sheet->setAutoFilter($sheet->calculateWorksheetDimension());
                
                // Ajuster la hauteur des lignes
                $sheet->getDefaultRowDimension()->setRowHeight(20);
                
                // Centrer le contenu des cellules
                $sheet->getStyle('A2:J' . ($this->emploisTemps->count() + 1))
                    ->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
                    ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
                    
                // Ajuster l'alignement à gauche pour certaines colonnes
                $sheet->getStyle('D2:D' . ($this->emploisTemps->count() + 1))->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle('E2:E' . ($this->emploisTemps->count() + 1))->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle('F2:F' . ($this->emploisTemps->count() + 1))->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle('I2:I' . ($this->emploisTemps->count() + 1))->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                
                // Mettre en forme conditionnelle pour les séances passées
                $lastRow = $this->emploisTemps->count() + 1;
                if ($lastRow > 1) {
                    $sheet->getStyle("A2:I$lastRow")->getFont()
                        ->getColor()->setARGB(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_BLACK);
                        
                    // Mettre en évidence les séances passées
                    $sheet->getStyle("A2:I$lastRow")->getFill()
                        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                        ->getStartColor()->setARGB('FFFFFF');
                        
                    // Mettre en évidence les séances en cours (aujourd'hui)
                    $today = now()->format('Y-m-d');
                    for ($row = 2; $row <= $lastRow; $row++) {
                        $dateCell = $sheet->getCell("A$row")->getValue();
                        if ($dateCell === $today) {
                            $sheet->getStyle("A$row:I$row")->getFill()
                                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                                ->getStartColor()->setARGB('FFF2CC');
                        }
                    }
                }
            },
        ];
    }
}
