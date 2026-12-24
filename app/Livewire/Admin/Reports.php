<?php

namespace App\Livewire\Admin;

use App\Exports\MonthlyAttendanceExport;
use App\Services\ReportService;
use App\Support\AdminScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Laporan')]
class Reports extends Component
{
    public int $month;

    public int $year;

    public string $officeId = '';

    public function mount(): void
    {
        $this->month = now()->month;
        $this->year = now()->year;
    }

    public function exportExcel(): BinaryFileResponse
    {
        $rows = app(ReportService::class)->spreadsheetRows($this->year, $this->month, $this->selectedOfficeId());

        return Excel::download(new MonthlyAttendanceExport($rows), $this->filename('xlsx'));
    }

    public function exportPdf(): StreamedResponse
    {
        $pdf = Pdf::loadView('reports.monthly', [
            'rows' => app(ReportService::class)->rows($this->year, $this->month, $this->selectedOfficeId()),
            'period' => $this->periodLabel(),
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, $this->filename('pdf'), [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function render()
    {
        return view('livewire.admin.reports', [
            'rows' => app(ReportService::class)->rows($this->year, $this->month, $this->selectedOfficeId()),
            'offices' => $this->scope()->officeQuery()->orderBy('name')->get(),
            'period' => $this->periodLabel(),
            'scopeMessage' => $this->scope()->scopeMessage(),
        ]);
    }

    private function selectedOfficeId(): ?int
    {
        $scope = $this->scope();

        if ($scope->isGlobal()) {
            return $this->officeId !== '' ? (int) $this->officeId : null;
        }

        if ($scope->isBound()) {
            return $scope->officeId();
        }

        return -1;
    }

    private function scope(): AdminScope
    {
        return AdminScope::for(auth()->user());
    }

    private function periodLabel(): string
    {
        return now()->setDate($this->year, $this->month, 1)->translatedFormat('F Y');
    }

    private function filename(string $extension): string
    {
        return sprintf('rekap-absen-%04d-%02d.%s', $this->year, $this->month, $extension);
    }
}
