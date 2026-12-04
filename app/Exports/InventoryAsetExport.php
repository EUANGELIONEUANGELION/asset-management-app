<?php

namespace App\Exports;

use App\Models\Aset;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class InventoryAsetExport extends DefaultValueBinder implements
    FromCollection,
    WithHeadings,
    WithMapping,
    ShouldAutoSize,
    WithStyles,
    WithCustomValueBinder
{
    protected Request $request;
    protected $latestDistribusi;
    protected $latestKondisi;
    protected int $rowNumber = 0;

    public function __construct(Request $request)
    {
        $this->request = $request;
        $this->latestDistribusi = collect();
        $this->latestKondisi = collect();
    }

    /**
     * Semua string numerik (SAP, Accounting, SN, kode berawalan 0, "1E5")
     * dipaksa jadi teks supaya tidak jadi eksponensial / hilang nol di depan.
     * Kolom NO tetap angka karena bertipe int, bukan string.
     */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value) && $value !== '' && is_numeric($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function collection()
    {
        $query = Aset::with(['ptPemilik', 'attributes']);

        if ($this->request->filled('filter_status')) {
            $query->where('status', trim($this->request->filter_status));
        }
        if ($this->request->filled('filter_pt')) {
            $query->where('pt_pemilik_id', $this->request->filter_pt);
        }

        $assets   = $query->orderBy('no_aset', 'asc')->get();
        $assetIds = $assets->pluck('id')->toArray();

        // Penempatan terakhir
        if (Schema::hasTable('perpindahan_aset') && !empty($assetIds)) {
            $hasResetCol = Schema::hasColumn('perpindahan_aset', 'direset_at');

            $distRecords = collect();
            foreach (array_chunk($assetIds, 1000) as $chunk) {
                $distRecords = $distRecords->concat(
                    DB::table('perpindahan_aset')
                        ->leftJoin('master_lokasi', 'perpindahan_aset.master_lokasi_id', '=', 'master_lokasi.id')
                        ->leftJoin('master_departemen', 'perpindahan_aset.master_departemen_id', '=', 'master_departemen.id')
                        ->whereIn('perpindahan_aset.aset_id', $chunk)
                        ->select(
                            'perpindahan_aset.*',
                            DB::raw('COALESCE(master_lokasi.nama_lokasi, perpindahan_aset.lokasi_ruang) as lokasi_final'),
                            DB::raw('COALESCE(master_departemen.nama_departemen, perpindahan_aset.departemen) as dept_final')
                        )
                        ->orderByDesc('perpindahan_aset.id')
                        ->get()
                );
            }

            $this->latestDistribusi = $distRecords
                ->sortByDesc('id')
                ->groupBy('aset_id')
                ->map(function ($items) use ($hasResetCol) {
                    if ($hasResetCol) {
                        $active = $items->first(fn ($i) => is_null($i->direset_at));
                        if ($active) {
                            return $active;
                        }
                    }
                    return $items->first();
                });
        }

        // Foto & kondisi fisik terakhir
        if (Schema::hasTable('dokumentasi_aset') && !empty($assetIds)) {
            $kondRecords = collect();
            foreach (array_chunk($assetIds, 1000) as $chunk) {
                $kondRecords = $kondRecords->concat(
                    DB::table('dokumentasi_aset')
                        ->whereIn('aset_id', $chunk)
                        ->orderByDesc('id')
                        ->get()
                );
            }

            $this->latestKondisi = $kondRecords
                ->sortByDesc('id')
                ->unique('aset_id')
                ->keyBy('aset_id');
        }

        return $assets;
    }

    public function headings(): array
    {
        return [
            'NO', 'NO. ACCOUNTING', 'NO. SAP', 'NOMOR IT (QR/RFID)', 'HOSTNAME',
            'NO. DOKUMEN / PPA', 'NO. GARANSI', 'PERUSAHAAN PEMILIK (PT)',
            'STATUS UNIT', 'KONDISI FISIK', 'TGL PEMBELIAN', 'TAHUN', 'KATEGORI',
            'BRAND', 'TIPE / MODEL', 'PROCESSOR', 'RAM', 'STORAGE', 'VGA',
            'SERIAL NUMBER', 'SISTEM OPERASI', 'IP ADDRESS', 'MAC ADDRESS',
            'PEMEGANG / USER', 'DIVISI', 'DEPARTEMEN', 'LOKASI GEDUNG',
            'RUANGAN KERJA', 'NO. EDOC SERAH TERIMA', 'WAKTU SERAH',
        ];
    }

    /** Ambil nilai pertama yang tidak kosong, kalau semua kosong -> '—' */
    private function pick(...$values)
    {
        foreach ($values as $v) {
            if ($v !== null && trim((string) $v) !== '') {
                return $v;
            }
        }
        return '—';
    }

    /** Format tanggal aman (tidak jadi 01/01/1970 kalau tanggal invalid) */
    private function fmtDate($value, string $format): ?string
    {
        if (empty($value)) {
            return null;
        }
        try {
            return Carbon::parse($value)->format($format);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function map($asset): array
    {
        $this->rowNumber++;

        $attrs = $asset->attributes->mapWithKeys(function ($item) {
            return [strtolower(trim((string) $item->attribute_name)) => $item->attribute_value];
        })->toArray();

        $dist = $this->latestDistribusi->get($asset->id);
        $kond = $this->latestKondisi->get($asset->id);

        $pemegang = $this->pick($dist->nama_penerima ?? null, $attrs['nama_pengguna'] ?? null);
        $divisi   = $this->pick($dist->dept_final ?? null, $attrs['departemen'] ?? null, $attrs['divisi'] ?? null);
        $subDept  = $this->pick($dist->sub_departemen ?? null, $attrs['sub_departemen'] ?? null, $attrs['sub_dept'] ?? null);
        $lokasi   = $this->pick($dist->lokasi_final ?? null, $attrs['lokasi_ruang'] ?? null, $attrs['lokasi'] ?? null);
        $ruangan  = $this->pick($dist->ruangan ?? null, $attrs['ruangan'] ?? null, $attrs['ruang'] ?? null);
        $noEdoc   = $this->pick($dist->no_edoc_referensi ?? null, $attrs['no_edoc_referensi'] ?? null, $attrs['nomor_ppa'] ?? null);
        $tglSerah = $this->fmtDate($dist->created_at ?? null, 'd/m/Y H:i') ?? '—';

        $tglBeli    = $asset->tanggal_pembelian ?? ($attrs['tanggal_pembelian'] ?? null);
        $tglBeliFmt = $this->fmtDate($tglBeli, 'd/m/Y') ?? '—';
        $thnBeli    = $this->fmtDate($tglBeli, 'Y')
            ?? $this->pick($attrs['tahun_pembelian'] ?? null, $attrs['tahun_perolehan'] ?? null);
        if (is_numeric($thnBeli)) {
            $thnBeli = (int) $thnBeli; // tahun jadi angka asli
        }

        $kondisiTeks = $kond
            ? ($kond->kondisi === 'aman' ? 'Aman' : 'Dengan Catatan')
            : ($attrs['kondisi'] ?? 'Aman');

        return [
            $this->rowNumber,
            $this->pick($asset->no_aset),
            $this->pick($asset->no_sap),
            $this->pick($asset->rfid_code),
            $this->pick($asset->hostname),
            $this->pick($asset->nomor_dokumen, $attrs['nomor_ppa'] ?? null),
            $this->pick($asset->nomor_garansi),
            $asset->ptPemilik->nama_pt ?? 'PT Wismilak',
            strtoupper(str_replace('_', ' ', (string) $asset->status)),
            $kondisiTeks,
            $tglBeliFmt,
            $thnBeli,
            $this->pick($attrs['jenis'] ?? null, $attrs['kategori'] ?? null),
            $this->pick($attrs['brand'] ?? null),
            $this->pick($attrs['tipe'] ?? null),
            $this->pick($attrs['spec_processor'] ?? null, $attrs['processor'] ?? null),
            $this->pick($attrs['spec_ram'] ?? null, $attrs['ram'] ?? null),
            $this->pick($attrs['spec_storage'] ?? null, $attrs['storage'] ?? null),
            $this->pick($attrs['spec_vga'] ?? null, $attrs['vga'] ?? null),
            $this->pick($attrs['serial_number'] ?? null),
            $this->pick($attrs['spec_sistem_operasi'] ?? null, $attrs['os'] ?? null),
            $this->pick($attrs['ip_address'] ?? null),
            $this->pick($attrs['mac_address'] ?? null),
            $pemegang,
            $divisi,
            $subDept,
            $lokasi,
            $ruangan,
            $noEdoc,
            $tglSerah,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $highestRow    = $sheet->getHighestRow();
        $highestColumn = $sheet->getHighestColumn();
        $fullRange     = "A1:{$highestColumn}{$highestRow}";

        // Print A4 landscape
        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setFitToPage(true);   // WAJIB, tanpa ini FitToWidth diabaikan
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
        $pageSetup->setRowsToRepeatAtTopByStartAndEnd(1, 1);

        $sheet->getPageMargins()->setTop(0.5)->setRight(0.5)->setLeft(0.5)->setBottom(0.5);

        // Header
        $sheet->getStyle("A1:{$highestColumn}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10, 'name' => 'Calibri'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1AB394']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Border
        $sheet->getStyle($fullRange)->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // Alignment kolom tertentu (hanya jika ada data)
        if ($highestRow >= 2) {
            $sheet->getStyle("A2:E{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("I2:L{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // Header tetap terlihat saat scroll, plus filter
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$highestColumn}1");

        return [];
    }
}