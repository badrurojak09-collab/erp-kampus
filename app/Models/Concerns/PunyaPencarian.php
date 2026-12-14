<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait PunyaPencarian
{
    /**
     * Batasi query dengan kata kunci pencarian pada kolom yang diberikan.
     *
     * @param  array<int, string>  $kolom
     */
    public function scopeCari(Builder $query, ?string $kataKunci, array $kolom): Builder
    {
        $kataKunci = trim((string) $kataKunci);

        if ($kataKunci === '') {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($kataKunci, $kolom) {
            foreach ($kolom as $kolomCari) {
                $sub->orWhere($kolomCari, 'like', '%'.$kataKunci.'%');
            }
        });
    }
}
