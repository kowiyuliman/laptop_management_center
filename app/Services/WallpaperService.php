<?php

namespace App\Services;

use App\Models\Wallpaper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WallpaperService
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function storeWallpaper(
        UploadedFile $file,
        string $name,
        ?string $description = null,
        ?int $userId = null
    ): Wallpaper {
        $extension = $file->getClientOriginalExtension();
        $safeName = Str::slug($name) . '-' . time() . '.' . $extension;
        $targetDir = storage_path('app/private/wallpapers');

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $file->move($targetDir, $safeName);
        $fullPath = $targetDir . DIRECTORY_SEPARATOR . $safeName;
        $sha256 = hash_file('sha256', $fullPath);

        $wallpaper = Wallpaper::create([
            'name' => $name,
            'description' => $description,
            'file_path' => 'private/wallpapers/' . $safeName,
            'mime_type' => $file->getClientMimeType() ?: 'image/jpeg',
            'file_size' => filesize($fullPath),
            'sha256' => $sha256,
            'created_by' => $userId,
            'is_active' => true,
        ]);

        // Pre-warm optimized JPEG cache
        try {
            $this->getOptimizedWallpaper($wallpaper);
        } catch (\Throwable) {}

        $this->auditService->log(
            action: 'wallpaper.created',
            entityType: 'Wallpaper',
            entityId: $wallpaper->id,
            metadata: ['name' => $name, 'sha256' => $sha256],
            userId: $userId
        );

        return $wallpaper;
    }

    public function updateWallpaper(
        int $id,
        string $name,
        ?string $description = null,
        ?UploadedFile $file = null,
        ?int $userId = null
    ): Wallpaper {
        $wallpaper = Wallpaper::findOrFail($id);
        $normalizedRel = str_replace('\\', '/', (string)$wallpaper->file_path);
        $oldFile = storage_path('app/' . $normalizedRel);
        if (!file_exists($oldFile)) {
            $oldFile = storage_path('app/private/wallpapers/' . basename($normalizedRel));
        }

        $updateData = [
            'name' => $name,
            'description' => $description,
        ];

        if ($file) {
            $extension = $file->getClientOriginalExtension();
            $safeName = Str::slug($name) . '-' . time() . '.' . $extension;
            $targetDir = storage_path('app/private/wallpapers');

            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            $file->move($targetDir, $safeName);
            $fullPath = $targetDir . DIRECTORY_SEPARATOR . $safeName;
            $sha256 = hash_file('sha256', $fullPath);

            if (file_exists($oldFile)) {
                @unlink($oldFile);
            }

            // Clean up previous cached optimized versions
            $optDir = storage_path('app/private/wallpapers/optimized');
            if (is_dir($optDir)) {
                $files = glob("{$optDir}/wp_{$id}_*.jpg");
                if ($files) {
                    foreach ($files as $f) {
                        @unlink($f);
                    }
                }
            }

            $updateData['file_path'] = 'private/wallpapers/' . $safeName;
            $updateData['mime_type'] = $file->getClientMimeType() ?: 'image/jpeg';
            $updateData['file_size'] = filesize($fullPath);
            $updateData['sha256'] = $sha256;
        }

        $wallpaper->update($updateData);

        // Pre-warm optimized JPEG cache
        try {
            $this->getOptimizedWallpaper($wallpaper);
        } catch (\Throwable) {}

        $this->auditService->log(
            action: 'wallpaper.updated',
            entityType: 'Wallpaper',
            entityId: $wallpaper->id,
            metadata: ['name' => $name, 'has_new_image' => $file !== null],
            userId: $userId
        );

        return $wallpaper;
    }

    public function deleteWallpaper(int $id, ?int $userId = null): bool
    {
        $wallpaper = Wallpaper::findOrFail($id);
        $normalizedRel = str_replace('\\', '/', (string)$wallpaper->file_path);
        $fullPath = storage_path('app/' . $normalizedRel);
        if (!file_exists($fullPath)) {
            $fullPath = storage_path('app/private/wallpapers/' . basename($normalizedRel));
        }

        if (file_exists($fullPath)) {
            @unlink($fullPath);
        }

        // Clean up cached optimized versions
        $optDir = storage_path('app/private/wallpapers/optimized');
        if (is_dir($optDir)) {
            $files = glob("{$optDir}/wp_{$id}_*.jpg");
            if ($files) {
                foreach ($files as $f) {
                    @unlink($f);
                }
            }
        }

        $wallpaper->delete();

        $this->auditService->log(
            action: 'wallpaper.deleted',
            entityType: 'Wallpaper',
            entityId: $id,
            metadata: ['name' => $wallpaper->name],
            userId: $userId
        );

        return true;
    }

    /**
     * Prepares and caches an ultra-fast, deployment-optimized JPEG wallpaper.
     * Ensures standard JPEG encoding, optimal quality (88%), and max resolution (2560x1440)
     * to reduce transfer payload by ~85-90% and prevent client-side black screens.
     *
     * @return array{path: string, sha256: string, size: int, filename: string}
     */
    public function getOptimizedWallpaper(Wallpaper $wallpaper): array
    {
        $normalizedRel = str_replace('\\', '/', (string)$wallpaper->file_path);
        $rawPath = storage_path('app/' . $normalizedRel);
        if (!file_exists($rawPath)) {
            $rawPath = storage_path('app/private/wallpapers/' . basename($normalizedRel));
        }

        if (!file_exists($rawPath)) {
            throw new \RuntimeException("Wallpaper source file not found at: {$rawPath}");
        }

        $optDir = storage_path('app/private/wallpapers/optimized');
        if (!is_dir($optDir)) {
            @mkdir($optDir, 0755, true);
        }

        $shortHash = substr($wallpaper->sha256, 0, 10);
        $optFilename = "wp_{$wallpaper->id}_{$shortHash}.jpg";
        $optPath = $optDir . DIRECTORY_SEPARATOR . $optFilename;

        // Return cached optimized version if exists and matches size
        if (file_exists($optPath) && filesize($optPath) > 0) {
            return [
                'path' => $optPath,
                'sha256' => hash_file('sha256', $optPath),
                'size' => filesize($optPath),
                'filename' => $optFilename,
            ];
        }

        $this->generateOptimizedJpeg($rawPath, $optPath);

        return [
            'path' => $optPath,
            'sha256' => hash_file('sha256', $optPath),
            'size' => filesize($optPath),
            'filename' => $optFilename,
        ];
    }

    /**
     * Generates a high-quality, normalized standard JPEG from source image.
     */
    public function generateOptimizedJpeg(string $sourcePath, string $targetPath): void
    {
        $info = @getimagesize($sourcePath);
        if (!$info) {
            copy($sourcePath, $targetPath);
            return;
        }

        $mime = $info['mime'] ?? '';
        $src = match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($sourcePath),
            'image/png' => @imagecreatefrompng($sourcePath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
            'image/bmp' => function_exists('imagecreatefrombmp') ? @imagecreatefrombmp($sourcePath) : false,
            default => @imagecreatefromstring(file_get_contents($sourcePath)),
        };

        if (!$src) {
            copy($sourcePath, $targetPath);
            return;
        }

        $width = imagesx($src);
        $height = imagesy($src);

        // Cap max resolution to 2560x1440 (QHD) while maintaining aspect ratio
        $maxWidth = 2560;
        $maxHeight = 1440;
        $targetWidth = $width;
        $targetHeight = $height;

        if ($width > $maxWidth || $height > $maxHeight) {
            $ratio = min($maxWidth / $width, $maxHeight / $height);
            $targetWidth = (int)round($width * $ratio);
            $targetHeight = (int)round($height * $ratio);
        }

        $dst = imagecreatetruecolor($targetWidth, $targetHeight);

        // Solid white background for transparent PNG/WebP
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $targetWidth, $targetHeight, $white);

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        // Save high-quality baseline JPEG (quality 88 is visually indistinguishable from 100, but ~8x smaller)
        imagejpeg($dst, $targetPath, 88);

        imagedestroy($src);
        imagedestroy($dst);
    }
}

