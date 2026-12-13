<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PelangganController extends Controller
{
    public function index()
    {
        return response()->json([
            'message' => 'Daftar pelanggan berhasil diambil.',
            'data' => Pelanggan::orderBy('id_pelanggan')->get(),
        ]);
    }

    public function show(int $id)
    {
        $pelanggan = Pelanggan::findOrFail($id);

        return response()->json([
            'message' => 'Detail pelanggan berhasil diambil.',
            'data' => $pelanggan,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'nama' => 'required|string|max:150',
            'alamat' => 'required|string|max:255',
            'no_hp' => 'required|string|max:30',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Data pelanggan tidak valid.',
                'errors' => $validator->errors(),
            ], 400);
        }

        $pelanggan = \App\Models\Pelanggan::create($validator->validated());

        return response()->json([
            'message' => 'Pelanggan berhasil ditambahkan.',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'data' => $pelanggan,
        ], 201);
    }

    public function update(Request $request, int $id)
    {
        $pelanggan = Pelanggan::findOrFail($id);

        $validated = $request->validate([
            'nama' => 'sometimes|required|string|max:100',
            'alamat' => 'sometimes|required|string',
            'no_hp' => 'sometimes|required|string|max:20',
        ]);

        $pelanggan->update($validated);

        return response()->json([
            'message' => 'Pelanggan berhasil diperbarui.',
            'data' => $pelanggan->fresh(),
        ]);
    }

    public function destroy(int $id)
    {
        $pelanggan = Pelanggan::findOrFail($id);

        $pelanggan->delete();

        return response()->json([
            'message' => 'Pelanggan berhasil dihapus.',
        ]);
    }
}
