<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_penilaian', function (Blueprint $table) {
            $table->bigIncrements('id_jenis_penilaian');
            $table->string('kode', 30)->unique('uq_jenis_penilaian_kode');
            $table->string('nama', 80);
            $table->text('deskripsi')->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('status_aktif')->default(true);
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->index(['status_aktif', 'urutan'], 'idx_jenis_penilaian_aktif');
        });

        Schema::create('komponen_penilaian', function (Blueprint $table) {
            $table->bigIncrements('id_komponen_penilaian');
            $table->unsignedBigInteger('id_mata_pelajaran');
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_semester');
            $table->unsignedBigInteger('id_jenis_penilaian');
            $table->decimal('bobot', 5, 2)->default(0);
            $table->boolean('status_aktif')->default(true);
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->unique(
                ['id_mata_pelajaran', 'id_kelas', 'id_semester', 'id_jenis_penilaian'],
                'uq_komponen_mapel_kelas_semester_jenis'
            );
            $table->index(['id_semester', 'id_kelas'], 'idx_komponen_semester_kelas');

            $table->foreign('id_mata_pelajaran', 'fk_komponen_mapel')
                ->references('id_mata_pelajaran')->on('mata_pelajaran')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_kelas', 'fk_komponen_kelas')
                ->references('id_kelas')->on('kelas')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_semester', 'fk_komponen_semester')
                ->references('id_semester')->on('semester')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_jenis_penilaian', 'fk_komponen_jenis')
                ->references('id_jenis_penilaian')->on('jenis_penilaian')
                ->restrictOnDelete()->cascadeOnUpdate();
        });

        Schema::create('penilaian', function (Blueprint $table) {
            $table->bigIncrements('id_penilaian');
            $table->unsignedBigInteger('id_komponen_penilaian');
            $table->unsignedBigInteger('id_guru');
            $table->unsignedBigInteger('id_mata_pelajaran');
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_semester');
            $table->unsignedBigInteger('id_tahun_ajaran');
            $table->string('nama', 150);
            $table->text('deskripsi')->nullable();
            $table->date('tanggal_penilaian');
            $table->date('batas_pengumpulan')->nullable();
            $table->decimal('skor_maksimal', 6, 2)->default(100);
            $table->enum('status', ['draf', 'berlangsung', 'selesai', 'arsip'])->default('draf');
            $table->boolean('dipublikasikan')->default(false);
            $table->dateTime('dipublikasikan_pada')->nullable();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->index(['id_mata_pelajaran', 'id_kelas', 'id_semester'], 'idx_penilaian_scope');
            $table->index(['id_semester', 'status'], 'idx_penilaian_semester_status');
            $table->index(['id_guru', 'id_semester'], 'idx_penilaian_guru_semester');

            $table->foreign('id_komponen_penilaian', 'fk_penilaian_komponen')
                ->references('id_komponen_penilaian')->on('komponen_penilaian')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_guru', 'fk_penilaian_guru')
                ->references('id_guru')->on('guru')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_mata_pelajaran', 'fk_penilaian_mapel')
                ->references('id_mata_pelajaran')->on('mata_pelajaran')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_kelas', 'fk_penilaian_kelas')
                ->references('id_kelas')->on('kelas')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_semester', 'fk_penilaian_semester')
                ->references('id_semester')->on('semester')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_tahun_ajaran', 'fk_penilaian_tahun_ajaran')
                ->references('id_tahun_ajaran')->on('tahun_ajaran')
                ->restrictOnDelete()->cascadeOnUpdate();
        });

        Schema::create('nilai_siswa', function (Blueprint $table) {
            $table->bigIncrements('id_nilai');
            $table->unsignedBigInteger('id_penilaian');
            $table->unsignedBigInteger('id_siswa');
            $table->decimal('nilai', 6, 2)->nullable();
            $table->enum('status_nilai', ['belum', 'dinilai', 'tidak_mengikuti', 'remedial'])->default('belum');
            $table->string('catatan', 255)->nullable();
            $table->unsignedBigInteger('id_pengguna_penilai')->nullable();
            $table->dateTime('dinilai_pada')->nullable();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->unique(['id_penilaian', 'id_siswa'], 'uq_nilai_penilaian_siswa');
            $table->index(['id_siswa', 'status_nilai'], 'idx_nilai_siswa_status');

            $table->foreign('id_penilaian', 'fk_nilai_penilaian')
                ->references('id_penilaian')->on('penilaian')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_siswa', 'fk_nilai_siswa')
                ->references('id_siswa')->on('siswa')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_pengguna_penilai', 'fk_nilai_penilai')
                ->references('id_pengguna')->on('pengguna')
                ->nullOnDelete()->cascadeOnUpdate();
        });

        Schema::create('remedial_nilai', function (Blueprint $table) {
            $table->bigIncrements('id_remedial');
            $table->unsignedBigInteger('id_nilai');
            $table->decimal('nilai_remedial', 6, 2);
            $table->date('tanggal_remedial')->nullable();
            $table->string('catatan', 255)->nullable();
            $table->unsignedBigInteger('id_pengguna_pembuat')->nullable();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->index(['id_nilai', 'dibuat_pada'], 'idx_remedial_nilai_waktu');

            $table->foreign('id_nilai', 'fk_remedial_nilai')
                ->references('id_nilai')->on('nilai_siswa')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('id_pengguna_pembuat', 'fk_remedial_pembuat')
                ->references('id_pengguna')->on('pengguna')
                ->nullOnDelete()->cascadeOnUpdate();
        });

        Schema::create('riwayat_nilai', function (Blueprint $table) {
            $table->bigIncrements('id_riwayat_nilai');
            $table->unsignedBigInteger('id_nilai');
            $table->decimal('nilai_sebelumnya', 6, 2)->nullable();
            $table->decimal('nilai_sesudahnya', 6, 2)->nullable();
            $table->string('status_sebelumnya', 30)->nullable();
            $table->string('status_sesudahnya', 30)->nullable();
            $table->string('alasan_perubahan', 255)->nullable();
            $table->unsignedBigInteger('id_pengguna');
            $table->dateTime('waktu_perubahan');
            $table->timestamp('dibuat_pada')->nullable();

            $table->index(['id_nilai', 'waktu_perubahan'], 'idx_riwayat_nilai_waktu');

            $table->foreign('id_nilai', 'fk_riwayat_nilai')
                ->references('id_nilai')->on('nilai_siswa')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_pengguna', 'fk_riwayat_nilai_pengguna')
                ->references('id_pengguna')->on('pengguna')
                ->restrictOnDelete()->cascadeOnUpdate();
        });

        Schema::create('kriteria_ketuntasan', function (Blueprint $table) {
            $table->bigIncrements('id_kriteria');
            $table->unsignedBigInteger('id_semester');
            $table->unsignedBigInteger('id_mata_pelajaran')->nullable();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->decimal('nilai_kkm', 6, 2);
            $table->string('deskripsi', 255)->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->index(['id_semester', 'id_mata_pelajaran', 'id_kelas'], 'idx_kriteria_scope');

            $table->foreign('id_semester', 'fk_kriteria_semester')
                ->references('id_semester')->on('semester')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_mata_pelajaran', 'fk_kriteria_mapel')
                ->references('id_mata_pelajaran')->on('mata_pelajaran')
                ->nullOnDelete()->cascadeOnUpdate();
            $table->foreign('id_kelas', 'fk_kriteria_kelas')
                ->references('id_kelas')->on('kelas')
                ->nullOnDelete()->cascadeOnUpdate();
        });

        Schema::create('kunci_nilai', function (Blueprint $table) {
            $table->bigIncrements('id_kunci_nilai');
            $table->unsignedBigInteger('id_semester')->unique('uq_kunci_nilai_semester');
            $table->boolean('terkunci')->default(false);
            $table->unsignedBigInteger('id_pengguna_terakhir')->nullable();
            $table->dateTime('terkunci_pada')->nullable();
            $table->string('catatan', 255)->nullable();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->foreign('id_semester', 'fk_kunci_nilai_semester')
                ->references('id_semester')->on('semester')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_pengguna_terakhir', 'fk_kunci_nilai_pengguna')
                ->references('id_pengguna')->on('pengguna')
                ->nullOnDelete()->cascadeOnUpdate();
        });

        if (DB::table('jenis_penilaian')->count() === 0) {
            $jenis = [
                ['tugas', 'Tugas', 'Pekerjaan rumah atau tugas terstruktur.'],
                ['kuis', 'Kuis', 'Penilaian singkat di tengah pembelajaran.'],
                ['ulangan_harian', 'Ulangan Harian', 'Ulangan per kompetensi dasar.'],
                ['uts', 'Ujian Tengah Semester', 'Penilaian tengah semester.'],
                ['uas', 'Ujian Akhir Semester', 'Penilaian akhir semester.'],
                ['praktik', 'Praktik', 'Penilaian keterampilan atau praktikum.'],
                ['proyek', 'Proyek', 'Penilaian proyek berbasis produk.'],
                ['presentasi', 'Presentasi', 'Penilaian kemampuan presentasi.'],
                ['portofolio', 'Portofolio', 'Kumpulan karya belajar siswa.'],
                ['partisipasi', 'Partisipasi', 'Penilaian keterlibatan di kelas.'],
                ['lainnya', 'Penilaian Lainnya', 'Jenis penilaian tambahan sesuai kebijakan sekolah.'],
            ];

            $waktu = now();

            DB::table('jenis_penilaian')->insert(array_map(
                fn (array $item, int $indeks) => [
                    'kode' => $item[0],
                    'nama' => $item[1],
                    'deskripsi' => $item[2],
                    'urutan' => ($indeks + 1) * 10,
                    'status_aktif' => true,
                    'dibuat_pada' => $waktu,
                    'diperbarui_pada' => $waktu,
                ],
                $jenis,
                array_keys($jenis),
            ));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kunci_nilai');
        Schema::dropIfExists('kriteria_ketuntasan');
        Schema::dropIfExists('riwayat_nilai');
        Schema::dropIfExists('remedial_nilai');
        Schema::dropIfExists('nilai_siswa');
        Schema::dropIfExists('penilaian');
        Schema::dropIfExists('komponen_penilaian');
        Schema::dropIfExists('jenis_penilaian');
    }
};
