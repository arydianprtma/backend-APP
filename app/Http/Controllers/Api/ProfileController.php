<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function update(Request $request)
    {
        $student = $request->user();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:students,email,' . $student->id, // Abaikan email milik sendiri saat cek unik
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'password' => 'nullable|min:6|confirmed', // Wajib ada password_confirmation jika password diisi
            'photo' => 'nullable|image|max:2048', // Max 2MB
        ]);

        // Update basic info
        $student->name = $request->name;
        $student->email = $request->email;
        $student->phone = $request->phone;
        $student->address = $request->address;

        // Update password if provided
        if ($request->filled('password')) {
            $student->password = Hash::make($request->password);
        }

        // Handle Photo Upload
        if ($request->hasFile('photo')) {
            // Hapus foto lama jika ada (dan bukan dummy/seeder)
            if ($student->photo && Storage::disk('public')->exists($student->photo)) {
                Storage::disk('public')->delete($student->photo);
            }
            // Simpan foto baru
            $path = $request->file('photo')->store('student-photos', 'public');
            $student->photo = $path;
        }

        $student->save();

        // Refresh model untuk mengambil data terbaru
        $student->refresh();
        $student->load('classroom'); // Penting: Load relasi agar data kelas tidak hilang di app

        return response()->json([
            'message' => 'Profil berhasil diperbarui',
            'data' => $student,
        ]);
    }
}
