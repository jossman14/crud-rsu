<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * CRUD web dan API untuk satu tabel. Turunan cukup menjelaskan kolomnya.
 *
 * Kunci definisi kolom: label, aturan, jenis (text|date|number|select|textarea),
 * opsi (nilai => label, atau Closure bila mahal dimuat), tampil (Closure untuk menampilkan), tabel (false = hanya di detail),
 * baca (true = dihitung server, tidak ada di formulir), rahasia (true = hanya pengelola).
 */
abstract class DataController extends Controller
{
    /** @var class-string<Model> */
    protected string $model;

    protected string $rute;

    protected string $judul;

    /** @var list<string> Kolom teks yang bisa dicari. */
    protected array $cari = [];

    /** @var list<string> Relasi yang ikut dimuat. */
    protected array $relasi = [];

    abstract protected function kolom(?Model $data = null): array;

    public function index(Request $request)
    {
        $cari = $request->string('q')->trim()->value();

        $daftar = $this->model::query()->with($this->relasi)
            ->when($cari !== '' && $this->cari, fn (Builder $query) => $query->where(function (Builder $q) use ($cari) {
                foreach ($this->cari as $kolom) {
                    $q->orWhereLike($kolom, '%'.addcslashes($cari, '%_\\').'%');
                }
            }))
            ->latest('id')->paginate(25)->withQueryString();

        return $this->halaman('data.index', ['daftar' => $daftar, 'cari' => $cari]);
    }

    public function create()
    {
        return $this->halaman('data.form', ['data' => new $this->model]);
    }

    public function store(Request $request)
    {
        $this->simpan(new $this->model, $request->validate($this->aturan()));

        return redirect()->route("{$this->rute}.index")->with('hasil', "{$this->judul} berhasil ditambahkan.");
    }

    public function show(string $id)
    {
        return $this->halaman('data.show', ['data' => $this->cariData($id)]);
    }

    public function edit(string $id)
    {
        return $this->halaman('data.form', ['data' => $this->cariData($id)]);
    }

    public function update(Request $request, string $id)
    {
        $data = $this->cariData($id);
        $this->simpan($data, $request->validate($this->aturan($data)));

        return redirect()->route("{$this->rute}.index")->with('hasil', "{$this->judul} berhasil diubah.");
    }

    public function destroy(string $id)
    {
        $data = $this->cariData($id);
        DB::transaction(fn () => $this->hapus($data));

        return redirect()->route("{$this->rute}.index")->with('hasil', "{$this->judul} berhasil dihapus.");
    }

    /**
     * Aturan kolom rujukan. Nilai yang tidak berubah tetap sah walau rujukannya sudah dihapus.
     */
    protected static function rujukan(?Model $data, string $kolom, string $tabel): array
    {
        if ($data && request()->input($kolom, $data->$kolom) == $data->$kolom) {
            return ['required'];
        }

        return ['required', Rule::exists($tabel, 'id')->withoutTrashed()];
    }

    // ---- API: bentuk respons lama ({pesan, data}) dipertahankan.

    public function get()
    {
        return $this->json('Success', $this->saring($this->model::all()));
    }

    public function getById(string $id)
    {
        return $this->json('Success', $this->saring($this->model::whereKey($id)->get()));
    }

    public function post(Request $request)
    {
        $data = $this->simpan(new $this->model, $request->validate($this->aturan()));

        return $this->json('behasil gan pesan post', $this->saring($data->fresh()));
    }

    public function put(string $id, Request $request)
    {
        if (! $data = $this->model::find($id)) {
            return response()->json(['pesan' => 'gagal gan pesan put'], 400);
        }

        // Ubah sebagian: hanya kolom yang dikirim dan berisi yang divalidasi.
        $kirim = array_keys(array_filter($request->all(), fn ($nilai) => filled($nilai)));
        $aturan = array_intersect_key($this->aturan($data), array_flip($kirim));
        $this->simpan($data, $request->validate($aturan));

        return $this->json('behasil gan pesan put', $this->saring($data->fresh()));
    }

    public function delete(string $id)
    {
        if (! $data = $this->model::find($id)) {
            return response()->json(['pesan' => 'gagal gan pesan put'], 400);
        }

        DB::transaction(fn () => $this->hapus($data));

        return response()->json(['pesan' => 'behasil gan pesan delete']);
    }

    // ---- Titik ubah untuk turunan.

    protected function simpan(Model $data, array $isi): Model
    {
        DB::transaction(fn () => $data->fill($isi)->save());

        return $data;
    }

    protected function hapus(Model $data): void
    {
        $data->delete();
    }

    protected function cariData(string $id): Model
    {
        return $this->model::with($this->relasi)->findOrFail($id);
    }

    private function aturan(?Model $data = null): array
    {
        return collect($this->kolom($data))->reject(fn ($k) => $k['baca'] ?? false)
            ->map(fn ($k) => $k['aturan'])->all();
    }

    /** Kolom yang boleh dilihat pengguna saat ini. */
    private function kolomTampil(?Model $data = null): array
    {
        return array_filter($this->kolom($data), fn ($k) => ! ($k['rahasia'] ?? false) || Gate::allows('master.kelola'));
    }

    protected function saring($data)
    {
        $rahasia = array_keys(array_diff_key($this->kolom(), $this->kolomTampil()));

        return $data->makeHidden($rahasia);
    }

    private function halaman(string $view, array $isi)
    {
        $data = $isi['data'] ?? null;

        return view($view, $isi + [
            'rute' => $this->rute,
            'judul' => $this->judul,
            'kolom' => $this->kolomTampil($data?->exists ? $data : null),
            'bisaCari' => (bool) $this->cari,
        ]);
    }

    private function json(string $pesan, $data)
    {
        return response()->json(['pesan' => $pesan, 'data' => $data]);
    }
}
