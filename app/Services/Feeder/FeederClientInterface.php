<?php

namespace App\Services\Feeder;

interface FeederClientInterface
{
    /**
     * @param  array{url:string, kode_pt:string, username:string, password:string}  $kredensial
     * @return array{ok:bool, pesan:string}
     */
    public function tesKoneksi(array $kredensial): array;

    /**
     * @param  array<string, mixed>  $parameter
     * @param  array{url:string, kode_pt:string, username:string, password:string}  $kredensial
     * @return array{ok:bool, data:mixed, error:?string}
     */
    public function panggil(string $fungsi, array $parameter, array $kredensial): array;
}
