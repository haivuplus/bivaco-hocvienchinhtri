<?php

namespace App\Traits;

use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait HasFileUpload
{
    /**
     * Danh sách các phần mở rộng file nguy hiểm bị cấm tuyệt đối
     */
    protected array $dangerousExtensions = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'phps',
        'exe', 'sh', 'bash', 'bin', 'bat', 'cmd', 'cgi', 'pl', 'py', 'rb',
        'asp', 'aspx', 'jsp', 'jspx', 'htaccess', 'htpasswd', 'env', 'config',
        'html', 'htm', 'js', 'vbs', 'com', 'scr', 'msi', 'jar', 'pht',
    ];

    /**
     * Upload 1 file (ảnh hoặc file thường)
     */
    public function uploadFile($file, string $folder = 'uploads', bool $toWebp = true): ?string
    {
        try {
            if ( ! $file instanceof UploadedFile || ! $file->isValid()) {
                throw new Exception(__('Invalid file input.'));
            }

            $originalName = $file->getClientOriginalName();
            $clientExt = strtolower($file->getClientOriginalExtension());
            $realExt = strtolower($file->extension() ?: $clientExt);

            // 1. Chặn ngay các extension nguy hiểm (kể cả khi giả mạo)
            if (in_array($clientExt, $this->dangerousExtensions, true) || in_array($realExt, $this->dangerousExtensions, true)) {
                throw new Exception(__('File format is blocked for security reasons.'));
            }

            // 2. Kiểm tra whitelist nếu có cấu hình trong config media
            $allowedExtensions = config('media.allowed_extensions', []);
            if ( ! empty($allowedExtensions) && ! in_array($realExt, $allowedExtensions, true)) {
                throw new Exception(__('File format is not in the allowed list.'));
            }

            $extension = $realExt;
            $rawBaseName = Str::slug(pathinfo($originalName, PATHINFO_FILENAME));
            $baseName = ! empty($rawBaseName) ? $rawBaseName : 'file';
            $filename = $baseName . '-' . Str::random(8);
            $filenameWithExt = $filename . '.' . $extension;

            // 3. Khử Path Traversal trong tên thư mục
            $cleanFolder = trim(str_replace(['../', '..\\'], '', $folder), '/');
            $path = "{$cleanFolder}/" . date('Y/m');
            $storedPath = $file->storeAs($path, $filenameWithExt, 'public');
            $absolutePath = Storage::disk('public')->path($storedPath);

            // 4. Nếu là ảnh -> xử lý qua GD để làm sạch mã độc/EXIF
            if (in_array($extension, config('media.image_extensions', ['jpg', 'jpeg', 'png', 'webp', 'gif']), true)) {
                $finalPath = $this->processImage($absolutePath, $toWebp);
                if ( ! $finalPath) {
                    // Nếu là ảnh giả mạo hoặc không parse được ảnh -> xóa ngay file đã lưu
                    Storage::disk('public')->delete($storedPath);

                    throw new Exception(__('Image file is invalid or corrupted.'));
                }

                // Chuyển sang relative path để Storage::url hoạt động
                $relativePath = str_replace(Storage::disk('public')->path(''), '', $finalPath);

                return Storage::url(ltrim($relativePath, '/'));
            }

            return Storage::url($storedPath);
        } catch (Exception $e) {
            report($e);

            throw $e;
        }
    }

    /**
     * Upload nhiều ảnh
     */
    public function uploadMultipleImages(array $files, string $folder = 'uploads/photos', bool $toWebp = false): array
    {
        $paths = [];

        foreach ($files as $file) {
            if ($file instanceof UploadedFile) {
                try {
                    $url = $this->uploadFile($file, $folder, $toWebp);
                    if ($url) {
                        $paths[] = $url;
                    }
                } catch (Exception $e) {
                    // Tiếp tục tải các ảnh khác
                }
            }
        }

        return $paths;
    }

    /**
     * Upload ảnh từ nội dung Base64 (clipboard hoặc API)
     */
    public function uploadImageFromContent(string $base64, string $folder = 'uploads/photos'): ?string
    {
        try {
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $type)) {
                $extension = strtolower($type[1]);
                $extension = $extension === 'jpeg' ? 'jpg' : $extension;

                // Chỉ cho phép các định dạng ảnh raster hợp lệ (chặn svg/xml để chống XSS)
                if ( ! in_array($extension, ['jpg', 'png', 'webp', 'gif'], true)) {
                    throw new Exception('Định dạng ảnh base64 không được hỗ trợ.');
                }

                $base64Data = substr($base64, strpos($base64, ',') + 1);
                $data = base64_decode($base64Data, true);

                if ($data === false) {
                    throw new Exception('Dữ liệu base64 không hợp lệ.');
                }

                $cleanFolder = trim(str_replace(['../', '..\\'], '', $folder), '/');
                $path = "{$cleanFolder}/" . date('Y/m');
                $filename = 'img-' . Str::random(16) . '.' . $extension;
                $storedPath = "{$path}/{$filename}";

                Storage::disk('public')->put($storedPath, $data);
                $absolutePath = Storage::disk('public')->path($storedPath);

                $finalPath = $this->processImage($absolutePath, true);
                if ( ! $finalPath) {
                    Storage::disk('public')->delete($storedPath);

                    return null;
                }

                $relativePath = str_replace(Storage::disk('public')->path(''), '', $finalPath);

                return Storage::url(ltrim($relativePath, '/'));
            }

            return null;
        } catch (Exception $e) {
            report($e);

            return null;
        }
    }

    /**
     * Upload ảnh từ URL (Kèm phòng chống SSRF)
     */
    public function uploadImageFromUrl(string $url, string $folder = 'uploads/photos'): ?string
    {
        try {
            if ( ! filter_var($url, FILTER_VALIDATE_URL)) {
                throw new Exception('URL không hợp lệ.');
            }

            // Chống SSRF: Không cho phép tải từ localhost hoặc IP mạng nội bộ
            $host = parse_url($url, PHP_URL_HOST);
            if ( ! $host || in_array(strtolower($host), ['localhost', '127.0.0.1', '::1']) || filter_var(gethostbyname($host), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new Exception('URL máy chủ nội bộ không được phép tải.');
            }

            $response = Http::timeout(15)->get($url);
            if ( ! $response->successful()) {
                throw new Exception("Không thể tải ảnh từ URL: {$url}");
            }

            $content = $response->body();
            $pathExt = strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
            $extension = in_array($pathExt, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) ? $pathExt : 'jpg';

            $cleanFolder = trim(str_replace(['../', '..\\'], '', $folder), '/');
            $path = "{$cleanFolder}/" . date('Y/m');
            $filename = 'url-' . Str::random(16) . '.' . $extension;
            $storedPath = "{$path}/{$filename}";

            Storage::disk('public')->put($storedPath, $content);
            $absolutePath = Storage::disk('public')->path($storedPath);

            $finalPath = $this->processImage($absolutePath, true);
            if ( ! $finalPath) {
                Storage::disk('public')->delete($storedPath);

                return null;
            }

            $relativePath = str_replace(Storage::disk('public')->path(''), '', $finalPath);

            return Storage::url(ltrim($relativePath, '/'));
        } catch (Exception $e) {
            report($e);

            return null;
        }
    }

    /**
     * Xử lý tối ưu và làm sạch ảnh
     */
    protected function processImage(string $path, bool $toWebp = true): ?string
    {
        // Tăng memory limit tạm thời cho ảnh lớn
        $previousMemoryLimit = ini_get('memory_limit');
        ini_set('memory_limit', '512M');

        try {
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

            // Chỉ xử lý các định dạng ảnh được hỗ trợ
            if ( ! in_array($extension, config('media.image_extensions', ['jpg', 'jpeg', 'png', 'webp', 'gif']), true)) {
                return $path;
            }

            // Đọc kích thước ảnh mà không load toàn bộ vào bộ nhớ
            $imageInfo = @getimagesize($path);
            if ( ! $imageInfo) {
                return null; // Không phải ảnh hợp lệ -> trả về null để hủy file
            }

            [$origWidth, $origHeight] = $imageInfo;

            // Load ảnh vào GD resource
            $gdImage = match ($extension) {
                'jpg', 'jpeg' => @imagecreatefromjpeg($path),
                'png'         => @imagecreatefrompng($path),
                'webp'        => @imagecreatefromwebp($path),
                'gif'         => @imagecreatefromgif($path),
                default       => false,
            };

            if ( ! $gdImage) {
                return null; // Không load được ảnh -> trả về null
            }

            // Xử lý xoay ảnh theo EXIF (chỉ áp dụng cho JPEG)
            if (in_array($extension, ['jpg', 'jpeg'], true) && function_exists('exif_read_data')) {
                $exif = @exif_read_data($path);
                if ( ! empty($exif['Orientation'])) {
                    switch ($exif['Orientation']) {
                        case 3:
                            $gdImage = imagerotate($gdImage, 180, 0);

                            break;
                        case 6:
                            $gdImage = imagerotate($gdImage, -90, 0);
                            $tmp = $origWidth;
                            $origWidth = $origHeight;
                            $origHeight = $tmp;

                            break;
                        case 8:
                            $gdImage = imagerotate($gdImage, 90, 0);
                            $tmp = $origWidth;
                            $origWidth = $origHeight;
                            $origHeight = $tmp;

                            break;
                    }
                }
            }

            // Resize nếu chiều rộng lớn hơn 1920px để tiết kiệm tài nguyên và CPU
            $maxWidth = 1920;
            if ($origWidth > $maxWidth) {
                $ratio = $maxWidth / $origWidth;
                $newWidth = $maxWidth;
                $newHeight = (int) ($origHeight * $ratio);

                $resizedImage = imagecreatetruecolor($newWidth, $newHeight);

                // Giữ độ trong suốt cho PNG/WebP/GIF
                if (in_array($extension, ['png', 'webp', 'gif'], true)) {
                    imagealphablending($resizedImage, false);
                    imagesavealpha($resizedImage, true);
                    $transparent = imagecolorallocatealpha($resizedImage, 255, 255, 255, 127);
                    imagefilledrectangle($resizedImage, 0, 0, $newWidth, $newHeight, $transparent);
                }

                imagecopyresampled($resizedImage, $gdImage, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);
                imagedestroy($gdImage);
                $gdImage = $resizedImage;
            } else {
                // Giữ độ trong suốt cho PNG/WebP/GIF nếu không resize
                if (in_array($extension, ['png', 'webp', 'gif'], true)) {
                    imagealphablending($gdImage, false);
                    imagesavealpha($gdImage, true);
                }
            }

            // Convert sang WebP nếu được yêu cầu và extension hỗ trợ
            if ($toWebp && in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
                $webpPath = preg_replace('/\.(jpe?g|png)$/i', '.webp', $path);

                $saved = @imagewebp($gdImage, $webpPath, 80);

                if ($saved && file_exists($webpPath)) {
                    if ($webpPath !== $path) {
                        @unlink($path);
                    }

                    imagedestroy($gdImage);
                    ini_set('memory_limit', $previousMemoryLimit);

                    return $webpPath;
                }
            }

            // Lưu đè file gốc với chất lượng đã nén (optimize) nếu không dùng WebP
            match ($extension) {
                'jpg', 'jpeg' => @imagejpeg($gdImage, $path, 80),
                'png'         => @imagepng($gdImage, $path, 7),
                'webp'        => @imagewebp($gdImage, $path, 80),
                'gif'         => @imagegif($gdImage, $path),
                default       => null,
            };

            imagedestroy($gdImage);
            ini_set('memory_limit', $previousMemoryLimit);

            return $path;
        } catch (Exception $e) {
            report($e);
            ini_set('memory_limit', $previousMemoryLimit);

            return null;
        }
    }

    /**
     * Xóa file khỏi storage
     */
    public function deleteFile(?string $filePath): bool
    {
        if ( ! $filePath) {
            return false;
        }
        $relativePath = str_replace(['/storage/', '../', '..\\'], '', $filePath);
        $cleanPath = ltrim($relativePath, '/\\');

        return Storage::disk('public')->delete($cleanPath);
    }
}
