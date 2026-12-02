<?php

declare(strict_types=1);

namespace App\Services\Video;

use App\Services\Video\Contracts\VideoDriverInterface;
use App\Services\Video\Drivers\LocalDriver;
use App\Services\Video\Drivers\MuxDriver;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Manager;

class VideoServiceManager extends Manager
{
    /**
     * Get the default video driver name.
     */
    public function getDefaultDriver(): string
    {
        return config('video.default') ?: 'mux';
    }

    /**
     * Create an instance of the MUX driver.
     */
    protected function createMuxDriver(): VideoDriverInterface
    {
        return new MuxDriver(
            config('video.drivers.mux.token_id'),
            config('video.drivers.mux.token_secret'),
            config('video.drivers.mux.base_url', 'https://api.mux.com/video/v1'),
            config('video.drivers.mux.playback_policy', ['public']),
            config('video.drivers.mux.cors_origin', '*'),
        );
    }

    /**
     * Create an instance of the Local server storage driver.
     */
    protected function createLocalDriver(): VideoDriverInterface
    {
        return new LocalDriver(
            config('video.drivers.local.disk', 'public'),
            config('video.drivers.local.path', 'videos/lessons'),
        );
    }

    /**
     * Get the configured default video driver without falling back to local storage.
     */
    public function getActiveDriver(): VideoDriverInterface
    {
        return $this->driver($this->getDefaultDriver());
    }

    /**
     * Check if Mux driver is currently configured and operational.
     */
    public function isMuxConfigured(): bool
    {
        $configured = $this->driver('mux')->isConfigured();
        Log::debug('[VIDEO_MANAGER] isMuxConfigured check: '.($configured ? 'TRUE' : 'FALSE'));

        return $configured;
    }

    /**
     * Create direct upload URL using the active or requested driver.
     *
     * @return array{id: string, url: string, status: string}|null
     */
    public function createDirectUploadUrl(string $corsOrigin = '*', ?string $driverName = null): ?array
    {
        $driver = $driverName ? $this->driver($driverName) : $this->getActiveDriver();
        Log::info('[VIDEO_MANAGER] createDirectUploadUrl using driver: '.$driver->name());

        return $driver->createDirectUploadUrl($corsOrigin);
    }

    /**
     * Handle video upload using the configured or preferred driver without falling back to local storage.
     *
     * @return array{
     *     video_source: string,
     *     video_url: string|null,
     *     mux_playback_id: string|null,
     *     mux_asset_id: string|null,
     *     mux_upload_id: string|null,
     *     duration_seconds?: int|null,
     *     status: string,
     *     driver_used: string
     * }
     *
     * @throws \RuntimeException
     */
    public function handleVideoUpload(UploadedFile $file, ?string $preferredDriver = null): array
    {
        $driverName = $preferredDriver ?: $this->getDefaultDriver();
        $targetDriver = $this->driver($driverName);

        Log::info('[VIDEO_MANAGER] handleVideoUpload initiated', [
            'original_filename' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'preferred_driver' => $preferredDriver,
            'default_driver' => $this->getDefaultDriver(),
            'target_driver' => $driverName,
            'target_is_configured' => $targetDriver->isConfigured(),
        ]);

        if (! $targetDriver->isConfigured()) {
            Log::error("[VIDEO_MANAGER] Video driver [{$targetDriver->name()}] is not configured; upload aborted without local fallback.");

            throw new \RuntimeException(__('فشل رفع الفيديو: خدمة الرفع (:service) غير مهيأة حالياً. لم يتم رفع الفيديو.', [
                'service' => $targetDriver->title(),
            ]));
        }

        try {
            $result = $targetDriver->handleUpload($file);
        } catch (\Throwable $e) {
            Log::error("[VIDEO_MANAGER] Video driver [{$targetDriver->name()}] upload failed: {$e->getMessage()}");

            throw new \RuntimeException(__('فشل رفع الفيديو عبر خدمة (:service): :error', [
                'service' => $targetDriver->title(),
                'error' => $e->getMessage(),
            ]), 0, $e);
        }

        if (empty($result['video_url']) && empty($result['mux_playback_id']) && empty($result['mux_upload_id']) && empty($result['mux_asset_id'])) {
            Log::error("[VIDEO_MANAGER] Video driver [{$targetDriver->name()}] returned an empty upload result.");

            throw new \RuntimeException(__('فشل رفع الفيديو عبر خدمة (:service): لم يتم استلام رابط أو معرف الفيديو.', [
                'service' => $targetDriver->title(),
            ]));
        }

        $result['driver_used'] = $targetDriver->name();
        Log::info('[VIDEO_MANAGER] handleVideoUpload succeeded using '.$targetDriver->name(), $result);

        return $result;
    }

    /**
     * Parse any user video input string (MUX Playback ID, stream.mux.com, YouTube, Vimeo, HLS, MP4)
     * into a normalized source structure.
     *
     * @return array{
     *     video_source: string,
     *     video_url: string,
     *     mux_playback_id: string|null
     * }
     */
    public function parseVideoInput(string $input): array
    {
        // Try MUX parser first
        $muxDriver = $this->driver('mux');
        $muxParsed = $muxDriver->parseInput($input);
        if ($muxParsed['video_source'] === 'mux') {
            return $muxParsed;
        }

        // Fall back to general local/external parser
        return $this->driver('local')->parseInput($input);
    }
}
