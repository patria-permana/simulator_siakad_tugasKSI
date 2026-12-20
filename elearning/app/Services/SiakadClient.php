<?php

namespace App\Services;

use App\Exceptions\SiakadApiException;
use App\Exceptions\SiakadForbiddenException;
use App\Exceptions\SiakadUnauthenticatedException;
use App\Exceptions\SiakadUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class SiakadClient
{
    /**
     * @return array<string, mixed>
     */
    public function me(string $token): array
    {
        return $this->request('GET', '/api/auth/me', $token);
    }

    /**
     * @return array<string, mixed>
     */
    public function courses(string $token): array
    {
        return $this->request('GET', '/api/courses', $token);
    }

    /**
     * @return array<string, mixed>
     */
    public function course(string $token, int $jadwalId): array
    {
        return $this->request('GET', '/api/courses/'.$jadwalId, $token);
    }

    public function logout(string $token): void
    {
        $this->request('POST', '/api/auth/logout', $token);
    }

    /**
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, string $token): array
    {
        try {
            $response = Http::baseUrl((string) config('elearning.siakad_url'))
                ->acceptJson()
                ->asJson()
                ->withToken($token)
                ->timeout((int) config('elearning.siakad_timeout', 5))
                ->send($method, $path);
        } catch (ConnectionException $exception) {
            throw new SiakadUnavailableException(
                'Layanan SIAKAD tidak dapat dihubungi. Pastikan server SIAKAD sedang berjalan.',
                0,
                $exception,
            );
        }

        if ($response->status() === 401) {
            throw new SiakadUnauthenticatedException(
                (string) ($response->json('message') ?? 'Sesi SIAKAD telah berakhir. Silakan login kembali melalui SIAKAD.')
            );
        }

        if ($response->status() === 403) {
            throw new SiakadForbiddenException(
                (string) ($response->json('message') ?? 'Anda tidak memiliki akses ke data ini di SIAKAD.')
            );
        }

        if ($response->serverError()) {
            throw new SiakadUnavailableException('Layanan SIAKAD sedang mengalami gangguan. Silakan coba beberapa saat lagi.');
        }

        if ($response->failed()) {
            throw new SiakadApiException(
                (string) ($response->json('message') ?? 'Permintaan ke SIAKAD gagal.'),
                $response->status(),
            );
        }

        $json = $response->json();

        return is_array($json) ? $json : [];
    }
}
