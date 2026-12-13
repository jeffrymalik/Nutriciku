<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Address;
use App\Models\TermsVersion;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    private const PHONE = 'regex:/^(\+62|62|0)8[0-9]{7,12}$/';

    public function acceptTerms(Request $request): JsonResponse
    {
        $data = $request->validate(['terms_version_id' => ['required', 'integer']]);
        $current = TermsVersion::current();

        if ($current?->id !== (int) $data['terms_version_id']) {
            throw ValidationException::withMessages(['terms_version_id' => 'Versi S&K sudah berubah. Muat ulang halaman.']);
        }

        $request->user()->termsAcceptances()->firstOrCreate(['terms_version_id' => $current->id], ['accepted_at' => now()]);

        return response()->json(['message' => 'Terima kasih, persetujuan Anda tersimpan.']);
    }

    public function updateProfile(Request $request): UserResource
    {
        $request->user()->update($request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', self::PHONE],
        ]));

        return new UserResource($request->user());
    }

    public function preferences(Request $request): array
    {
        return $this->presentPreferences($request->user());
    }

    public function updatePreferences(Request $request): array
    {
        $data = $request->validate([
            'diet_type_id' => ['nullable', 'exists:diet_types,id'],
            'calorie_target' => ['nullable', 'integer', 'between:800,5000'],
            'disliked' => ['array', 'max:20'],
            'disliked.*' => ['string', 'max:50'],
            'allergen_ids' => ['array'],
            'allergen_ids.*' => ['integer', 'exists:allergens,id'],
        ]);
        $user = $request->user();

        DB::transaction(function () use ($user, $data) {
            $user->preference()->updateOrCreate([], [
                'diet_type_id' => $data['diet_type_id'] ?? null,
                'calorie_target' => $data['calorie_target'] ?? null,
                'disliked' => $data['disliked'] ?? [],
            ]);
            $user->allergens()->sync($data['allergen_ids'] ?? []);
        });

        return $this->presentPreferences($user->refresh());
    }

    public function addresses(Request $request): JsonResponse
    {
        return response()->json($request->user()->addresses()->with('zone')->orderByDesc('is_default')->orderBy('id')->get()->map($this->presentAddress(...)));
    }

    public function storeAddress(Request $request): JsonResponse
    {
        $address = $this->saveAddress($request, new Address(['user_id' => $request->user()->id]));

        return response()->json($this->presentAddress($address), 201);
    }

    public function updateAddress(Request $request, Address $address): JsonResponse
    {
        return response()->json($this->presentAddress($this->saveAddress($request, $address)));
    }

    public function destroyAddress(Address $address): JsonResponse
    {
        $address->delete();

        return response()->json(['message' => 'Alamat dihapus.']);
    }

    private function saveAddress(Request $request, Address $address): Address
    {
        $data = $request->validate([
            'zone_id' => ['required', Rule::exists('zones', 'id')->where('is_active', true)],
            'label' => ['required', 'string', 'max:50'],
            'recipient' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', self::PHONE],
            'detail' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_default' => ['boolean'],
        ]);

        return DB::transaction(function () use ($address, $data) {
            $others = Address::where('user_id', $address->user_id)->when($address->id, fn ($q, $id) => $q->whereKeyNot($id));
            $data['is_default'] = ($data['is_default'] ?? false) || (clone $others)->where('is_default', true)->doesntExist();

            if ($data['is_default']) {
                $others->update(['is_default' => false]);
            }

            $address->fill($data)->save();

            return $address->load('zone');
        });
    }

    private function presentAddress(Address $a): array
    {
        return [
            ...$a->only('id', 'label', 'recipient', 'phone', 'detail', 'notes', 'is_default', 'zone_id'),
            'zone' => $a->zone->name,
            'fee' => $a->zone->fee,
            'deliverable' => $a->zone->is_active,
        ];
    }

    private function presentPreferences(User $user): array
    {
        return [
            'diet_type_id' => $user->preference?->diet_type_id,
            'calorie_target' => $user->preference?->calorie_target,
            'disliked' => $user->preference?->disliked ?? [],
            'allergen_ids' => $user->allergens->pluck('id'),
        ];
    }
}
