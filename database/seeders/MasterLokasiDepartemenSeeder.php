<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MasterLokasi;
use App\Models\MasterDepartemen;
use App\Models\MasterSubDepartemen;
use Illuminate\Support\Facades\DB;

class MasterLokasiDepartemenSeeder extends Seeder
{
    public function run(): void
    {
        DB::beginTransaction();
        try {
            // ── 1. Data Master Lokasi / Kantor ──
            $daftarLokasi = [
                'Grha Wismilak',
                'Graha Wismilak',
                'Darmo',
                'Mojopahit',
                'Wahidin',
                'Pos Security',
                'GD Factory - Bojonegoro 1',
                'GD Factory - Bojonegoro 2',
                'GD Factory - Buntaran 09',
                'WIM Factory - Buntaran 18',
                'WIM Factory - Buntaran 9A',
                'Area Banjarmasin',
                'Area Bogor',
                'Area Jakarta',
                'Area Jember',
                'Area Jogja',
                'Area Jombang',
                'Area Kediri',
                'Area Medan',
                'Area Pamekasan',
                'Area Pati',
                'Area Semarang',
                'Area Solo',
                'Area Surabaya',
                'Area Tegal',
            ];

            foreach (array_unique($daftarLokasi) as $lokasi) {
                MasterLokasi::firstOrCreate(['nama_lokasi' => trim($lokasi)]);
            }

            // ── 2. Data Master Departemen & Sub Departemen ──
            $struktur = [
                'Factory' => [
                    'Primary',
                    'Secondary',
                    'PPIC',
                    'Factory Laboratory',
                    'QA',
                    'R&D',
                    'Safety',
                    'Engineering',
                    'DDC IQA',
                ],
                'Marketing' => [
                    'General Marketing',
                    'Modern Trade & Cigar',
                    'SKT Brand Team',
                    'SKM Brand Team',
                    'Marketing Controller',
                ],
                'Sales Field Marketing' => [
                    'General SFM',
                    'Regional Sales Manager (RSM)',
                    'Area Sales Manager (ASM)',
                    'Area Sales',
                    'Area Modern Trade',
                    'Regional Marketing Manager (RMM)',
                    'Area Marketing Manager (AMM)',
                    'Area Marketing Supervisor (AMS)',
                    'Promotor',
                    'Regional Administration Supervisor (RAS)',
                    'Area Sales Administrator (ASA)',
                    'Area Marketing Administrator (AMA)',
                    'Area Finance Administrator (AFA)',
                    'Area Administration Supervisor (AAS)',
                    'AWH',
                ],
                'Human Resource' => [
                    'Personal & Welfare',
                    'C&B & HRIS',
                    'People & Organizational Development',
                    'Health',
                    'Recruitment',
                    'People Culture & Experience',
                ],
                'Information Technology' => [
                    'General IT',
                    'SAP',
                    'Technical Support',
                    'Application Development',
                    'Digital Solution',
                ],
                'Finance Accounting & Tax' => [
                    'Finance',
                    'Accounting',
                    'Tax',
                ],
                'WIM Filter' => [],
                'Support' => [
                    'Internal Audit',
                    'Legal & Permit',
                    'Logistic',
                    'Marketing Service',
                    'Procurement',
                ],
            ];

            foreach ($struktur as $deptName => $subDepts) {
                $dept = MasterDepartemen::firstOrCreate(['nama_departemen' => $deptName]);

                foreach ($subDepts as $sub) {
                    MasterSubDepartemen::firstOrCreate([
                        'departemen_id'        => $dept->id,
                        'nama_sub_departemen'  => $sub,
                    ]);
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}