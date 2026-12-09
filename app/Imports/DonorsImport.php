<?php

namespace App\Imports;

use App\Models\Donor;
use App\Models\DonorCategory;
use App\Services\WaResponderService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class DonorsImport implements ToCollection, WithHeadingRow
{
    public int $created = 0;

    public int $updated = 0;

    public int $skipped = 0;

    public function __construct(
        protected WaResponderService $waResponder,
        protected ?int $defaultCategoryId = null,
        protected ?int $createdBy = null
    ) {
    }

    public function collection(Collection $rows): void
    {
        $categoryCache = DonorCategory::all()->keyBy(fn (DonorCategory $c) => Str::lower($c->name));

        foreach ($rows as $row) {
            $name = $this->firstNonEmpty($row, ['nama_lengkap', 'nama', 'name']);
            $rawPhone = $this->firstNonEmpty($row, ['no_whatsapp', 'whatsapp', 'no_wa', 'wa', 'telepon', 'no_hp', 'hp', 'phone']);

            if ($name === '' || $rawPhone === '') {
                $this->skipped++;
                continue;
            }

            $normalizedPhone = $this->waResponder->normalizePhone($rawPhone);
            if (strlen($normalizedPhone) < 10 || strlen($normalizedPhone) > 20) {
                $this->skipped++;
                continue;
            }

            $email = $this->firstNonEmpty($row, ['email', 'surel']);
            if ($email === '-' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email = null;
            }

            $rawGender = Str::lower($this->firstNonEmpty($row, ['jenis_kelamin_lp', 'jenis_kelamin', 'gender', 'jk']));
            $gender = match (true) {
                in_array($rawGender, ['l', 'laki-laki', 'laki', 'pria', 'lk'], true) => 'L',
                in_array($rawGender, ['p', 'perempuan', 'wanita', 'pr'], true) => 'P',
                default => null,
            };

            $city = $this->cleanText($this->firstNonEmpty($row, ['kota_kabupaten', 'kota', 'kabupaten', 'city', 'domisili']));
            $address = $this->cleanText($this->firstNonEmpty($row, ['alamat', 'address']));

            $donor = Donor::where('phone_whatsapp', $normalizedPhone)->first();

            if (! $donor) {
                $donor = Donor::create([
                    'name' => Str::limit($name, 120, ''),
                    'phone_whatsapp' => $normalizedPhone,
                    'email' => $email,
                    'gender' => $gender,
                    'city' => $city ? Str::limit($city, 120, '') : null,
                    'address' => $address ? Str::limit($address, 500, '') : null,
                ]);
                $this->created++;
            } else {
                $updates = [];
                if ($name !== '' && $donor->name !== $name) {
                    $updates['name'] = Str::limit($name, 120, '');
                }
                if ($email && ! $donor->email) {
                    $updates['email'] = $email;
                }
                if ($gender && ! $donor->gender) {
                    $updates['gender'] = $gender;
                }
                if ($city && ! $donor->city) {
                    $updates['city'] = Str::limit($city, 120, '');
                }
                if ($address && ! $donor->address) {
                    $updates['address'] = Str::limit($address, 500, '');
                }
                if (! empty($updates)) {
                    $donor->update($updates);
                }
                $this->updated++;
            }

            // Category assignment (from Excel column + optional default import category)
            $categoryIdsToAttach = [];
            if ($this->defaultCategoryId) {
                $categoryIdsToAttach[] = $this->defaultCategoryId;
            }

            $rawCategories = $this->cleanText($this->firstNonEmpty($row, [
                'kategori_kontak_pisahkan_koma',
                'kategori_kontak',
                'kategori',
                'category',
                'grup',
            ]));

            if ($rawCategories) {
                foreach (explode(',', $rawCategories) as $catPart) {
                    $catName = trim($catPart);
                    if ($catName === '' || $catName === '-') {
                        continue;
                    }
                    $key = Str::lower($catName);
                    if (! $categoryCache->has($key)) {
                        $catModel = $this->findOrCreateCategory($catName);
                        $categoryCache->put($key, $catModel);
                    }
                    $categoryIdsToAttach[] = $categoryCache->get($key)->id;
                }
            }

            if (! empty($categoryIdsToAttach)) {
                $donor->categories()->syncWithoutDetaching(array_unique($categoryIdsToAttach));
            }
        }
    }

    protected function findOrCreateCategory(string $name): DonorCategory
    {
        $slug = Str::slug($name) ?: ('kategori-' . Str::lower(Str::random(5)));
        $existing = DonorCategory::where('slug', $slug)->orWhere('name', $name)->first();
        if ($existing) {
            return $existing;
        }

        $palette = ['blue', 'emerald', 'amber', 'purple', 'rose', 'indigo'];
        $color = $palette[crc32($slug) % count($palette)];

        return DonorCategory::create([
            'name' => Str::limit($name, 80, ''),
            'slug' => $this->uniqueCategorySlug($slug),
            'color' => $color,
            'created_by' => $this->createdBy,
        ]);
    }

    protected function uniqueCategorySlug(string $base): string
    {
        $slug = $base;
        $i = 1;
        while (DonorCategory::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    protected function firstNonEmpty(Collection $row, array $keys): string
    {
        foreach ($keys as $key) {
            if ($row->has($key) && trim((string) $row->get($key)) !== '') {
                return trim((string) $row->get($key));
            }
        }

        return '';
    }

    protected function cleanText(string $val): ?string
    {
        $trimmed = trim($val);

        return ($trimmed === '' || $trimmed === '-') ? null : $trimmed;
    }
}
