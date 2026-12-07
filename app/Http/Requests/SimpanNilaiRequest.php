<?php

namespace App\Http\Requests;

use App\Models\NilaiSiswa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanNilaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nilai' => ['required', 'array', 'min:1'],
            'nilai.*.nilai' => ['nullable', 'numeric', 'min:0'],
            'nilai.*.status' => ['required', Rule::in(array_keys(NilaiSiswa::STATUS))],
            'nilai.*.catatan' => ['nullable', 'string', 'max:255'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nilai' => 'daftar nilai',
            'nilai.*.nilai' => 'nilai siswa',
            'nilai.*.status' => 'status nilai',
            'nilai.*.catatan' => 'catatan',
        ];
    }
}
