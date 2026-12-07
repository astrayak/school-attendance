<?php

namespace App\Http\Requests;

use App\Models\Kelas;
use App\Models\Penilaian;
use App\Models\Semester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PenilaianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isGuru() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'id_mata_pelajaran' => ['required', 'integer', 'exists:mata_pelajaran,id_mata_pelajaran'],
            'id_kelas' => ['required', 'integer', 'exists:kelas,id_kelas'],
            'id_semester' => ['required', 'integer', 'exists:semester,id_semester'],
            'id_jenis_penilaian' => [
                'required', 'integer',
                Rule::exists('jenis_penilaian', 'id_jenis_penilaian')->where('status_aktif', true),
            ],
            'bobot' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tanggal_penilaian' => ['required', 'date'],
            'batas_pengumpulan' => ['nullable', 'date', 'after_or_equal:tanggal_penilaian'],
            'skor_maksimal' => ['required', 'numeric', 'min:1', 'max:1000'],
            'status' => ['required', Rule::in(array_keys(Penilaian::STATUS))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama' => 'nama penilaian',
            'id_mata_pelajaran' => 'mata pelajaran',
            'id_kelas' => 'kelas',
            'id_semester' => 'semester',
            'id_jenis_penilaian' => 'jenis penilaian',
            'bobot' => 'bobot komponen',
            'tanggal_penilaian' => 'tanggal penilaian',
            'batas_pengumpulan' => 'batas pengumpulan',
            'skor_maksimal' => 'skor maksimal',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $semester = Semester::query()->find($this->integer('id_semester'));
                $kelas = Kelas::query()->find($this->integer('id_kelas'));

                if ($semester && $kelas && (int) $kelas->id_tahun_ajaran !== (int) $semester->id_tahun_ajaran) {
                    $validator->errors()->add(
                        'id_kelas',
                        'Kelas yang dipilih tidak berada pada tahun ajaran semester tersebut.',
                    );
                }
            },
        ];
    }
}
