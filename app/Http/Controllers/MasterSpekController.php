<?php

namespace App\Http\Controllers;

use App\Models\MasterAssetCategory;
use App\Models\MasterSpecField;
use App\Models\MasterSpecOption;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MasterSpekController extends Controller
{
    private const FIELD_KATEGORI = ['kode', 'nama_tampil', 'is_active'];
    private const FIELD_FIELD    = ['category_id', 'field_key', 'label', 'input_type', 'placeholder', 'is_required', 'is_optional', 'sort_order'];
    private const FIELD_OPSI     = ['field_id', 'value', 'sort_order'];

    // ────────────────────────────────────────────────────────
    // HELPER AUDIT TRAIL (Spatie Activitylog)
    // ────────────────────────────────────────────────────────

    private function catat(string $logName, string $event, string $deskripsi, Model $model, array $properties = []): void
    {
        activity($logName)
            ->performedOn($model)
            ->causedBy(Auth::user())
            ->event($event)
            ->withProperties($properties)
            ->log($deskripsi);
    }

    /** Ambil kolom yang berubah. Panggil setelah fill() dan SEBELUM save(). */
    private function perubahan(Model $model): array
    {
        $baru = $model->getDirty();
        unset($baru['updated_at']);

        return ['old' => array_intersect_key($model->getOriginal(), $baru), 'attributes' => $baru];
    }

    private function statusTeks(array $perubahan): string
    {
        if (!array_key_exists('is_active', $perubahan['attributes'])) {
            return '';
        }

        $teks = fn ($v) => (int) $v === 1 ? 'Aktif' : 'Nonaktif';

        return ' | Status: ' . $teks($perubahan['old']['is_active'] ?? 0)
            . ' → ' . $teks($perubahan['attributes']['is_active']);
    }

    private function namaAktor(): string
    {
        $user = Auth::user();

        return $user->nama ?? $user->name ?? 'Sistem';
    }

    private function kodeKategori($categoryId): string
    {
        return MasterAssetCategory::find($categoryId)?->kode ?? '-';
    }

    // ────────────────────────────────────────────────────────
    // HELPER — Generate kode otomatis dari nama_tampil (Kategori)
    // ────────────────────────────────────────────────────────

    private function generateKode(string $namaTampil, ?int $ignoreId = null, bool &$isModified = false): string
    {
        $kode = strtoupper(preg_replace('/[^A-Z0-9]+/', '_', strtoupper(trim($namaTampil))));
        $kode = trim($kode, '_');

        $kodeAsli = $kode;
        $counter  = 1;
        $isModified = false;

        while (
            MasterAssetCategory::where('kode', $kode)
                ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $isModified = true;
            $kode = $kodeAsli . '_' . $counter;
            $counter++;
        }

        return $kode;
    }

    // ────────────────────────────────────────────────────────
    // HELPER — Generate field_key otomatis dari label (Field)
    // ────────────────────────────────────────────────────────

    private function generateFieldKey(string $label, int $categoryId, ?int $ignoreId = null, bool &$isModified = false): string
    {
        $key = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', trim($label)));
        $key = trim($key, '_');

        if (empty($key)) {
            $key = 'field';
        }

        $keyAsli = $key;
        $counter = 1;
        $isModified = false;

        while (
            MasterSpecField::where('category_id', $categoryId)
                ->where('field_key', $key)
                ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $isModified = true;
            $key = $keyAsli . '_' . $counter;
            $counter++;
        }

        return $key;
    }

    // ────────────────────────────────────────────────────────
    // KATEGORI — Index
    // ────────────────────────────────────────────────────────

    public function index()
    {
        $kategori = MasterAssetCategory::withCount('specFields')->orderBy('kode')->get();

        // Hitung total unit aset aktif yang memakai masing-masing kategori
        foreach ($kategori as $kat) {
            $kat->total_aset_terpakai = DB::table('asset_attributes')
                ->where('attribute_name', 'jenis')
                ->where('attribute_value', $kat->kode)
                ->count();
        }

        return view('master_spek.index', compact('kategori'));
    }

    // ────────────────────────────────────────────────────────
    // KATEGORI — Store
    // ────────────────────────────────────────────────────────

    public function storeKategori(Request $request)
    {
        $request->validate([
            'nama_tampil' => 'required|string|max:100',
        ]);

        $isModified = false;
        $kode = $this->generateKode($request->nama_tampil, null, $isModified);

        DB::transaction(function () use ($request, $kode) {
            $kategori = MasterAssetCategory::create([
                'kode'        => $kode,
                'nama_tampil' => trim($request->nama_tampil),
                'is_active'   => 1,
            ]);

            $this->catat(
                'master_spek_kategori',
                'created',
                "Kategori Spesifikasi ditambahkan: \"{$kode}\" - \"{$kategori->nama_tampil}\" | Status: Aktif | Oleh: {$this->namaAktor()}.",
                $kategori,
                ['attributes' => $kategori->only(self::FIELD_KATEGORI)]
            );
        });

        if ($isModified) {
            return redirect()->route('master_spek.index')
                ->with('toast_warning', "Kategori tersimpan, namun kode disesuaikan menjadi '{$kode}' karena kode serupa sudah terdaftar.");
        }

        return redirect()->route('master_spek.index')
            ->with('toast_success', "Kategori '{$kode}' berhasil ditambahkan.");
    }

    // ────────────────────────────────────────────────────────
    // KATEGORI — Update
    // ────────────────────────────────────────────────────────

    public function updateKategori(Request $request, $id)
    {
        $kategori = MasterAssetCategory::findOrFail($id);

        $request->validate([
            'nama_tampil' => 'required|string|max:100',
            'is_active'   => 'nullable|boolean',
        ]);

        $newActive = $request->has('is_active') ? $request->boolean('is_active') : $kategori->is_active;

        if (trim($kategori->nama_tampil) === trim($request->nama_tampil) && (bool)$kategori->is_active === (bool)$newActive) {
            return redirect()->route('master_spek.index')
                ->with('toast_warning', "Tidak ada perubahan data pada kategori '{$kategori->kode}'.");
        }

        DB::transaction(function () use ($request, $kategori, $newActive) {
            $namaLama = $kategori->nama_tampil;
            $namaBaru = trim($request->nama_tampil);

            $kategori->fill([
                'nama_tampil' => $namaBaru,
                'is_active'   => (int) $newActive,
            ]);
            $perubahan = $this->perubahan($kategori);
            $kategori->save();

            if (empty($perubahan['attributes'])) {
                return;
            }

            $deskripsi = $namaLama !== $namaBaru
                ? "Kategori Spesifikasi diperbarui: \"{$namaLama}\" → \"{$namaBaru}\""
                : "Kategori Spesifikasi diperbarui: \"{$namaLama}\"";
            $deskripsi .= " | Kode: {$kategori->kode}" . $this->statusTeks($perubahan);

            $this->catat('master_spek_kategori', 'updated', "{$deskripsi} | Oleh: {$this->namaAktor()}.", $kategori, $perubahan);
        });

        return redirect()->route('master_spek.index')
            ->with('toast_success', "Kategori '{$kategori->kode}' berhasil diperbarui.");
    }

    // ────────────────────────────────────────────────────────
    // KATEGORI — Destroy
    // ────────────────────────────────────────────────────────

    public function destroyKategori($id)
    {
        $kategori = MasterAssetCategory::findOrFail($id);

        $jumlahAset = DB::table('asset_attributes')
            ->where('attribute_name', 'jenis')
            ->where('attribute_value', $kategori->kode)
            ->count();

        if ($jumlahAset > 0) {
            return redirect()->route('master_spek.index')
                ->with('toast_error', "Kategori '{$kategori->kode}' tidak bisa dihapus karena masih digunakan oleh {$jumlahAset} aset.");
        }

        DB::transaction(function () use ($kategori) {
            $jumlahField = $kategori->specFields()->count();

            // Catat SEBELUM data dihapus
            $this->catat(
                'master_spek_kategori',
                'deleted',
                "Kategori Spesifikasi dihapus: \"{$kategori->kode}\" - \"{$kategori->nama_tampil}\" | Field terdaftar: {$jumlahField} | Oleh: {$this->namaAktor()}.",
                $kategori,
                ['old' => $kategori->only(self::FIELD_KATEGORI)]
            );

            $kategori->delete();
        });

        return redirect()->route('master_spek.index')
            ->with('toast_success', "Kategori '{$kategori->kode}' berhasil dihapus.");
    }

    // ────────────────────────────────────────────────────────
    // FIELD — Manage
    // ────────────────────────────────────────────────────────

    public function manageFields($id)
    {
        $kategori = MasterAssetCategory::with(['specFields.options'])->findOrFail($id);
        return view('master_spek.manage_fields', compact('kategori'));
    }

    // ────────────────────────────────────────────────────────
    // FIELD — Store
    // ────────────────────────────────────────────────────────

    public function storeField(Request $request, $id)
    {
        $request->validate([
            'label'       => 'required|string|max:150',
            'input_type'  => 'required|in:select,text',
            'placeholder' => 'nullable|string|max:200',
            'is_required' => 'boolean',
            'is_optional' => 'boolean',
        ]);

        $kategori  = MasterAssetCategory::findOrFail($id);
        $lastOrder = $kategori->specFields()->max('sort_order') ?? -1;

        $isModified = false;
        $fieldKey = $this->generateFieldKey($request->label, $id, null, $isModified);

        DB::transaction(function () use ($request, $id, $fieldKey, $lastOrder, $kategori) {
            $field = MasterSpecField::create([
                'category_id' => $id,
                'field_key'   => $fieldKey,
                'label'       => trim($request->label),
                'input_type'  => $request->input_type,
                'placeholder' => $request->placeholder,
                'is_required' => (int) $request->boolean('is_required', true),
                'is_optional' => (int) $request->boolean('is_optional', false),
                'sort_order'  => $lastOrder + 1,
            ]);

            $this->catat(
                'master_spek_field',
                'created',
                "Field Spesifikasi ditambahkan: \"{$field->label}\" ({$fieldKey}) | Kategori: {$kategori->kode} | Tipe: {$field->input_type} | Oleh: {$this->namaAktor()}.",
                $field,
                ['attributes' => $field->only(self::FIELD_FIELD)]
            );
        });

        if ($isModified) {
            return redirect()->route('master_spek.fields.manage', $id)
                ->with('toast_warning', "Field '{$request->label}' tersimpan, namun key diubah menjadi '{$fieldKey}' untuk mencegah duplikasi.");
        }

        return redirect()->route('master_spek.fields.manage', $id)
            ->with('toast_success', "Field '{$request->label}' ({$fieldKey}) berhasil ditambahkan.");
    }

    // ────────────────────────────────────────────────────────
    // FIELD — Update
    // ────────────────────────────────────────────────────────

    public function updateField(Request $request, $id)
    {
        $field = MasterSpecField::findOrFail($id);

        $request->validate([
            'label'       => 'required|string|max:150',
            'input_type'  => 'required|in:select,text',
            'placeholder' => 'nullable|string|max:200',
            'is_required' => 'boolean',
            'is_optional' => 'boolean',
        ]);

        $newReq = $request->boolean('is_required', true);
        $newOpt = $request->boolean('is_optional', false);

        if (
            trim($field->label) === trim($request->label) &&
            $field->input_type === $request->input_type &&
            trim((string)$field->placeholder) === trim((string)$request->placeholder) &&
            (bool)$field->is_required === (bool)$newReq &&
            (bool)$field->is_optional === (bool)$newOpt
        ) {
            return redirect()->route('master_spek.fields.manage', $field->category_id)
                ->with('toast_warning', "Tidak ada perubahan konfigurasi pada field '{$field->label}'.");
        }

        DB::transaction(function () use ($request, $field, $newReq, $newOpt) {
            $labelLama = $field->label;
            $labelBaru = trim($request->label);

            $field->fill([
                'label'       => $labelBaru,
                'input_type'  => $request->input_type,
                'placeholder' => $request->placeholder,
                'is_required' => (int) $newReq,
                'is_optional' => (int) $newOpt,
            ]);
            $perubahan = $this->perubahan($field);
            $field->save();

            if (empty($perubahan['attributes'])) {
                return;
            }

            $deskripsi = $labelLama !== $labelBaru
                ? "Field Spesifikasi diperbarui: \"{$labelLama}\" → \"{$labelBaru}\""
                : "Field Spesifikasi diperbarui: \"{$labelLama}\"";
            $deskripsi .= " | Key: {$field->field_key} | Kategori: {$this->kodeKategori($field->category_id)}"
                . ' | Kolom berubah: ' . implode(', ', array_keys($perubahan['attributes']));

            $this->catat('master_spek_field', 'updated', "{$deskripsi} | Oleh: {$this->namaAktor()}.", $field, $perubahan);
        });

        return redirect()->route('master_spek.fields.manage', $field->category_id)
            ->with('toast_success', "Field '{$field->label}' berhasil diperbarui.");
    }

    // ────────────────────────────────────────────────────────
    // FIELD — Destroy
    // ────────────────────────────────────────────────────────

    public function destroyField($id)
    {
        $field = MasterSpecField::findOrFail($id);
        $catId = $field->category_id;
        $label = $field->label;

        $hapusOrphan = 0;

        DB::transaction(function () use ($field, $label, &$hapusOrphan) {
            $jumlahOpsi = $field->options()->count();

            $hapusOrphan = DB::table('asset_attributes')
                ->where('attribute_name', $field->field_key)
                ->delete();

            // Catat SEBELUM field dihapus
            $this->catat(
                'master_spek_field',
                'deleted',
                "Field Spesifikasi dihapus: \"{$label}\" ({$field->field_key}) | Kategori: {$this->kodeKategori($field->category_id)}"
                    . " | Opsi terdaftar: {$jumlahOpsi} | Data spesifikasi aset ikut dibersihkan: {$hapusOrphan} baris"
                    . " | Oleh: {$this->namaAktor()}.",
                $field,
                ['old' => $field->only(self::FIELD_FIELD)]
            );

            $field->delete();
        });

        if ($hapusOrphan > 0) {
            return redirect()->route('master_spek.fields.manage', $catId)
                ->with('toast_warning', "Field '{$label}' dihapus. Perhatian: {$hapusOrphan} data spesifikasi aset terkait ikut dibersihkan.");
        }

        return redirect()->route('master_spek.fields.manage', $catId)
            ->with('toast_success', "Field '{$label}' berhasil dihapus.");
    }

    // ────────────────────────────────────────────────────────
    // OPSI — Store
    // ────────────────────────────────────────────────────────

    public function storeOption(Request $request, $id)
    {
        $request->validate([
            'value' => [
                'required', 'string', 'max:150',
                Rule::unique('master_spec_options', 'value')->where('field_id', $id),
            ],
        ], [
            'value.unique' => 'Opsi ini sudah terdaftar.',
        ]);

        $field     = MasterSpecField::findOrFail($id);
        $lastOrder = $field->options()->max('sort_order') ?? -1;

        DB::transaction(function () use ($request, $id, $field, $lastOrder) {
            $option = MasterSpecOption::create([
                'field_id'   => $id,
                'value'      => trim($request->value),
                'sort_order' => $lastOrder + 1,
            ]);

            $this->catat(
                'master_spek_opsi',
                'created',
                "Opsi Spesifikasi ditambahkan: \"{$option->value}\" | Field: {$field->label} ({$field->field_key}) | Oleh: {$this->namaAktor()}.",
                $option,
                ['attributes' => $option->only(self::FIELD_OPSI)]
            );
        });

        return redirect()->route('master_spek.fields.manage', $field->category_id)
            ->with('toast_success', "Opsi '{$request->value}' berhasil ditambahkan.");
    }

    // ────────────────────────────────────────────────────────
    // OPSI — Update
    // ────────────────────────────────────────────────────────

    public function updateOption(Request $request, $id)
    {
        $option    = MasterSpecOption::findOrFail($id);
        $catId     = $option->field->category_id;
        $nilaiLama = trim($option->value);
        $nilaiBaru = trim($request->value);

        if ($nilaiLama === $nilaiBaru) {
            return redirect()->route('master_spek.fields.manage', $catId)
                ->with('toast_warning', "Nilai opsi tidak berubah ('{$nilaiLama}').");
        }

        $request->validate([
            'value' => [
                'required', 'string', 'max:150',
                Rule::unique('master_spec_options', 'value')
                    ->where('field_id', $option->field_id)
                    ->ignore($option->id),
            ],
        ], [
            'value.unique' => 'Opsi ini sudah terdaftar.',
        ]);

        $migratedCount = 0;

        DB::transaction(function () use ($option, $nilaiLama, $nilaiBaru, &$migratedCount) {
            $option->fill(['value' => $nilaiBaru]);
            $perubahan = $this->perubahan($option);
            $option->save();

            $migratedCount = DB::table('asset_attributes')
                ->where('attribute_name', $option->field->field_key)
                ->where('attribute_value', $nilaiLama)
                ->update([
                    'attribute_value' => $nilaiBaru,
                    'updated_at'      => now(),
                ]);

            $this->catat(
                'master_spek_opsi',
                'updated',
                "Opsi Spesifikasi diperbarui: \"{$nilaiLama}\" → \"{$nilaiBaru}\" | Field: {$option->field->label}"
                    . " | Data aset disinkronkan: {$migratedCount} baris | Oleh: {$this->namaAktor()}.",
                $option,
                $perubahan
            );
        });

        if ($migratedCount > 0) {
            return redirect()->route('master_spek.fields.manage', $catId)
                ->with('toast_warning', "Opsi diubah ke '{$nilaiBaru}'. Sebanyak {$migratedCount} data aset lama telah otomatis disinkronkan.");
        }

        return redirect()->route('master_spek.fields.manage', $catId)
            ->with('toast_success', "Opsi berhasil diperbarui.");
    }

    // ────────────────────────────────────────────────────────
    // OPSI — Destroy
    // ────────────────────────────────────────────────────────

    public function destroyOption($id)
    {
        $option = MasterSpecOption::findOrFail($id);
        $catId  = $option->field->category_id;
        $nilai  = $option->value;

        $terpakai = DB::table('asset_attributes')
            ->where('attribute_name', $option->field->field_key)
            ->where('attribute_value', $nilai)
            ->count();

        DB::transaction(function () use ($option, $nilai, $terpakai) {
            // Catat SEBELUM data dihapus
            $this->catat(
                'master_spek_opsi',
                'deleted',
                "Opsi Spesifikasi dihapus: \"{$nilai}\" | Field: {$option->field->label} | Masih tercatat di aset: {$terpakai} | Oleh: {$this->namaAktor()}.",
                $option,
                ['old' => $option->only(self::FIELD_OPSI)]
            );

            $option->delete();
        });

        if ($terpakai > 0) {
            return redirect()->route('master_spek.fields.manage', $catId)
                ->with('toast_warning', "Opsi '{$nilai}' dihapus dari master, namun ada {$terpakai} aset yang masih mencatat nilai ini.");
        }

        return redirect()->route('master_spek.fields.manage', $catId)
            ->with('toast_success', "Opsi '{$nilai}' berhasil dihapus.");
    }
}